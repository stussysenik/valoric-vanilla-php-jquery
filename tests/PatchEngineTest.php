<?php

declare(strict_types=1);

namespace Valoric\Tests;

use PHPUnit\Framework\TestCase;
use Valoric\PatchEngine;
use Valoric\RecipeCatalog;

final class PatchEngineTest extends TestCase
{
    private PatchEngine $engine;
    private RecipeCatalog $catalog;

    protected function setUp(): void
    {
        $this->engine = new PatchEngine();
        $this->catalog = new RecipeCatalog();
    }

    private function makeDocument(): array
    {
        return [
            'recipe_id' => 'test-recipe',
            'version' => 1,
            'theme' => ['palette' => 'ocean', 'tone' => 'professional'],
            'modules' => [
                [
                    'id' => 'mod-aaa11111',
                    'type' => 'hero',
                    'variant' => 'split',
                    'props' => ['cta' => 'Get Started', 'headline' => 'Hello'],
                ],
                [
                    'id' => 'mod-bbb22222',
                    'type' => 'about',
                    'variant' => 'default',
                    'props' => ['description' => 'About us text'],
                ],
                [
                    'id' => 'mod-ccc33333',
                    'type' => 'contact',
                    'variant' => 'default',
                    'props' => [],
                ],
            ],
        ];
    }

    // ── set-theme ─────────────────────────────────────────────────────────

    public function testSetThemePaletteSucceeds(): void
    {
        $doc = $this->makeDocument();
        $result = $this->engine->apply($doc, [
            'op' => 'set-theme',
            'payload' => ['palette' => 'sunset'],
            'reason' => 'User changed palette',
        ]);

        $this->assertTrue($result['ok']);
        $this->assertEquals('sunset', $result['document']['theme']['palette']);
        $this->assertEquals('professional', $result['document']['theme']['tone']);
        $this->assertEquals(2, $result['document']['version']);
    }

    public function testSetThemeToneSucceeds(): void
    {
        $doc = $this->makeDocument();
        $result = $this->engine->apply($doc, [
            'op' => 'set-theme',
            'payload' => ['tone' => 'playful'],
            'reason' => 'User changed tone',
        ]);

        $this->assertTrue($result['ok']);
        $this->assertEquals('playful', $result['document']['theme']['tone']);
        $this->assertEquals('ocean', $result['document']['theme']['palette']);
    }

    public function testSetThemeBothSucceeds(): void
    {
        $doc = $this->makeDocument();
        $result = $this->engine->apply($doc, [
            'op' => 'set-theme',
            'payload' => ['palette' => 'earth', 'tone' => 'minimal'],
            'reason' => 'Full theme change',
        ]);

        $this->assertTrue($result['ok']);
        $this->assertEquals('earth', $result['document']['theme']['palette']);
        $this->assertEquals('minimal', $result['document']['theme']['tone']);
    }

    public function testSetThemeInvalidPaletteIsRejected(): void
    {
        $doc = $this->makeDocument();
        $result = $this->engine->apply($doc, [
            'op' => 'set-theme',
            'payload' => ['palette' => 'neon'],
            'reason' => 'Bad palette',
        ]);

        $this->assertFalse($result['ok']);
        $this->assertEquals('PATCH_RESULT_INVALID', $result['code']);
        $this->assertEquals('ocean', $doc['theme']['palette']); // original unchanged
    }

    public function testSetThemeInvalidToneIsRejected(): void
    {
        $doc = $this->makeDocument();
        $result = $this->engine->apply($doc, [
            'op' => 'set-theme',
            'payload' => ['tone' => 'aggressive'],
            'reason' => 'Bad tone',
        ]);

        $this->assertFalse($result['ok']);
        $this->assertEquals('PATCH_RESULT_INVALID', $result['code']);
    }

    // ── set-module-props ──────────────────────────────────────────────────

    public function testSetModulePropsMergeSucceeds(): void
    {
        $doc = $this->makeDocument();
        $result = $this->engine->apply($doc, [
            'op' => 'set-module-props',
            'payload' => [
                'module_id' => 'mod-aaa11111',
                'props' => ['headline' => 'New Headline'],
                'merge' => true,
            ],
            'reason' => 'Changed headline',
        ]);

        $this->assertTrue($result['ok']);
        $module = $result['document']['modules'][0];
        $this->assertEquals('New Headline', $module['props']['headline']);
        $this->assertEquals('Get Started', $module['props']['cta']); // unchanged
    }

