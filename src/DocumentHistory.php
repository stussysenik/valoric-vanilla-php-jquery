<?php

declare(strict_types=1);

namespace Valoric;

class DocumentHistory
{
    private PatchEngine $engine;
    private UndoStack $stack;

    /**
     * @var array The current document state
     */
    private array $document;

    public function __construct(array $document, ?UndoStack $stack = null)
    {
        $this->engine = new PatchEngine();
        $this->document = $document;
        $this->stack = $stack ?? new UndoStack($document['version'] ?? 1);
    }

    /**
     * Apply a patch to the current document.
     * Updates the document, pushes to undo stack, clears redo.
     *
     * @return array{ok: bool, document?: array, patch_id?: string, error?: string}
     */
    public function applyPatch(array $patch): array
    {
        $result = $this->engine->apply($this->document, $patch);

        if (!$result['ok']) {
            return $result;
        }

        // Compute reverse patch with applied result
        $reversePatch = $this->engine->reversePatch($this->document, $patch, $result);

        // Push to undo stack with both forward and reverse
        $this->stack->pushUndo(
            $result['patch_id'],
            $patch['reason'] ?? 'No reason',
            $patch,
            $reversePatch
        );

        // Update current document
        $this->document = $result['document'];
        $this->stack->incrementVersion();

        return [
            'ok' => true,
            'document' => $this->document,
            'patch_id' => $result['patch_id'],
        ];
    }

    /**
     * Undo the latest patch.
     *
     * @return array{ok: bool, document?: array, error?: string}
     */
    public function undo(): array
    {
        if (!$this->stack->canUndo()) {
            return [
                'ok' => false,
                'error' => 'Nothing to undo',
            ];
        }

        $entry = $this->stack->popUndo();

        // Apply the reverse patch
        $reversePatch = array_merge($entry['reverse_patch'], [
            'reason' => "Undo: {$entry['reason']}",
        ]);

        $result = $this->engine->apply($this->document, $reversePatch);

        if (!$result['ok']) {
            // Push back to undo stack if reverse failed
            $this->stack->pushUndo(
                $entry['patch_id'],
                $entry['reason'],
                $entry['forward_patch'],
                $entry['reverse_patch']
            );
            return [
                'ok' => false,
                'error' => "Undo failed: {$result['error']}",
                'code' => 'PATCH_REVERT_FAILED',
            ];
        }

        // Move entry to redo stack
        $this->stack->pushRedo($entry);

        $this->document = $result['document'];
        $this->stack->incrementVersion();

        return [
            'ok' => true,
            'document' => $this->document,
        ];
    }

    /**
     * Redo the latest undone patch.
     *
     * @return array{ok: bool, document?: array, error?: string}
     */
    public function redo(): array
    {
        if (!$this->stack->canRedo()) {
            return [
                'ok' => false,
                'error' => 'Nothing to redo',
            ];
        }

        $entry = $this->stack->popRedo();

        // Re-apply the forward patch
        $forwardPatch = array_merge($entry['forward_patch'], [
            'reason' => "Redo: {$entry['reason']}",
        ]);

        $result = $this->engine->apply($this->document, $forwardPatch);

        if (!$result['ok']) {
            // Push back to redo stack if failed
            $this->stack->pushRedo($entry);
            return [
                'ok' => false,
                'error' => "Redo failed: {$result['error']}",
            ];
        }

        // Move entry back to undo stack
        $this->stack->pushUndo(
            $entry['patch_id'],
            $entry['reason'],
            $entry['forward_patch'],
            $entry['reverse_patch']
        );

        $this->document = $result['document'];
        $this->stack->incrementVersion();

        return [
            'ok' => true,
            'document' => $this->document,
        ];
    }

    /**
     * Get the current document.
     */
    public function document(): array
    {
        return $this->document;
    }

    /**
     * Get the undo stack.
     */
    public function stack(): UndoStack
    {
        return $this->stack;
    }

    /**
     * Check if undo is available.
     */
    public function canUndo(): bool
    {
        return $this->stack->canUndo();
    }

    /**
     * Check if redo is available.
     */
    public function canRedo(): bool
    {
        return $this->stack->canRedo();
    }

    /**
     * Get the current version.
     */
    public function version(): int
    {
        return $this->stack->currentVersion();
    }
}
