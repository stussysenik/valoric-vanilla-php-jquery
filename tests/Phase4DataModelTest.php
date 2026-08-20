<?php

declare(strict_types=1);

namespace Valoric\Tests;

use PHPUnit\Framework\TestCase;
use Valoric\Database;
use Valoric\Build;
use Valoric\Site;
use Valoric\SiteVersion;
use Valoric\Workspace;
use Valoric\Project;

final class Phase4DataModelTest extends TestCase
{
    private Build $build;
    private Site $site;
    private SiteVersion $siteVersion;
    private Workspace $workspace;
    private Project $project;

    protected function setUp(): void
    {
        $db = Database::connection();

        // Ensure all tables exist (idempotent via IF NOT EXISTS in initSchema)
        // Clean slate for each test
        $db->exec('DELETE FROM site_versions');
        $db->exec('DELETE FROM sites');
        $db->exec('DELETE FROM builds');
        $db->exec('DELETE FROM projects');
        $db->exec('DELETE FROM workspaces');
        $db->exec('DELETE FROM users');

        $this->build = new Build();
        $this->site = new Site();
        $this->siteVersion = new SiteVersion();
        $this->workspace = new Workspace();
        $this->project = new Project();
    }

    private function setupUserWithWorkspace(string $email, string $tier = 'starter'): array
    {
        $db = Database::connection();
        $stmt = $db->prepare('INSERT INTO users (email, password_hash, tier) VALUES (?, ?, ?)');
        $stmt->execute([$email, 'x', $tier]);
        $userId = (int) $db->lastInsertId();
        $ws = $this->workspace->create($userId);
        return ['user_id' => $userId, 'workspace_id' => $ws['id']];
    }

    // ---------------------------------------------------------------
    // Build
    // ---------------------------------------------------------------

    public function testBuildIdFormat(): void
    {
        $id = Build::generateId();
        $this->assertStringStartsWith('build-', $id);
        $this->assertEquals(38, strlen($id)); // 'build-' (6) + 32 hex chars
    }

    public function testCreateBuild(): void
    {
        $ctx = $this->setupUserWithWorkspace('build_create_' . uniqid() . '@test.com');
        $proj = $this->project->create($ctx['workspace_id'], 'My Site', []);

        $buildId = Build::generateId();
        $this->build->create($buildId, $ctx['workspace_id'], $proj['id'], $ctx['user_id'], Build::TYPE_PUBLISH);

        $fetched = $this->build->get($buildId, $ctx['workspace_id']);
        $this->assertNotNull($fetched);
        $this->assertEquals(Build::STATUS_PENDING, $fetched['status']);
        $this->assertEquals(Build::TYPE_PUBLISH, $fetched['type']);
        $this->assertEquals($proj['id'], (int) $fetched['project_id']);
        $this->assertEquals($ctx['user_id'], (int) $fetched['triggered_by']);
        $this->assertNull($fetched['storage_key']);
        $this->assertNull($fetched['completed_at']);
    }

    public function testCreateBuildInvalidType(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Invalid build type');

        $ctx = $this->setupUserWithWorkspace('build_inv_' . uniqid() . '@test.com');
        $proj = $this->project->create($ctx['workspace_id'], 'Site', []);
        $this->build->create('build-test', $ctx['workspace_id'], $proj['id'], $ctx['user_id'], 'invalid');
    }

    public function testBuildStatusLifecycle(): void
    {
        $ctx = $this->setupUserWithWorkspace('build_life_' . uniqid() . '@test.com');
        $proj = $this->project->create($ctx['workspace_id'], 'Site', []);

        $buildId = Build::generateId();
        $this->build->create($buildId, $ctx['workspace_id'], $proj['id'], $ctx['user_id'], Build::TYPE_EXPORT);

        // pending → building
        $this->assertTrue($this->build->markBuilding($buildId));
        $b = $this->build->getById($buildId);
        $this->assertEquals(Build::STATUS_BUILDING, $b['status']);

        // building → completed
        $this->assertTrue($this->build->markCompleted($buildId, 'builds/abc123/'));
        $b = $this->build->getById($buildId);
        $this->assertEquals(Build::STATUS_COMPLETED, $b['status']);
        $this->assertEquals('builds/abc123/', $b['storage_key']);
        $this->assertNotNull($b['completed_at']);
    }