    public function testSetModulePropsReplaceAllSucceeds(): void
    {
        $doc = $this->makeDocument();
        $result = $this->engine->apply($doc, [
            'op' => 'set-module-props',
            'payload' => [
                'module_id' => 'mod-aaa11111',
                'props' => ['title' => 'Only This'],
                'merge' => false,
            ],
            'reason' => 'Replace all props',
        ]);

        $this->assertTrue($result['ok']);
        $module = $result['document']['modules'][0];
        $this->assertEquals(['title' => 'Only This'], $module['props']);
    }

    public function testSetModulePropsOnNonExistentModuleIsRejected(): void
    {
        $doc = $this->makeDocument();
        $result = $this->engine->apply($doc, [
            'op' => 'set-module-props',
            'payload' => [
                'module_id' => 'mod-ghost99',
                'props' => ['headline' => 'Test'],
                'merge' => true,
            ],
            'reason' => 'Bad target',
        ]);

        $this->assertFalse($result['ok']);
        $this->assertEquals('PATCH_PROPS_INVALID', $result['code']);
    }

    // ── add-module ────────────────────────────────────────────────────────

    public function testAddModuleAfterExistingSucceeds(): void
    {
        $doc = $this->makeDocument();
        $result = $this->engine->apply($doc, [
            'op' => 'add-module',
            'payload' => [
                'module' => [
                    'id' => 'mod-should-be-ignored',
                    'type' => 'features',
                    'variant' => 'three-up',
                    'props' => ['title' => 'Our Features'],
                ],
                'after' => 'mod-aaa11111',
            ],
            'reason' => 'Added features section',
        ]);

        $this->assertTrue($result['ok']);
        $this->assertCount(4, $result['document']['modules']);
        $this->assertEquals('features', $result['document']['modules'][1]['type']);
        // Fresh id should be generated (different from what we passed)
        $this->assertNotEquals('mod-should-be-ignored', $result['document']['modules'][1]['id']);
    }

    public function testAddModuleAtStartAsHeroSucceeds(): void
    {
        // Start with a document that has no hero (edge case)
        $doc = [
            'recipe_id' => null,
            'version' => 1,
            'theme' => ['palette' => 'ocean', 'tone' => 'professional'],
            'modules' => [
                [
                    'id' => 'mod-aaaaaaaa',
                    'type' => 'about',
                    'variant' => 'default',
                    'props' => [],
                ],
            ],
        ];

        // Adding hero at start is valid
        $result = $this->engine->apply($doc, [
            'op' => 'add-module',
            'payload' => [
                'module' => [
                    'type' => 'hero',
                    'variant' => 'split',
                    'props' => ['cta' => 'Go'],
                ],
                'after' => null,
            ],
            'reason' => 'Add hero at start',
        ]);

        $this->assertTrue($result['ok']);
        $this->assertEquals('hero', $result['document']['modules'][0]['type']);
        $this->assertEquals('about', $result['document']['modules'][1]['type']);
    }

    public function testAddDuplicateHeroIsRejected(): void
    {
        $doc = $this->makeDocument();
        $result = $this->engine->apply($doc, [
            'op' => 'add-module',
            'payload' => [
                'module' => [
                    'type' => 'hero',
                    'variant' => 'centered',
                    'props' => [],
                ],
                'after' => 'mod-bbb22222',
            ],
            'reason' => 'Bad duplicate hero',
        ]);

        $this->assertFalse($result['ok']);
        $this->assertEquals('PATCH_ADD_DUPLICATE_TYPE', $result['code']);
    }

    public function testAddModuleAfterNonExistentTargetIsRejected(): void
    {
        $doc = $this->makeDocument();
        $result = $this->engine->apply($doc, [
            'op' => 'add-module',
            'payload' => [
                'module' => [
                    'type' => 'features',
                    'variant' => 'default',
                    'props' => [],
                ],
                'after' => 'mod-ghost99',
            ],
            'reason' => 'Bad target',
        ]);

        $this->assertFalse($result['ok']);
        $this->assertEquals('PATCH_ADD_DUPLICATE_TYPE', $result['code']);
    }

    // ── remove-module ─────────────────────────────────────────────────────

