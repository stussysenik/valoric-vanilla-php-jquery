<?php

declare(strict_types=1);

namespace Valoric\Tests;

use PHPUnit\Framework\TestCase;
use Valoric\Database;
use Valoric\Site;
use Valoric\Build;
use Valoric\SiteVersion;
use Valoric\Project;
use Valoric\Workspace;
use Valoric\Billing;

final class PublishAndBillingApiTest extends TestCase
{
    private Site $site;
    private Project $project;
    private Workspace $workspace;
    private Billing $billing;
    private int $userId;
    private int $workspaceId;
    private int $projectId;

    protected function setUp(): void
    {
        $db = Database::connection();
        $db->exec('DELETE FROM stripe_events');
        $db->exec('DELETE FROM site_versions');
        $db->exec('DELETE FROM sites');
        $db->exec('DELETE FROM builds');
        $db->exec('DELETE FROM projects');
        $db->exec('DELETE FROM workspaces');
        $db->exec('DELETE FROM users');

        $this->site = new Site();
        $this->project = new Project();
        $this->workspace = new Workspace();
        $this->billing = new Billing();

        // Create test user
        $stmt = $db->prepare('INSERT INTO users (email, password_hash, tier) VALUES (?, ?, ?)');
        $stmt->execute(['builder@valoric.io', password_hash('secret123', PASSWORD_DEFAULT), 'starter']);
        $this->userId = (int) $db->lastInsertId();

        // Create workspace
        $ws = $this->workspace->create($this->userId, 'Studio Workspace');
        $this->workspaceId = (int) $ws['id'];

        // Create project
        $p = $this->project->create($this->workspaceId, 'Tokyo Architects', ['business' => 'Tokyo Architects']);
        $this->projectId = (int) $p['id'];
    }

    public function testPublishGeneratesSubdomainAndArtifacts(): void
    {
        $html = '<!DOCTYPE html><html><body><h1>Tokyo Architects</h1></body></html>';
        $result = $this->site->publish($this->projectId, $this->workspaceId, $this->userId, $html, 'tokyo-studio');

        $this->assertNotEmpty($result['site_id']);
        $this->assertEquals('tokyo-studio', $result['subdomain']);
        $this->assertEquals(1, $result['version']);
        $this->assertStringContainsString('tokyo-studio', $result['url']);

        // Verify static file created
        $expectedPath = dirname(__DIR__) . '/public/sites/tokyo-studio/index.html';
        $this->assertFileExists($expectedPath);
        $this->assertEquals($html, file_get_contents($expectedPath));

        // Re-publishing same project increments version
        $newHtml = '<!DOCTYPE html><html><body><h1>Tokyo Architects v2</h1></body></html>';
        $result2 = $this->site->publish($this->projectId, $this->workspaceId, $this->userId, $newHtml);

        $this->assertEquals($result['site_id'], $result2['site_id']);
        $this->assertEquals(2, $result2['version']);
        $this->assertEquals($newHtml, file_get_contents($expectedPath));

        // Clean up test file
        if (file_exists($expectedPath)) {
            unlink($expectedPath);
            rmdir(dirname($expectedPath));
        }
    }

    public function testSubdomainCollisionHandling(): void
    {
        $html = '<html><body>Test</body></html>';
        $res1 = $this->site->publish($this->projectId, $this->workspaceId, $this->userId, $html, 'craft-agency');
        $this->assertEquals('craft-agency', $res1['subdomain']);

        // Create second project in same workspace
        $p2 = $this->project->create($this->workspaceId, 'Craft Agency 2', []);
        $res2 = $this->site->publish((int) $p2['id'], $this->workspaceId, $this->userId, $html, 'craft-agency');

        $this->assertNotEquals('craft-agency', $res2['subdomain']);
        $this->assertStringStartsWith('craft-agency-', $res2['subdomain']);

        // Clean up
        $p1Path = dirname(__DIR__) . '/public/sites/' . $res1['subdomain'] . '/index.html';
        $p2Path = dirname(__DIR__) . '/public/sites/' . $res2['subdomain'] . '/index.html';
        if (file_exists($p1Path)) {
            unlink($p1Path);
            rmdir(dirname($p1Path));
        }
        if (file_exists($p2Path)) {
            unlink($p2Path);
            rmdir(dirname($p2Path));
        }
    }

    public function testUnpublishSoftDeletesSite(): void
    {
        $html = '<html><body>To Unpublish</body></html>';
        $res = $this->site->publish($this->projectId, $this->workspaceId, $this->userId, $html);
        $siteId = $res['site_id'];

        $this->assertNotNull($this->site->getByProject($this->projectId, $this->workspaceId));

        $unpub = $this->site->unpublish($siteId, $this->workspaceId);
        $this->assertTrue($unpub);

        $this->assertNull($this->site->getByProject($this->projectId, $this->workspaceId));

        // Clean up
        $path = dirname(__DIR__) . '/public/sites/' . $res['subdomain'] . '/index.html';
        if (file_exists($path)) {
            unlink($path);
            rmdir(dirname($path));
        }
    }

    public function testTierQuotaEnforcement(): void
    {
        $this->assertEquals('starter', $this->project->getUserTier($this->userId));
        $this->assertTrue($this->project->canPublish($this->userId, $this->workspaceId));

        // Create and publish 3 sites (starter limit = 3)
        $html = '<html><body>Test</body></html>';
        $this->site->publish($this->projectId, $this->workspaceId, $this->userId, $html);

        $p2 = $this->project->create($this->workspaceId, 'P2', []);
        $this->site->publish((int) $p2['id'], $this->workspaceId, $this->userId, $html);

        $p3 = $this->project->create($this->workspaceId, 'P3', []);
        $this->site->publish((int) $p3['id'], $this->workspaceId, $this->userId, $html);

        // 3 active sites reached limit
        $this->assertFalse($this->project->canPublish($this->userId, $this->workspaceId));
    }

    public function testStripeWebhookIdempotentProcessingAndTierUpgrade(): void
    {
        $event = [
            'id' => 'evt_test_checkout_123',
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'id' => 'cs_test_abc',
                    'customer' => 'cus_xyz123',
                    'customer_email' => 'builder@valoric.io',
                    'metadata' => [
                        'tier' => 'pro',
                    ],
                ],
            ],
        ];

        // Process event
        $res = $this->billing->processEvent($event);
        $this->assertEquals('success', $res['status']);
        $this->assertTrue($res['updated']);

        // Check user tier upgraded in database
        $this->assertEquals('pro', $this->project->getUserTier($this->userId));

        // Check idempotency: second processing does nothing
        $res2 = $this->billing->processEvent($event);
        $this->assertEquals('already_processed', $res2['status']);

        // Test subscription cancellation webhook
        $cancelEvent = [
            'id' => 'evt_test_cancel_456',
            'type' => 'customer.subscription.deleted',
            'data' => [
                'object' => [
                    'customer' => 'cus_xyz123',
                ],
            ],
        ];

        $resCancel = $this->billing->processEvent($cancelEvent);
        $this->assertEquals('success', $resCancel['status']);
        $this->assertTrue($resCancel['updated']);

        // User tier downgraded back to starter
        $this->assertEquals('starter', $this->project->getUserTier($this->userId));
    }
}