    public function testBuildFailure(): void
    {
        $ctx = $this->setupUserWithWorkspace('build_fail_' . uniqid() . '@test.com');
        $proj = $this->project->create($ctx['workspace_id'], 'Site', []);

        $buildId = Build::generateId();
        $this->build->create($buildId, $ctx['workspace_id'], $proj['id'], $ctx['user_id'], Build::TYPE_PUBLISH);

        $this->assertTrue($this->build->markBuilding($buildId));
        $this->assertTrue($this->build->markFailed($buildId, 'Out of memory during bundling'));

        $b = $this->build->getById($buildId);
        $this->assertEquals(Build::STATUS_FAILED, $b['status']);
        $this->assertEquals('Out of memory during bundling', $b['error_message']);
        $this->assertNotNull($b['completed_at']);
    }

    public function testBuildCrossWorkspaceIsolation(): void
    {
        $owner = $this->setupUserWithWorkspace('build_own_' . uniqid() . '@test.com');
        $intruder = $this->setupUserWithWorkspace('build_int_' . uniqid() . '@test.com');

        $proj = $this->project->create($owner['workspace_id'], 'Site', []);
        $buildId = Build::generateId();
        $this->build->create($buildId, $owner['workspace_id'], $proj['id'], $owner['user_id'], Build::TYPE_EXPORT);

        // Intruder cannot see it
        $this->assertNull($this->build->get($buildId, $intruder['workspace_id']));

        // Owner can
        $this->assertNotNull($this->build->get($buildId, $owner['workspace_id']));
    }

    public function testListBuildsForProject(): void
    {
        $ctx = $this->setupUserWithWorkspace('build_list_' . uniqid() . '@test.com');
        $proj = $this->project->create($ctx['workspace_id'], 'Site', []);

        // Create 3 builds
        for ($i = 0; $i < 3; $i++) {
            $id = Build::generateId();
            $this->build->create($id, $ctx['workspace_id'], $proj['id'], $ctx['user_id'], Build::TYPE_EXPORT);
        }

        $builds = $this->build->listForProject($proj['id'], $ctx['workspace_id']);
        $this->assertCount(3, $builds);
        // Newest first
        $this->assertGreaterThanOrEqual($builds[1]['created_at'], $builds[0]['created_at']);
    }

    // ---------------------------------------------------------------
    // Site — subdomain
    // ---------------------------------------------------------------

    public function testValidSubdomain(): void
    {
        $this->assertTrue(Site::isValidSubdomain('my-workspace'));
        $this->assertTrue(Site::isValidSubdomain('a'));
        $this->assertTrue(Site::isValidSubdomain('a1'));
        $this->assertTrue(Site::isValidSubdomain('my-workspace-123'));
        $this->assertTrue(Site::isValidSubdomain('a' . str_repeat('b', 61) . 'c'));
    }

    public function testInvalidSubdomain(): void
    {
        $this->assertFalse(Site::isValidSubdomain(''));           // empty
        $this->assertFalse(Site::isValidSubdomain('-start'));     // starts with hyphen
        $this->assertFalse(Site::isValidSubdomain('end-'));       // ends with hyphen
        $this->assertFalse(Site::isValidSubdomain('UPPERCASE'));  // uppercase
        $this->assertFalse(Site::isValidSubdomain('has spaces')); // spaces
        $this->assertFalse(Site::isValidSubdomain('has_underscore')); // underscore
        $this->assertFalse(Site::isValidSubdomain(str_repeat('a', 64))); // too long
    }

    public function testAllocateSubdomainFromSlug(): void
    {
        $subdomain = $this->site->allocateSubdomain('My Workspace');
        $this->assertEquals('my-workspace', $subdomain);
        $this->assertTrue(Site::isValidSubdomain($subdomain));
    }

    public function testAllocateSubdomainCollidesAppendsSuffix(): void
    {
        $ctx = $this->setupUserWithWorkspace('sub_col_' . uniqid() . '@test.com');
        $proj = $this->project->create($ctx['workspace_id'], 'Site', []);

        // Manually claim "taken" subdomain
        $siteId1 = Site::generateId();
        $this->site->create($siteId1, $ctx['workspace_id'], $proj['id'], 'taken', $ctx['user_id']);

        // Second project should get a suffixed version
        $proj2 = $this->project->create($ctx['workspace_id'], 'Site 2', []);
        $subdomain = $this->site->allocateSubdomain('taken');
        $this->assertNotEquals('taken', $subdomain);
        $this->assertStringStartsWith('taken-', $subdomain);
    }