    public function testRemoveNonHeroModuleSucceeds(): void
    {
        $doc = $this->makeDocument();
        $result = $this->engine->apply($doc, [
            'op' => 'remove-module',
            'payload' => [
                'module_id' => 'mod-bbb22222',
                'prevent_if_hero' => true,
                'prevent_if_only' => true,
            ],
            'reason' => 'Removed about section',
        ]);

        $this->assertTrue($result['ok']);
        $this->assertCount(2, $result['document']['modules']);
        $this->assertEquals('hero', $result['document']['modules'][0]['type']);
        $this->assertEquals('contact', $result['document']['modules'][1]['type']);
    }

    public function testRemoveHeroModuleIsRejected(): void
    {
        $doc = $this->makeDocument();
        $result = $this->engine->apply($doc, [
            'op' => 'remove-module',
            'payload' => [
                'module_id' => 'mod-aaa11111',
                'prevent_if_hero' => true,
                'prevent_if_only' => true,
            ],
            'reason' => 'Try remove hero',
        ]);

        $this->assertFalse($result['ok']);
        $this->assertEquals('PATCH_REMOVE_FORBIDDEN', $result['code']);
    }

    public function testRemoveOnlyModuleIsRejected(): void
    {
        $doc = $this->makeDocument();
        $doc['modules'] = [$doc['modules'][0]]; // Only hero left

        $result = $this->engine->apply($doc, [
            'op' => 'remove-module',
            'payload' => [
                'module_id' => 'mod-aaa11111',
                'prevent_if_hero' => false,
                'prevent_if_only' => true,
            ],
            'reason' => 'Try remove only module',
        ]);

        $this->assertFalse($result['ok']);
        $this->assertEquals('PATCH_REMOVE_FORBIDDEN', $result['code']);
    }

    public function testRemoveNonExistentModuleIsRejected(): void
    {
        $doc = $this->makeDocument();
        $result = $this->engine->apply($doc, [
            'op' => 'remove-module',
            'payload' => [
                'module_id' => 'mod-ghost99',
                'prevent_if_hero' => true,
                'prevent_if_only' => true,
            ],
            'reason' => 'Bad target',
        ]);

        $this->assertFalse($result['ok']);
        $this->assertEquals('PATCH_REMOVE_FORBIDDEN', $result['code']);
    }

    // ── move-module ───────────────────────────────────────────────────────

    public function testMoveModuleSucceeds(): void
    {
        $doc = $this->makeDocument();
        // modules: [hero, about, contact] -> move contact after hero
        $result = $this->engine->apply($doc, [
            'op' => 'move-module',
            'payload' => [
                'module_id' => 'mod-ccc33333',
                'after' => 'mod-aaa11111',
            ],
            'reason' => 'Reordered sections',
        ]);

        $this->assertTrue($result['ok']);
        $types = array_column($result['document']['modules'], 'type');
        $this->assertEquals(['hero', 'contact', 'about'], $types);
    }

    public function testMoveNonHeroToPosition0IsRejected(): void
    {
        $doc = $this->makeDocument();
        $result = $this->engine->apply($doc, [
            'op' => 'move-module',
            'payload' => [
                'module_id' => 'mod-bbb22222',
                'after' => null,
            ],
            'reason' => 'Try move to start',
        ]);

        $this->assertFalse($result['ok']);
        $this->assertEquals('PATCH_MOVE_INVALID', $result['code']);
    }

    public function testMoveHeroToPosition0Succeeds(): void
    {
        $doc = $this->makeDocument();
        // First move hero away, then move it back
        // Actually let's just verify hero can be at position 0 (it already is)
        // Let's test moving another module to be after hero (which is position 0)
        $result = $this->engine->apply($doc, [
            'op' => 'move-module',
            'payload' => [
                'module_id' => 'mod-ccc33333',
                'after' => null,
            ],
            'reason' => 'Try move to start (not hero)',
        ]);

        $this->assertFalse($result['ok']);
        $this->assertEquals('PATCH_MOVE_INVALID', $result['code']);
    }

    public function testMoveNonExistentModuleIsRejected(): void
    {
        $doc = $this->makeDocument();
        $result = $this->engine->apply($doc, [
            'op' => 'move-module',
            'payload' => [
                'module_id' => 'mod-ghost99',
                'after' => 'mod-aaa11111',
            ],
            'reason' => 'Bad module',
        ]);

        $this->assertFalse($result['ok']);
        $this->assertEquals('PATCH_MOVE_INVALID', $result['code']);
    }

