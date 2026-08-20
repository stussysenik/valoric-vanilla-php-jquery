<?php

declare(strict_types=1);

namespace Valoric\Tests;

use PHPUnit\Framework\TestCase;
use Valoric\RecipeCatalog;
use Valoric\DocumentValidator;
use Valoric\DocumentRenderer;
use Valoric\Grammar;
use Valoric\LayoutEngine;

/**
 * Tests the request-to-render path: recipe → fork → fill → validate → render.
 * This is the core path for Slice 1 (recipe catalog to credible preview).
 */
final class RecipeRenderTest extends TestCase
{
    private RecipeCatalog $catalog;
    private DocumentValidator $validator;
    private DocumentRenderer $renderer;
    private Grammar $grammar;
    private LayoutEngine $layout;

    protected function setUp(): void
    {
        $this->catalog = new RecipeCatalog();
        $this->validator = new DocumentValidator();
        $this->grammar = new Grammar();
        $this->layout = new LayoutEngine($this->grammar);
        $this->renderer = new DocumentRenderer($this->layout);
    }

    /**
     * Simulate the full request-to-render path that the API endpoint performs.
     * This is the core Slice 1 behavioral test.
     */
    public function testRecipeRequestToRenderPath(): void
    {
        $recipeId = 'bistro-signal';
        $description = 'A cozy Italian restaurant in Brooklyn serving handmade pasta';

        // Step 1: Get recipe from catalog
        $recipe = $this->catalog->get($recipeId);
        $this->assertNotNull($recipe, 'Recipe should exist in catalog');

        // Step 2: Fork recipe (creates a working document)
        $document = $this->catalog->fork($recipeId);
        $this->assertNotNull($document, 'Fork should return a document');

        // Step 3: Fill content (simulating what the API does)
        $document = $this->fillContent($document, [
            'business' => 'Bella Notte',
            'tagline' => 'Handmade pasta in the heart of Brooklyn',
            'description' => $description,
            'email' => 'hello@bellanotte.example.com',
            'phone' => '(718) 555-0123',
            'location' => 'Brooklyn, NY',
        ]);

        // Step 4: Validate
        $valResult = $this->validator->validate($document);
        $this->assertTrue(
            $valResult['ok'],
            'Filled document should pass validation: ' . json_encode($valResult['errors'])
        );

        // Step 5: Render to HTML
        $html = $this->renderer->render($document);

        // Step 6: Verify output
        $this->assertStringContainsString('<!DOCTYPE html>', $html);
        $this->assertStringContainsString('Bella Notte', $html);
        $this->assertStringContainsString('Handmade pasta', $html);
        $this->assertStringContainsString('bellanotte.example.com', $html);
        $this->assertStringContainsString('(718) 555-0123', $html);
    }

    /**
     * All three starter recipes must render successfully through the full path.
     */
    public function testAllStarterRecipesRender(): void
    {
        $recipes = $this->catalog->list();
        $this->assertGreaterThanOrEqual(3, count($recipes), 'Should have at least 3 recipes');

        foreach ($recipes as $summary) {
            $document = $this->catalog->fork($summary['id']);
            $this->assertNotNull($document, "Fork of {$summary['id']} should not be null");

            // Fill with sample content
            $document = $this->fillContent($document, [
                'business' => 'Test Business',
                'tagline' => 'A great tagline for testing',
                'description' => 'A detailed description of the business.',
                'email' => 'test@example.com',
                'phone' => '555-0100',
                'location' => 'Test City',
            ]);

            // Validate
            $valResult = $this->validator->validate($document);
            $this->assertTrue(
                $valResult['ok'],
                "{$summary['id']} should pass validation: " . json_encode($valResult['errors'])
            );

            // Render
            $html = $this->renderer->render($document);
            $this->assertStringContainsString('<!DOCTYPE html>', $html);
            $this->assertStringContainsString('Test Business', $html);
        }
    }

    /**
     * The same document must produce byte-identical HTML on repeated renders.
     * This is the determinism contract from the spec.
     */
    public function testRenderIsDeterministic(): void
    {
        $document = $this->catalog->fork('service-launch');
        $document = $this->fillContent($document, [
            'business' => 'Deterministic Co',
            'tagline' => 'Same output every time',
            'description' => 'Testing render determinism.',
        ]);

        $html1 = $this->renderer->render($document);
        $html2 = $this->renderer->render($document);

        $this->assertSame($html1, $html2, 'Repeated renders of the same document must be byte-identical');
    }

    /**
     * Rendered output must not contain unescaped user content.
     */
    public function testUserContentIsEscaped(): void
    {
        $document = $this->catalog->fork('shop-front');
        $document = $this->fillContent($document, [
            'business' => 'Test <script>alert("xss")</script>',
            'tagline' => 'A "great" business & more',
            'description' => 'Description with <b>tags</b> & ampersands',
        ]);

        $html = $this->renderer->render($document);

        // Script tags should be escaped
        $this->assertStringNotContainsString('<script>alert', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);

        // Ampersands should be escaped
        $this->assertStringNotContainsString(' & more', $html);
        $this->assertStringContainsString(' &amp; more', $html);
    }