    public function testAllocateSubdomainNonAlphanumericSlug(): void
    {
        $subdomain = $this->site->allocateSubdomain('My_Blog@2024!');
        $this->assertEquals('my-blog-2024', $subdomain);
        $this->assertTrue(Site::isValidSubdomain($subdomain));
    }

    // ---------------------------------------------------------------
    // Site — CRUD
    // ---------------------------------------------------------------

    public function testSiteIdFormat(): void
    {
        $id = Site::generateId();
        $this->assertStringStartsWith('site-', $id);
        $this->assertEquals(37, strlen($id)); // 'site-' (5) + 32 hex
    }

    public function testCreateSite(): void
    {
        $ctx = $this->setupUserWithWorkspace('site_create_' . uniqid() . '@test.com');
        $proj = $this->project->create($ctx['workspace_id'], 'My Site', []);

        $siteId = Site::generateId();
        $result = $this->site->create($siteId, $ctx['workspace_id'], $proj['id'], 'my-site', $ctx['user_id']);

        $this->assertEquals($siteId, $result['siteId']);
        $this->assertEquals('my-site', $result['subdomain']);

        $fetched = $this->site->get($siteId, $ctx['workspace_id']);
        $this->assertNotNull($fetched);
        $this->assertEquals(Site::STATUS_ACTIVE, $fetched['status']);
        $this->assertEquals(0, (int) $fetched['current_version']);
        $this->assertNull($fetched['custom_domain']);
        $this->assertEquals(0, (int) $fetched['custom_domain_verified']);
    }

    public function testCreateSiteInvalidSubdomain(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Invalid subdomain');

        $ctx = $this->setupUserWithWorkspace('site_invsub_' . uniqid() . '@test.com');
        $proj = $this->project->create($ctx['workspace_id'], 'Site', []);
        $this->site->create('site-test', $ctx['workspace_id'], $proj['id'], 'NOT-VALID', $ctx['user_id']);
    }

    public function testCreateSiteDuplicateSubdomain(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('already taken');

        $ctx = $this->setupUserWithWorkspace('site_dup_' . uniqid() . '@test.com');
        $proj1 = $this->project->create($ctx['workspace_id'], 'Site 1', []);
        $proj2 = $this->project->create($ctx['workspace_id'], 'Site 2', []);

        $this->site->create(Site::generateId(), $ctx['workspace_id'], $proj1['id'], 'dup-sub', $ctx['user_id']);
        $this->site->create(Site::generateId(), $ctx['workspace_id'], $proj2['id'], 'dup-sub', $ctx['user_id']);
    }

    public function testProjectCannotHaveTwoActiveSites(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('already has an active site');

        $ctx = $this->setupUserWithWorkspace('site_2act_' . uniqid() . '@test.com');
        $proj = $this->project->create($ctx['workspace_id'], 'Site', []);

        $this->site->create(Site::generateId(), $ctx['workspace_id'], $proj['id'], 'first', $ctx['user_id']);
        $this->site->create(Site::generateId(), $ctx['workspace_id'], $proj['id'], 'second', $ctx['user_id']);
    }

    public function testSiteCrossWorkspaceIsolation(): void
    {
        $owner = $this->setupUserWithWorkspace('site_own_' . uniqid() . '@test.com');
        $intruder = $this->setupUserWithWorkspace('site_int_' . uniqid() . '@test.com');

        $proj = $this->project->create($owner['workspace_id'], 'Site', []);
        $siteId = Site::generateId();
        $this->site->create($siteId, $owner['workspace_id'], $proj['id'], 'secret-site', $owner['user_id']);

        $this->assertNull($this->site->get($siteId, $intruder['workspace_id']));
        $this->assertNotNull($this->site->get($siteId, $owner['workspace_id']));
    }