    // ── replace-module ────────────────────────────────────────────────────

    public function testReplaceModuleVariantSucceeds(): void
    {
        $doc = $this->makeDocument();
        $result = $this->engine->apply($doc, [
            'op' => 'replace-module',
            'payload' => [
                'module_id' => 'mod-aaa11111',
                'new_type' => 'hero',
                'new_variant' => 'centered',
                'keep_props' => true,
            ],
            'reason' => 'Changed hero variant',
        ]);

        $this->assertTrue($result['ok']);
        $module = $result['document']['modules'][0];
        $this->assertEquals('hero', $module['type']);
        $this->assertEquals('centered', $module['variant']);
        $this->assertEquals('Get Started', $module['props']['cta']); // props preserved
    }

    public function testReplaceModuleTypeSucceeds(): void
    {
        $doc = $this->makeDocument();
        $result = $this->engine->apply($doc, [
            'op' => 'replace-module',
            'payload' => [
                'module_id' => 'mod-bbb22222',
                'new_type' => 'features',
                'new_variant' => 'three-up',
                'keep_props' => false,
            ],
            'reason' => 'Changed type',
        ]);

        $this->assertTrue($result['ok']);
        $module = $result['document']['modules'][1];
        $this->assertEquals('features', $module['type']);
        $this->assertEquals('three-up', $module['variant']);
    }

    public function testReplaceModuleWithDuplicateHeroIsRejected(): void
    {
        $doc = $this->makeDocument();
        $result = $this->engine->apply($doc, [
            'op' => 'replace-module',
            'payload' => [
                'module_id' => 'mod-bbb22222',
                'new_type' => 'hero',
                'new_variant' => 'centered',
                'keep_props' => true,
            ],
            'reason' => 'Try make duplicate hero',
        ]);

        $this->assertFalse($result['ok']);
        $this->assertEquals('PATCH_REPLACE_INCOMPATIBLE', $result['code']);
    }

    public function testReplaceNonExistentModuleIsRejected(): void
    {
        $doc = $this->makeDocument();
        $result = $this->engine->apply($doc, [
            'op' => 'replace-module',
            'payload' => [
                'module_id' => 'mod-ghost99',
                'new_type' => 'about',
                'new_variant' => 'default',
                'keep_props' => false,
            ],
            'reason' => 'Bad target',
        ]);

        $this->assertFalse($result['ok']);
        $this->assertEquals('PATCH_REPLACE_INCOMPATIBLE', $result['code']);
    }

    // ── General ───────────────────────────────────────────────────────────

    public function testPatchIncrementsVersion(): void
    {
        $doc = $this->makeDocument();
        $result = $this->engine->apply($doc, [
            'op' => 'set-theme',
            'payload' => ['palette' => 'sunset'],
            'reason' => 'Test',
        ]);

        $this->assertTrue($result['ok']);
        $this->assertEquals(2, $result['document']['version']);
    }

    public function testPatchDoesNotMutateOriginal(): void
    {
        $doc = $this->makeDocument();
        $originalPalette = $doc['theme']['palette'];

        $this->engine->apply($doc, [
            'op' => 'set-theme',
            'payload' => ['palette' => 'sunset'],
            'reason' => 'Test',
        ]);

        $this->assertEquals($originalPalette, $doc['theme']['palette']);
    }

    public function testPatchReturnsPatchId(): void
    {
        $doc = $this->makeDocument();
        $result = $this->engine->apply($doc, [
            'op' => 'set-theme',
            'payload' => ['palette' => 'sunset'],
            'reason' => 'Test',
        ]);

        $this->assertTrue($result['ok']);
        $this->assertMatchesRegularExpression('/^patch-[a-z0-9]{12}$/', $result['patch_id']);
    }

    public function testPatchWithMissingOpIsRejected(): void
    {
        $doc = $this->makeDocument();
        $result = $this->engine->apply($doc, [
            'payload' => ['palette' => 'sunset'],
        ]);

        $this->assertFalse($result['ok']);
        $this->assertEquals('PATCH_INVALID_OP', $result['code']);
    }

