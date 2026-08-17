<?php

declare(strict_types=1);

namespace Valoric;

class UndoStack
{
    private const MAX_SIZE = 50;

    /**
     * Each entry stores both forward and reverse patches.
     * @var array<int, array{
     *     patch_id: string,
     *     applied_at: string,
     *     reason: string,
     *     forward_patch: array,
     *     reverse_patch: array
     * }>
     */
    private array $undoEntries = [];

    /**
     * @var array<int, array{
     *     patch_id: string,
     *     applied_at: string,
     *     reason: string,
     *     forward_patch: array,
     *     reverse_patch: array
     * }>
     */
    private array $redoEntries = [];

    private int $currentVersion;

    public function __construct(int $initialVersion = 1)
    {
        $this->currentVersion = $initialVersion;
    }

    /**
     * Push an undo entry after a patch is applied.
     * Clears the redo stack (new action invalidates redo history).
     */
    public function pushUndo(string $patchId, string $reason, array $forwardPatch, array $reversePatch = []): void
    {
        $this->undoEntries[] = [
            'patch_id' => $patchId,
            'applied_at' => date('c'),
            'reason' => $reason,
            'forward_patch' => $forwardPatch,
            'reverse_patch' => $reversePatch,
        ];

        // Cap at MAX_SIZE — discard oldest
        if (count($this->undoEntries) > self::MAX_SIZE) {
            array_shift($this->undoEntries);
        }

        // Clear redo stack on new action
        $this->redoEntries = [];
    }

    /**
     * Pop the latest undo entry. Returns null if stack is empty.
     */
    public function popUndo(): ?array
    {
        if (empty($this->undoEntries)) {
            return null;
        }
        return array_pop($this->undoEntries);
    }

    /**
     * Move an entry to the redo stack (after undo).
     */
    public function pushRedo(string|array $entryOrPatchId, string $reason = '', array $reversePatch = []): void
    {
        if (is_array($entryOrPatchId) && isset($entryOrPatchId['patch_id'])) {
            $this->redoEntries[] = $entryOrPatchId;
        } else {
            $this->redoEntries[] = [
                'patch_id' => (string) $entryOrPatchId,
                'applied_at' => date('c'),
                'reason' => $reason,
                'forward_patch' => [],
                'reverse_patch' => $reversePatch,
            ];
        }
    }

    /**
     * Pop the latest redo entry. Returns null if stack is empty.
     */
    public function popRedo(): ?array
    {
        if (empty($this->redoEntries)) {
            return null;
        }
        return array_pop($this->redoEntries);
    }

    /**
     * Check if undo is available.
     */
    public function canUndo(): bool
    {
        return !empty($this->undoEntries);
    }

    /**
     * Check if redo is available.
     */
    public function canRedo(): bool
    {
        return !empty($this->redoEntries);
    }

    /**
     * Get the current document version.
     */
    public function currentVersion(): int
    {
        return $this->currentVersion;
    }

    /**
     * Increment the version counter (called after any patch application or undo/redo).
     */
    public function incrementVersion(): void
    {
        $this->currentVersion++;
    }

    /**
     * Get the number of undo entries.
     */
    public function undoCount(): int
    {
        return count($this->undoEntries);
    }

    /**
     * Get the number of redo entries.
     */
    public function redoCount(): int
    {
        return count($this->redoEntries);
    }

    /**
     * Get the full state for persistence.
     */
    public function toArray(): array
    {
        return [
            'undo_entries' => $this->undoEntries,
            'redo_entries' => $this->redoEntries,
            'current_version' => $this->currentVersion,
        ];
    }

    /**
     * Restore from persisted state.
     */
    public static function fromArray(array $data): self
    {
        $stack = new self($data['current_version'] ?? 1);
        $stack->undoEntries = $data['undo_entries'] ?? [];
        $stack->redoEntries = $data['redo_entries'] ?? [];
        return $stack;
    }
}