    public function testGetSiteBySubdomain(): void
    {
        $ctx = $this->setupUserWithWorkspace('site_sub_' . uniqid() . '@test.com');
        $proj = $this->project->create($ctx['workspace_id'], 'Site', []);
        $siteId = Site::generateId();
        $this->site->create($siteId, $ctx['workspace_id'], $proj['id'], 'lookup-me', $ctx['user_id']);

        $found = $this->site->getBySubdomain('lookup-me');
        $this->assertNotNull($found);
        $this->assertEquals($siteId, $found['id']);

        $this->assertNull($this->site->getBySubdomain('nonexistent'));
    }

    public function testGetSiteByCustomDomain(): void
    {
        $ctx = $this->setupUserWithWorkspace('site_dom_' . uniqid() . '@test.com');
        $proj = $this->project->create($ctx['workspace_id'], 'Site', []);
        $siteId = Site::generateId();
        $this->site->create($siteId, $ctx['workspace_id'], $proj['id'], 'my-site', $ctx['user_id']);
        $this->site->addCustomDomain($siteId, 'www.example.com');
        $this->site->setDomainVerified($siteId, Site::DOMAIN_VERIFIED);

        $found = $this->site->getByCustomDomain('www.example.com');
        $this->assertNotNull($found);
        $this->assertEquals($siteId, $found['id']);

        $this->assertNull($this->site->getByCustomDomain('www.other.com'));
    }

    public function testDomainTakenCheck(): void
    {
        $ctx = $this->setupUserWithWorkspace('site_dom2_' . uniqid() . '@test.com');
        $proj = $this->project->create($ctx['workspace_id'], 'Site', []);
        $siteId = Site::generateId();
        $this->site->create($siteId, $ctx['workspace_id'], $proj['id'], 'site-a', $ctx['user_id']);
        $this->site->addCustomDomain($siteId, 'www.conflict.com');
        $this->site->setDomainVerified($siteId, Site::DOMAIN_VERIFIED);

        $this->assertTrue($this->site->isDomainTaken('www.conflict.com'));
        $this->assertFalse($this->site->isDomainTaken('www.conflict.com', $siteId)); // exclude self
        $this->assertFalse($this->site->isDomainTaken('www.available.com'));
    }

    public function testAddRemoveCustomDomain(): void
    {
        $ctx = $this->setupUserWithWorkspace('site_dom3_' . uniqid() . '@test.com');
        $proj = $this->project->create($ctx['workspace_id'], 'Site', []);
        $siteId = Site::generateId();
        $this->site->create($siteId, $ctx['workspace_id'], $proj['id'], 'my-site', $ctx['user_id']);

        // Add
        $this->assertTrue($this->site->addCustomDomain($siteId, 'www.example.com'));
        $site = $this->site->getById($siteId);
        $this->assertEquals('www.example.com', $site['custom_domain']);
        $this->assertEquals(0, (int) $site['custom_domain_verified']);

        // Verify
        $this->assertTrue($this->site->setDomainVerified($siteId, Site::DOMAIN_VERIFIED));
        $site = $this->site->getById($siteId);
        $this->assertEquals(1, (int) $site['custom_domain_verified']);

        // Remove
        $this->assertTrue($this->site->removeCustomDomain($siteId));
        $site = $this->site->getById($siteId);
        $this->assertNull($site['custom_domain']);
        $this->assertEquals(0, (int) $site['custom_domain_verified']);
    }

    public function testListSitesForWorkspace(): void
    {
        $ctx = $this->setupUserWithWorkspace('site_list_' . uniqid() . '@test.com');
        $proj1 = $this->project->create($ctx['workspace_id'], 'Site 1', []);
        $proj2 = $this->project->create($ctx['workspace_id'], 'Site 2', []);

        $this->site->create(Site::generateId(), $ctx['workspace_id'], $proj1['id'], 'alpha', $ctx['user_id']);
        $this->site->create(Site::generateId(), $ctx['workspace_id'], $proj2['id'], 'beta', $ctx['user_id']);

        $sites = $this->site->listForWorkspace($ctx['workspace_id']);
        $this->assertCount(2, $sites);
    }

