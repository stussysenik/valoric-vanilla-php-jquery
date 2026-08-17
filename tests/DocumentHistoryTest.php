<?php

declare(strict_types=1);

namespace Valoric\Tests;

use PHPUnit\Framework\TestCase;
use Valoric\DocumentHistory;
use Valoric\RecipeCatalog;

final class DocumentHistoryTest extends TestCase
{
    private RecipeCatalog $catalog;

    protected function setUp(): void
    {
        $this->catalog = new RecipeCatalog();
    }

    private function makeHistory(): DocumentHistory
    {
        $doc = [
            'recipe_id' => 'test-recipe',
            'version' => 1,
            'theme' => ['palette' => 'ocean', 'tone' => 'professional'],
            'modules' => [
                [
                    'id' => 'mod-aaa11111',
                    'type' => 'hero',
                    'variant' => 'split',
                    'props' => ['cta' => 'Get Started'],
                ],
                [
                    'id' => 'mod-bbb22222',
                    'type' => 'about',
                    'variant' => 'default',
                    'props' => [],
                ],
                [
                    'id' => 'mod-ccc33333',
                    'type' => 'contact',
                    'variant' => 'default',
                    'props' => [],
                ],
            ],
        ];

        return new DocumentHistory($doc);
    }

    public function testUndoRevertsDocumentToPreviousState(): void
    {
        $history = $this->makeHistory();
        $originalPalette = $history->document()['theme']['palette'];

        // Apply a patch
        $history->applyPatch([
            'op' => 'set-theme',
            'payload' => ['palette' => 'sunset'],
            'reason' => 'Changed palette',
        ]);

        $this->assertEquals('sunset', $history->document()['theme']['palette']);

        // Undo
        $result = $history->undo();
        $this->assertTrue($result['ok']);
        $this->assertEquals($originalPalette, $result['document']['theme']['palette']);
    }

    public function testUndoIncrementsVersion(): void
    {
        $history = $this->makeHistory();
        $this->assertEquals(1, $history->version());

        $history->applyPatch([
            'op' => 'set-theme',
            'payload' => ['palette' => 'sunset'],
            'reason' => 'Change 1',
        ]);
        $this->assertEquals(2, $history->version());

        $history->undo();
        $this->assertEquals(3, $history->version()); // Undo creates a new version
    }

    public function testRedoReappliesUndonePatch(): void
    {
        $history = $this->makeHistory();

        $history->applyPatch([
            'op' => 'set-theme',
            'payload' => ['palette' => 'earth'],
            'reason' => 'Changed palette',
        ]);
        $this->assertEquals('earth', $history->document()['theme']['palette']);

        $history->undo();
        $this->assertEquals('ocean', $history->document()['theme']['palette']);

        $result = $history->redo();
        $this->assertTrue($result['ok']);
        $this->assertEquals('earth', $result['document']['theme']['palette']);
    }

    public function testNewPatchClearsRedoStack(): void
    {
        $history = $this->makeHistory();

        $history->applyPatch([
            'op' => 'set-theme',
            'payload' => ['palette' => 'sunset'],
            'reason' => 'Change 1',
        ]);

        $history->undo();
        $this->assertTrue($history->canRedo());

        // Apply a new patch
        $history->applyPatch([
            'op' => 'set-theme',
            'payload' => ['palette' => 'earth'],
            'reason' => 'Change 2',
        ]);

        // Redo should no longer be available
        $this->assertFalse($history->canRedo());
    }

    public function testUndoWithNoHistoryReturnsError(): void
    {
        $history = $this->makeHistory();

        $result = $history->undo();
        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('Nothing to undo', $result['error']);
    }

    public function testRedoWithNoHistoryReturnsError(): void
    {
        $history = $this->makeHistory();

        $result = $history->redo();
        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('Nothing to redo', $result['error']);
    }