    /**
     * Unknown module types should be silently skipped (not crash the renderer).
     */
    public function testUnknownModuleTypeIsSkipped(): void
    {
        $document = [
            'recipe_id' => null,
            'version' => 1,
            'theme' => ['palette' => 'mono', 'tone' => 'minimal'],
            'modules' => [
                [
                    'id' => 'mod-test10001',
                    'type' => 'hero',
                    'variant' => 'split',
                    'props' => ['headline' => 'Hello'],
                ],
                [
                    'id' => 'mod-test10002',
                    'type' => 'unknown-future-module',
                    'variant' => 'default',
                    'props' => [],
                ],
                [
                    'id' => 'mod-test10003',
                    'type' => 'contact',
                    'variant' => 'default',
                    'props' => [],
                ],
            ],
        ];

        $html = $this->renderer->render($document);

        // Hero and contact should render, unknown should be skipped
        $this->assertStringContainsString('Hello', $html);
        $this->assertStringContainsString('Get In Touch', $html);
    }

    /**
     * The renderer must produce valid HTML structure.
     */
    public function testRenderedHtmlHasValidStructure(): void
    {
        $document = $this->catalog->fork('studio-reel');
        $document = $this->fillContent($document, [
            'business' => 'Studio Test',
            'tagline' => 'Minimal design studio',
        ]);

        $html = $this->renderer->render($document);

        $this->assertStringContainsString('<html lang="en">', $html);
        $this->assertStringContainsString('<head>', $html);
        $this->assertStringContainsString('<body', $html);
        $this->assertStringContainsString('</body></html>', $html);
        $this->assertStringContainsString('viewport', $html);
    }

    /**
     * Document with empty content should still render (empty state contract).
     */
    public function testEmptyContentRenders(): void
    {
        $document = $this->catalog->fork('product-pulse');
        // Fill with empty strings (no user input)
        $document = $this->fillContent($document, [
            'business' => '',
            'tagline' => '',
            'description' => '',
        ]);

        $valResult = $this->validator->validate($document);
        $this->assertTrue($valResult['ok']);

        $html = $this->renderer->render($document);
        $this->assertStringContainsString('<!DOCTYPE html>', $html);
        $this->assertNotEmpty($html);
    }

    /**
     * Module types from the spec must all be supported by the renderer.
     */
    public function testSupportedModuleTypesCoverSpecVocabulary(): void
    {
        $supported = $this->renderer->supportedModuleTypes();

        $expectedTypes = [
            'hero', 'proof-strip', 'feature-grid', 'testimonial',
            'logo-cloud', 'steps', 'pricing', 'faq', 'cta', 'footer',
            'about', 'features', 'gallery', 'menu', 'testimonials',
            'contact', 'team', 'hours',
        ];

        foreach ($expectedTypes as $type) {
            $this->assertContains($type, $supported, "Module type '{$type}' should be supported");
        }
    }

    /**
     * Render output should not contain runtime timestamps or random IDs
     * (determinism contract).
     */
    public function testRenderHasNoRandomArtifacts(): void
    {
        $document = $this->catalog->fork('service-launch');
        $document = $this->fillContent($document, [
            'business' => 'No Random',
        ]);

        $html = $this->renderer->render($document);

        // Should not contain date() output or random hex strings
        $this->assertStringNotContainsString(date('Y'), $html);
        $this->assertDoesNotMatchRegularExpression('/mod-[a-f0-9]{8}/', $html);
    }

    // ── Helper ─────────────────────────────────────────────────────────────

    /**
     * Fill document module props with user content (mirrors API endpoint logic).
     */
    private function fillContent(array $document, array $content): array
    {
        $business = $content['business'] ?? '';
        $tagline = $content['tagline'] ?? '';
        $description = $content['description'] ?? '';
        $email = $content['email'] ?? '';
        $phone = $content['phone'] ?? '';
        $location = $content['location'] ?? '';

        foreach ($document['modules'] as $i => $module) {
            switch ($module['type']) {
                case 'hero':
                    $document['modules'][$i]['props']['headline'] = $business;
                    $document['modules'][$i]['props']['subhead'] = $tagline;
                    break;
                case 'about':
                    $document['modules'][$i]['props']['body'] = $description;
                    break;
                case 'contact':
                    $document['modules'][$i]['props']['email'] = $email;
                    $document['modules'][$i]['props']['phone'] = $phone;
                    $document['modules'][$i]['props']['location'] = $location;
                    break;
                case 'footer':
                    $document['modules'][$i]['props']['company'] = $business;
                    break;
            }
        }

        return $document;
    }
}