    public function testCountActiveInWorkspace(): void
    {
        $ctx = $this->setupUserWithWorkspace('site_cnt_' . uniqid() . '@test.com');
        $proj1 = $this->project->create($ctx['workspace_id'], 'Site 1', []);
        $proj2 = $this->project->create($ctx['workspace_id'], 'Site 2', []);

        $siteId1 = Site::generateId();
        $this->site->create($siteId1, $ctx['workspace_id'], $proj1['id'], 'one', $ctx['user_id']);
        $this->site->create(Site::generateId(), $ctx['workspace_id'], $proj2['id'], 'two', $ctx['user_id']);

        $this->assertEquals(2, $this->site->countActiveInWorkspace($ctx['workspace_id']));

        // Soft-delete one
        $this->site->softDelete($siteId1);
        $this->assertEquals(1, $this->site->countActiveInWorkspace($ctx['workspace_id']));
    }

    public function testSoftDelete(): void
    {
        $ctx = $this->setupUserWithWorkspace('site_del_' . uniqid() . '@test.com');
        $proj = $this->project->create($ctx['workspace_id'], 'Site', []);
        $siteId = Site::generateId();
        $this->site->create($siteId, $ctx['workspace_id'], $proj['id'], 'doomed', $ctx['user_id']);

        $this->assertTrue($this->site->softDelete($siteId));

        $site = $this->site->getById($siteId);
        $this->assertEquals(Site::STATUS_DELETED, $site['status']);
    }

    // ---------------------------------------------------------------
    // SiteVersion
    // ---------------------------------------------------------------

    public function testSiteVersionIdFormat(): void
    {
        $id = SiteVersion::generateId();
        $this->assertStringStartsWith('sv-', $id);
        $this->assertEquals(35, strlen($id)); // 'sv-' (3) + 32 hex
    }

    public function testCreateSiteVersion(): void
    {
        $ctx = $this->setupUserWithWorkspace('sv_create_' . uniqid() . '@test.com');
        $proj = $this->project->create($ctx['workspace_id'], 'Site', []);

        $buildId = Build::generateId();
        $versionId = SiteVersion::generateId();
        $manifest = [
            'entry' => 'index.html',
            'files' => [
                ['path' => 'index.html', 'size' => 4521, 'hash' => 'sha256-abc'],
                ['path' => 'assets/main.js', 'size' => 89234, 'hash' => 'sha256-def'],
            ],
        ];

        $this->siteVersion->create(
            $versionId,
            'site-parent-id',
            1,
            $buildId,
            'sites/site-id/v1/',
            $manifest,
            $ctx['user_id']
        );

        $fetched = $this->siteVersion->get('site-parent-id', 1);
        $this->assertNotNull($fetched);
        $this->assertEquals($buildId, $fetched['build_id']);
        $this->assertEquals('sites/site-id/v1/', $fetched['storage_key']);
        $this->assertEquals($manifest, $fetched['manifest']);
    }

    public function testSiteVersionUniqueConstraint(): void
    {
        $ctx = $this->setupUserWithWorkspace('sv_uniq_' . uniqid() . '@test.com');
        $buildId = Build::generateId();

        $this->siteVersion->create(
            SiteVersion::generateId(),
            'site-unique',
            1,
            $buildId,
            'sites/site-unique/v1/',
            ['entry' => 'index.html', 'files' => []],
            $ctx['user_id']
        );

        // Duplicate (site_id, version) must fail
        $this->expectException(\PDOException::class);
        $this->siteVersion->create(
            SiteVersion::generateId(),
            'site-unique',
            1,
            $buildId,
            'sites/site-unique/v1/',
            ['entry' => 'index.html', 'files' => []],
            $ctx['user_id']
        );
    }

    public function testListSiteVersions(): void
    {
        $ctx = $this->setupUserWithWorkspace('sv_list_' . uniqid() . '@test.com');
        $buildId = Build::generateId();

        for ($v = 1; $v <= 3; $v++) {
            $this->siteVersion->create(
                SiteVersion::generateId(),
                'site-list',
                $v,
                $buildId,
                "sites/site-list/v{$v}/",
                ['entry' => 'index.html', 'files' => []],
                $ctx['user_id']
            );
        }

        $versions = $this->siteVersion->listForSite('site-list');
        $this->assertCount(3, $versions);
        // Newest first
        $this->assertEquals(3, (int) $versions[0]['version']);
        $this->assertEquals(1, (int) $versions[2]['version']);
    }