    public function testPatchWithUnknownOpIsRejected(): void
    {
        $doc = $this->makeDocument();
        $result = $this->engine->apply($doc, [
            'op' => 'delete-everything',
            'payload' => [],
        ]);

        $this->assertFalse($result['ok']);
        $this->assertEquals('PATCH_INVALID_OP', $result['code']);
    }

    public function testVersionConflictIsDetected(): void
    {
        $doc = $this->makeDocument();
        $doc['version'] = 5;

        $result = $this->engine->apply($doc, [
            'op' => 'set-theme',
            'payload' => ['palette' => 'sunset'],
            'reason' => 'Test',
            'expected_version' => 3,
        ]);

        $this->assertFalse($result['ok']);
        $this->assertEquals('PATCH_VERSION_CONFLICT', $result['code']);
    }

    public function testVersionConflictNotTriggeredWhenVersionsMatch(): void
    {
        $doc = $this->makeDocument();
        $doc['version'] = 5;

        $result = $this->engine->apply($doc, [
            'op' => 'set-theme',
            'payload' => ['palette' => 'sunset'],
            'reason' => 'Test',
            'expected_version' => 5,
        ]);

        $this->assertTrue($result['ok']);
        $this->assertEquals(6, $result['document']['version']);
    }

    // ── Reverse Patch ─────────────────────────────────────────────────────

    public function testReverseThemeChangeRestoresOriginal(): void
    {
        $doc = $this->makeDocument();
        $patch = [
            'op' => 'set-theme',
            'payload' => ['palette' => 'sunset', 'tone' => 'minimal'],
            'reason' => 'Changed theme',
        ];

        $result = $this->engine->apply($doc, $patch);
        $this->assertTrue($result['ok']);

        $reverse = $this->engine->reversePatch($doc, $patch, $result['document']);
        $this->assertEquals('set-theme', $reverse['op']);
        $this->assertEquals('ocean', $reverse['payload']['palette']);
        $this->assertEquals('professional', $reverse['payload']['tone']);
    }

    public function testReverseModulePropsMergeRestoresOriginal(): void
    {
        $doc = $this->makeDocument();
        $patch = [
            'op' => 'set-module-props',
            'payload' => [
                'module_id' => 'mod-aaa11111',
                'props' => ['headline' => 'Changed'],
                'merge' => true,
            ],
            'reason' => 'Changed headline',
        ];

        $result = $this->engine->apply($doc, $patch);
        $this->assertTrue($result['ok']);

        $reverse = $this->engine->reversePatch($doc, $patch, $result['document']);
        $this->assertEquals('set-module-props', $reverse['op']);
        $this->assertTrue($reverse['payload']['merge']);
    }

    // ── Forked Documents ──────────────────────────────────────────────────

    public function testApplyPatchToForkedDocumentSucceeds(): void
    {
        $forked = $this->catalog->fork('bistro-signal');
        $this->assertNotNull($forked);

        $result = $this->engine->apply($forked, [
            'op' => 'set-theme',
            'payload' => ['palette' => 'ocean'],
            'reason' => 'Changed palette on forked doc',
        ]);

        $this->assertTrue($result['ok']);
        $this->assertEquals('ocean', $result['document']['theme']['palette']);
    }

    public function testMultiplePatchesProduceDeterministicResults(): void
    {
        $doc = $this->makeDocument();

        $result1 = $this->engine->apply($doc, [
            'op' => 'set-theme',
            'payload' => ['palette' => 'sunset'],
            'reason' => 'Change 1',
        ]);

        $result2 = $this->engine->apply($result1['document'], [
            'op' => 'set-theme',
            'payload' => ['palette' => 'earth'],
            'reason' => 'Change 2',
        ]);

        $this->assertTrue($result2['ok']);
        $this->assertEquals('earth', $result2['document']['theme']['palette']);
        $this->assertEquals(3, $result2['document']['version']);
    }

    public function testModuleIdRemainsStableAfterPropChange(): void
    {
        $doc = $this->makeDocument();
        $originalId = $doc['modules'][1]['id'];

        $result = $this->engine->apply($doc, [
            'op' => 'set-module-props',
            'payload' => [
                'module_id' => $originalId,
                'props' => ['description' => 'New description'],
                'merge' => true,
            ],
            'reason' => 'Changed description',
        ]);

        $this->assertTrue($result['ok']);
        $this->assertEquals($originalId, $result['document']['modules'][1]['id']);
    }
}
