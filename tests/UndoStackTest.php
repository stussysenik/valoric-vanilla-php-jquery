<?php

declare(strict_types=1);

namespace Valoric\Tests;

use PHPUnit\Framework\TestCase;
use Valoric\UndoStack;

final class UndoStackTest extends TestCase
{
    public function testNewStackHasNoVersion(): void
    {
        $stack = new UndoStack(1);
        $this->assertEquals(1, $stack->currentVersion());
        $this->assertFalse($stack->canUndo());
        $this->assertFalse($stack->canRedo());
    }

    public function testPushUndoMakesUndoAvailable(): void
    {
        $stack = new UndoStack(1);
        $stack->pushUndo(
            'patch-aaa',
            'Changed theme',
            ['op' => 'set-theme', 'payload' => []],
            ['op' => 'set-theme', 'payload' => ['palette' => 'ocean']]
        );

        $this->assertTrue($stack->canUndo());
        $this->assertFalse($stack->canRedo());
        $this->assertEquals(1, $stack->undoCount());
    }

    public function testPopUndoReturnsLatestEntry(): void
    {
        $stack = new UndoStack(1);
        $stack->pushUndo('patch-aaa', 'Change 1', ['op' => 'set-theme1'], ['reverse1']);
        $stack->pushUndo('patch-bbb', 'Change 2', ['op' => 'set-theme2'], ['reverse2']);

        $entry = $stack->popUndo();
        $this->assertEquals('patch-bbb', $entry['patch_id']);
        $this->assertEquals('Change 2', $entry['reason']);
        $this->assertEquals(['op' => 'set-theme2'], $entry['forward_patch']);
        $this->assertEquals(['reverse2'], $entry['reverse_patch']);
        $this->assertEquals(1, $stack->undoCount());
    }

    public function testPopUndoReturnsNullWhenEmpty(): void
    {
        $stack = new UndoStack(1);
        $this->assertNull($stack->popUndo());
    }

    public function testUndoPushesToRedo(): void
    {
        $stack = new UndoStack(1);
        $stack->pushUndo('patch-aaa', 'Change 1', ['forward'], ['reverse']);

        $entry = $stack->popUndo();
        $stack->pushRedo($entry);

        $this->assertFalse($stack->canUndo());
        $this->assertTrue($stack->canRedo());
        $this->assertEquals(1, $stack->redoCount());
    }

    public function testNewActionClearsRedoStack(): void
    {
        $stack = new UndoStack(1);
        $stack->pushUndo('patch-aaa', 'Change 1', ['forward'], ['reverse']);
        $entry = $stack->popUndo();
        $stack->pushRedo($entry);

        $this->assertTrue($stack->canRedo());

        // New action clears redo
        $stack->pushUndo('patch-bbb', 'Change 2', ['forward2'], ['reverse2']);
        $this->assertFalse($stack->canRedo());
    }

    public function testUndoStackCapsAt50Entries(): void
    {
        $stack = new UndoStack(1);

        for ($i = 0; $i < 55; $i++) {
            $stack->pushUndo(
                'patch-' . str_pad(dechex($i), 12, '0'),
                "Change {$i}",
                ['op' => 'change'],
                ['op' => 'reverse']
            );
        }

        $this->assertEquals(50, $stack->undoCount());
        $this->assertTrue($stack->canUndo());
    }

    public function testIncrementVersion(): void
    {
        $stack = new UndoStack(1);
        $stack->incrementVersion();
        $this->assertEquals(2, $stack->currentVersion());
        $stack->incrementVersion();
        $this->assertEquals(3, $stack->currentVersion());
    }

    public function testVersionStartsAtInitialValue(): void
    {
        $stack = new UndoStack(5);
        $this->assertEquals(5, $stack->currentVersion());
    }

    public function testToArrayAndFromArray(): void
    {
        $stack = new UndoStack(3);
        $stack->pushUndo('patch-aaa', 'Change 1', ['op' => 'set-theme'], ['reverse']);
        $stack->incrementVersion();

        $data = $stack->toArray();

        $restored = UndoStack::fromArray($data);
        $this->assertEquals(4, $restored->currentVersion());
        $this->assertEquals(1, $restored->undoCount());
        $this->assertTrue($restored->canUndo());
    }

    public function testRedoPopReturnsLatestRedo(): void
    {
        $stack = new UndoStack(1);
        $stack->pushUndo('patch-aaa', 'Change 1', ['forward_a'], ['reverse_a']);
        $stack->pushUndo('patch-bbb', 'Change 2', ['forward_b'], ['reverse_b']);

        $entry1 = $stack->popUndo();
        $stack->pushRedo($entry1);

        $entry2 = $stack->popUndo();
        $stack->pushRedo($entry2);

        $this->assertEquals(2, $stack->redoCount());

        $redo = $stack->popRedo();
        $this->assertEquals('patch-aaa', $redo['patch_id']);
    }

    public function testEmptyRedoPopReturnsNull(): void
    {
        $stack = new UndoStack(1);
        $this->assertNull($stack->popRedo());
    }

    public function testRedoEntriesHaveForwardAndReversePatches(): void
    {
        $stack = new UndoStack(1);
        $forward = ['op' => 'set-theme', 'payload' => ['palette' => 'sunset']];
        $reverse = ['op' => 'set-theme', 'payload' => ['palette' => 'ocean']];

        $stack->pushUndo('patch-aaa', 'Test', $forward, $reverse);
        $entry = $stack->popUndo();
        $stack->pushRedo($entry);

        $redo = $stack->popRedo();
        $this->assertEquals($forward, $redo['forward_patch']);
        $this->assertEquals($reverse, $redo['reverse_patch']);
    }
}