    public function testGetLatestVersion(): void
    {
        $ctx = $this->setupUserWithWorkspace('sv_latest_' . uniqid() . '@test.com');
        $buildId = Build::generateId();

        for ($v = 1; $v <= 5; $v++) {
            $this->siteVersion->create(
                SiteVersion::generateId(),
                'site-latest',
                $v,
                $buildId,
                "sites/site-latest/v{$v}/",
                ['entry' => 'index.html', 'files' => []],
                $ctx['user_id']
            );
        }

        $latest = $this->siteVersion->getLatest('site-latest');
        $this->assertNotNull($latest);
        $this->assertEquals(5, (int) $latest['version']);
    }

    public function testGetMaxVersion(): void
    {
        $ctx = $this->setupUserWithWorkspace('sv_max_' . uniqid() . '@test.com');
        $buildId = Build::generateId();

        $this->assertEquals(0, $this->siteVersion->getMaxVersion('site-empty'));

        for ($v = 1; $v <= 3; $v++) {
            $this->siteVersion->create(
                SiteVersion::generateId(),
                'site-max',
                $v,
                $buildId,
                "sites/site-max/v{$v}/",
                ['entry' => 'index.html', 'files' => []],
                $ctx['user_id']
            );
        }

        $this->assertEquals(3, $this->siteVersion->getMaxVersion('site-max'));
    }

    public function testCopyVersion(): void
    {
        $ctx = $this->setupUserWithWorkspace('sv_copy_' . uniqid() . '@test.com');
        $buildId = Build::generateId();
        $manifest = ['entry' => 'index.html', 'files' => [['path' => 'style.css', 'size' => 100, 'hash' => 'sha256-xyz']]];

        // Create original
        $origId = SiteVersion::generateId();
        $this->siteVersion->create(
            $origId,
            'site-copy',
            1,
            $buildId,
            'sites/site-copy/v1/',
            $manifest,
            $ctx['user_id']
        );

        $original = $this->siteVersion->get('site-copy', 1);

        // Copy it as version 2
        $copyId = SiteVersion::generateId();
        $this->siteVersion->copy($copyId, 'site-copy', 2, $original, $ctx['user_id']);

        $copied = $this->siteVersion->get('site-copy', 2);
        $this->assertNotNull($copied);
        $this->assertEquals($buildId, $copied['build_id']);
        $this->assertEquals('sites/site-copy/v1/', $copied['storage_key']);
        $this->assertEquals($manifest, $copied['manifest']);
        $this->assertNotEquals($origId, $copied['id']); // different ID
    }

    // ---------------------------------------------------------------
    // Site — version increment + integration
    // ---------------------------------------------------------------

    public function testIncrementVersion(): void
    {
        $ctx = $this->setupUserWithWorkspace('site_ver_' . uniqid() . '@test.com');
        $proj = $this->project->create($ctx['workspace_id'], 'Site', []);
        $siteId = Site::generateId();
        $this->site->create($siteId, $ctx['workspace_id'], $proj['id'], 'ver-site', $ctx['user_id']);

        $v1 = $this->site->incrementVersion($siteId);
        $this->assertEquals(1, $v1);

        $v2 = $this->site->incrementVersion($siteId);
        $this->assertEquals(2, $v2);
    }