    public function testMultipleUndosWork(): void
    {
        $history = $this->makeHistory();

        $history->applyPatch([
            'op' => 'set-theme',
            'payload' => ['palette' => 'sunset'],
            'reason' => 'Change 1',
        ]);
        $history->applyPatch([
            'op' => 'set-theme',
            'payload' => ['tone' => 'playful'],
            'reason' => 'Change 2',
        ]);
        $history->applyPatch([
            'op' => 'set-theme',
            'payload' => ['palette' => 'earth'],
            'reason' => 'Change 3',
        ]);

        // Undo all three
        $history->undo();
        $this->assertEquals('sunset', $history->document()['theme']['palette']);

        $history->undo();
        $this->assertEquals('professional', $history->document()['theme']['tone']);

        $history->undo();
        $this->assertEquals('ocean', $history->document()['theme']['palette']);
        $this->assertEquals('professional', $history->document()['theme']['tone']);
    }

    public function testUndoRedoCyclePreservesFinalState(): void
    {
        $history = $this->makeHistory();

        $history->applyPatch([
            'op' => 'set-theme',
            'payload' => ['palette' => 'sunset', 'tone' => 'minimal'],
            'reason' => 'Full theme change',
        ]);

        $history->undo();
        $history->redo();

        $this->assertEquals('sunset', $history->document()['theme']['palette']);
        $this->assertEquals('minimal', $history->document()['theme']['tone']);
    }

    public function testDocumentRemainsValidAfterUndo(): void
    {
        $history = $this->makeHistory();

        $history->applyPatch([
            'op' => 'add-module',
            'payload' => [
                'module' => [
                    'type' => 'features',
                    'variant' => 'three-up',
                    'props' => [],
                ],
                'after' => 'mod-aaa11111',
            ],
            'reason' => 'Added features',
        ]);

        $this->assertCount(4, $history->document()['modules']);

        $result = $history->undo();
        $this->assertTrue($result['ok']);
        $this->assertCount(3, $result['document']['modules']);

        // Document should still be valid (hero first)
        $this->assertEquals('hero', $result['document']['modules'][0]['type']);
    }

    public function testUndoRemoveModuleRestoresModule(): void
    {
        $history = $this->makeHistory();

        // Remove the about module
        $history->applyPatch([
            'op' => 'remove-module',
            'payload' => [
                'module_id' => 'mod-bbb22222',
                'prevent_if_hero' => true,
                'prevent_if_only' => true,
            ],
            'reason' => 'Removed about',
        ]);

        $this->assertCount(2, $history->document()['modules']);

        // Undo should restore it
        $result = $history->undo();
        $this->assertTrue($result['ok']);
        $this->assertCount(3, $result['document']['modules']);
        $this->assertEquals('about', $result['document']['modules'][1]['type']);
    }

    public function testUndoMoveModuleRestoresOrder(): void
    {
        $history = $this->makeHistory();

        $originalOrder = array_column($history->document()['modules'], 'type');

        // Move contact after hero
        $history->applyPatch([
            'op' => 'move-module',
            'payload' => [
                'module_id' => 'mod-ccc33333',
                'after' => 'mod-aaa11111',
            ],
            'reason' => 'Moved contact',
        ]);

        $this->assertEquals(['hero', 'contact', 'about'], array_column($history->document()['modules'], 'type'));

        // Undo should restore original order
        $result = $history->undo();
        $this->assertTrue($result['ok']);
        $this->assertEquals($originalOrder, array_column($result['document']['modules'], 'type'));
    }

    public function testForkedDocumentWorksWithHistory(): void
    {
        $forked = $this->catalog->fork('bistro-signal');
        $this->assertNotNull($forked);

        $history = new DocumentHistory($forked);
        $this->assertFalse($history->canUndo());

        $result = $history->applyPatch([
            'op' => 'set-theme',
            'payload' => ['palette' => 'ocean'],
            'reason' => 'Changed palette on forked doc',
        ]);

        $this->assertTrue($result['ok']);
        $this->assertEquals('ocean', $history->document()['theme']['palette']);
        $this->assertTrue($history->canUndo());
    }
}