    public function testFullPublishVersionFlow(): void
    {
        // Simulate: publish → v1, publish again → v2, rollback → v3
        $ctx = $this->setupUserWithWorkspace('pub_flow_' . uniqid() . '@test.com');
        $proj = $this->project->create($ctx['workspace_id'], 'My Site', []);

        // --- Publish #1 ---
        $siteId = Site::generateId();
        $this->site->create($siteId, $ctx['workspace_id'], $proj['id'], 'flow-site', $ctx['user_id']);

        $buildId1 = Build::generateId();
        $vNum1 = $this->site->incrementVersion($siteId); // 1
        $vId1 = SiteVersion::generateId();
        $this->siteVersion->create(
            $vId1,
            $siteId,
            $vNum1,
            $buildId1,
            "sites/{$siteId}/v1/",
            ['entry' => 'index.html', 'files' => []],
            $ctx['user_id']
        );

        // --- Publish #2 ---
        $buildId2 = Build::generateId();
        $vNum2 = $this->site->incrementVersion($siteId); // 2
        $vId2 = SiteVersion::generateId();
        $this->siteVersion->create(
            $vId2,
            $siteId,
            $vNum2,
            $buildId2,
            "sites/{$siteId}/v2/",
            ['entry' => 'index.html', 'files' => [['path' => 'new.js', 'size' => 100, 'hash' => 'sha256-new']]],
            $ctx['user_id']
        );

        // --- Rollback to v1 → creates v3 ---
        $v1 = $this->siteVersion->get($siteId, 1);
        $vNum3 = $this->site->incrementVersion($siteId); // 3
        $vId3 = SiteVersion::generateId();
        $this->siteVersion->copy($vId3, $siteId, $vNum3, $v1, $ctx['user_id']);

        // Verify
        $site = $this->site->getById($siteId);
        $this->assertEquals(3, (int) $site['current_version']);

        $v3 = $this->siteVersion->get($siteId, 3);
        $this->assertEquals("sites/{$siteId}/v1/", $v3['storage_key']); // same storage as v1
        $this->assertEquals($buildId1, $v3['build_id']); // same build as v1

        $allVersions = $this->siteVersion->listForSite($siteId);
        $this->assertCount(3, $allVersions);
    }

    public function testGetByProject(): void
    {
        $ctx = $this->setupUserWithWorkspace('site_proj_' . uniqid() . '@test.com');
        $proj = $this->project->create($ctx['workspace_id'], 'Site', []);
        $siteId = Site::generateId();
        $this->site->create($siteId, $ctx['workspace_id'], $proj['id'], 'proj-site', $ctx['user_id']);

        $found = $this->site->getByProject($proj['id'], $ctx['workspace_id']);
        $this->assertNotNull($found);
        $this->assertEquals($siteId, $found['id']);

        // No active site for project without one
        $proj2 = $this->project->create($ctx['workspace_id'], 'Site 2', []);
        $this->assertNull($this->site->getByProject($proj2['id'], $ctx['workspace_id']));
    }

    public function testGetPendingDomainVerifications(): void
    {
        $ctx = $this->setupUserWithWorkspace('site_pend_' . uniqid() . '@test.com');
        $proj = $this->project->create($ctx['workspace_id'], 'Site', []);
        $siteId = Site::generateId();
        $this->site->create($siteId, $ctx['workspace_id'], $proj['id'], 'pending-site', $ctx['user_id']);
        $this->site->addCustomDomain($siteId, 'www.example.com');

        $pending = $this->site->getPendingDomainVerifications();
        $this->assertCount(1, $pending);
        $this->assertEquals($siteId, $pending[0]['id']);

        // After verifying, should not appear
        $this->site->setDomainVerified($siteId, Site::DOMAIN_VERIFIED);
        $pending = $this->site->getPendingDomainVerifications();
        $this->assertCount(0, $pending);
    }

    public function testPurgeDeletedSites(): void
    {
        $ctx = $this->setupUserWithWorkspace('site_purge_' . uniqid() . '@test.com');
        $proj = $this->project->create($ctx['workspace_id'], 'Site', []);
        $siteId = Site::generateId();
        $this->site->create($siteId, $ctx['workspace_id'], $proj['id'], 'purge-site', $ctx['user_id']);
        $this->site->softDelete($siteId);

        // Site was soft-deleted at time() = now. updated_at ≈ now.
        // purgeDeletedOlderThan(threshold) deletes sites where updated_at < threshold.
        //
        // Within quarantine: cutoff = now - 30 days. updated_at (now) is NOT < cutoff, so not purged.
        $quarantineCutoff = time() - (30 * 86400);
        $purged = $this->site->purgeDeletedOlderThan($quarantineCutoff);
        $this->assertEquals(0, $purged, 'Site should not be purged within 30-day quarantine');

        // After quarantine: simulate 31 days passing by setting updated_at to 31 days ago
        $db = Database::connection();
        $pastTimestamp = time() - (31 * 86400);
        $stmt = $db->prepare('UPDATE sites SET updated_at = ? WHERE id = ?');
        $stmt->execute([$pastTimestamp, $siteId]);

        $purged = $this->site->purgeDeletedOlderThan($quarantineCutoff);
        $this->assertEquals(1, $purged, 'Site should be purged after 30-day quarantine');

        $this->assertNull($this->site->getById($siteId));
    }
}
