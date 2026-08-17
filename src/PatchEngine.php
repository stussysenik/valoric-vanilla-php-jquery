<?php

declare(strict_types=1);

namespace Valoric;

class PatchEngine
{
    private DocumentValidator $validator;

    public function __construct()
    {
        $this->validator = new DocumentValidator();
    }

    /**
     * Apply a patch to a document. Returns a new document (never mutates input).
     * The result is validated — if invalid, the original is returned with an error.
     *
     * @param array $document The current document
     * @param array $patch The patch to apply
     * @return array{ok: bool, document?: array, patch_id?: string, error?: string, code?: string}
     */
    public function apply(array $document, array $patch): array
    {
        // Validate patch has required fields
        if (!isset($patch['op']) || !is_string($patch['op'])) {
            return [
                'ok' => false,
                'error' => 'Patch must have an op field',
                'code' => 'PATCH_INVALID_OP',
            ];
        }

        // Check version if provided
        if (isset($patch['expected_version'])) {
            if ($patch['expected_version'] !== $document['version']) {
                return [
                    'ok' => false,
                    'error' => "Version conflict: expected {$patch['expected_version']}, got {$document['version']}",
                    'code' => 'PATCH_VERSION_CONFLICT',
                ];
            }
        }

        $op = $patch['op'];
        $payload = $patch['payload'] ?? [];

        // Deep clone the document to avoid mutation
        $newDocument = $this->cloneDocument($document);

        switch ($op) {
            case 'set-theme':
                $result = $this->applySetTheme($newDocument, $payload);
                break;
            case 'set-module-props':
                $result = $this->applySetModuleProps($newDocument, $payload);
                break;
            case 'add-module':
                $result = $this->applyAddModule($newDocument, $payload);
                break;
            case 'remove-module':
                $result = $this->applyRemoveModule($newDocument, $payload);
                break;
            case 'move-module':
                $result = $this->applyMoveModule($newDocument, $payload);
                break;
            case 'replace-module':
                $result = $this->applyReplaceModule($newDocument, $payload);
                break;
            default:
                return [
                    'ok' => false,
                    'error' => "Unknown patch operation: {$op}",
                    'code' => 'PATCH_INVALID_OP',
                ];
        }

        if ($result !== null) {
            // $result is an error message
            return [
                'ok' => false,
                'error' => $result,
                'code' => $this->errorCodeFor($op),
            ];
        }

        // Increment version
        $newDocument['version'] = $document['version'] + 1;

        // Validate the result
        $validation = $this->validator->validate($newDocument);
        if (!$validation['ok']) {
            return [
                'ok' => false,
                'error' => 'Patch result is invalid: ' . json_encode($validation['errors']),
                'code' => 'PATCH_RESULT_INVALID',
            ];
        }

        return [
            'ok' => true,
            'document' => $newDocument,
            'patch_id' => $this->generatePatchId(),
        ];
    }

    /**
     * Compute the reverse patch for undo.
     */
    public function reversePatch(array $document, array $patch, array $appliedResult): array
    {
        $op = $patch['op'];
        $payload = $patch['payload'] ?? [];

        switch ($op) {
            case 'set-theme':
                return [
                    'op' => 'set-theme',
                    'payload' => [
                        'palette' => $document['theme']['palette'],
                        'tone' => $document['theme']['tone'],
                    ],
                    'reason' => "Revert: {$patch['reason']}",
                ];

            case 'set-module-props':
                $moduleId = $payload['module_id'] ?? '';
                $originalModule = $this->findModule($document, $moduleId);
                if ($originalModule === null) {
                    return [
                        'op' => 'set-module-props',
                        'payload' => [
                            'module_id' => $moduleId,
                            'props' => [],
                            'merge' => false,
                        ],
                        'reason' => "Revert: {$patch['reason']}",
                    ];
                }
                $props = $payload['props'] ?? [];
                $merge = $payload['merge'] ?? true;
                if ($merge) {
                    return [
                        'op' => 'set-module-props',
                        'payload' => [
                            'module_id' => $moduleId,
                            'props' => array_intersect_key($originalModule['props'], $props),
                            'merge' => true,
                        ],
                        'reason' => "Revert: {$patch['reason']}",
                    ];
                }
                return [
                    'op' => 'set-module-props',
                    'payload' => [
                        'module_id' => $moduleId,
                        'props' => $originalModule['props'],
                        'merge' => false,
                    ],
                    'reason' => "Revert: {$patch['reason']}",
                ];

            case 'add-module':
                $addedModuleId = $appliedResult['added_module_id'] ?? ($payload['module']['id'] ?? '');
                if (!$addedModuleId && isset($appliedResult['document']['modules'])) {
                    $origIds = array_column($document['modules'], 'id');
                    foreach ($appliedResult['document']['modules'] as $m) {
                        if (!in_array($m['id'], $origIds, true)) {
                            $addedModuleId = $m['id'];
                            break;
                        }
                    }
                }
                return [
                    'op' => 'remove-module',
                    'payload' => [
                        'module_id' => $addedModuleId,
                        'prevent_if_hero' => true,
                        'prevent_if_only' => false,
                    ],
                    'reason' => "Revert: {$patch['reason']}",
                ];

            case 'remove-module':
                $moduleId = $payload['module_id'] ?? '';
                $removedModule = $this->findModule($document, $moduleId);
                $prevNeighbor = null;
                foreach ($document['modules'] as $i => $m) {
                    if (($m['id'] ?? '') === $moduleId) {
                        $prevNeighbor = $i > 0 ? ($document['modules'][$i - 1]['id'] ?? null) : null;
                        break;
                    }
                }
                return [
                    'op' => 'add-module',
                    'payload' => [
                        'module' => $removedModule ?? [
                            'id' => $moduleId,
                            'type' => 'about',
                            'variant' => 'default',
                            'props' => [],
                        ],
                        'after' => $prevNeighbor,
                    ],
                    'reason' => "Revert: {$patch['reason']}",
                ];

            case 'move-module':
                $moduleId = $payload['module_id'] ?? '';
                $prevNeighbor = null;
                foreach ($document['modules'] as $i => $m) {
                    if (($m['id'] ?? '') === $moduleId) {
                        $prevNeighbor = $i > 0 ? ($document['modules'][$i - 1]['id'] ?? null) : null;
                        break;
                    }
                }
                return [
                    'op' => 'move-module',
                    'payload' => [
                        'module_id' => $moduleId,
                        'after' => $prevNeighbor,
                    ],
                    'reason' => "Revert: {$patch['reason']}",
                ];

            case 'replace-module':
                $moduleId = $payload['module_id'] ?? '';
                $originalModule = $this->findModule($document, $moduleId);
                if ($originalModule !== null) {
                    return [
                        'op' => 'replace-module',
                        'payload' => [
                            'module_id' => $moduleId,
                            'new_type' => $originalModule['type'],
                            'new_variant' => $originalModule['variant'],
                            'keep_props' => true,
                        ],
                        'reason' => "Revert: {$patch['reason']}",
                    ];
                }
                return [
                    'op' => 'replace-module',
                    'payload' => [
                        'module_id' => $moduleId,
                        'new_type' => 'about',
                        'new_variant' => 'default',
                        'keep_props' => false,
                    ],
                    'reason' => "Revert: {$patch['reason']}",
                ];

            default:
                return [
                    'op' => 'set-theme',
                    'payload' => [],
                    'reason' => "Revert: {$patch['reason']}",
                ];
        }
    }

    // ── Private Operations ─────────────────────────────────────────────────

    private function applySetTheme(array &$document, array $payload): ?string
    {
        if (isset($payload['palette'])) {
            $document['theme']['palette'] = $payload['palette'];
        }
        if (isset($payload['tone'])) {
            $document['theme']['tone'] = $payload['tone'];
        }
        return null;
    }

    private function applySetModuleProps(array &$document, array $payload): ?string
    {
        $moduleId = $payload['module_id'] ?? '';
        $props = $payload['props'] ?? [];
        $merge = $payload['merge'] ?? true;

        $found = false;
        foreach ($document['modules'] as $i => $module) {
            if ($module['id'] === $moduleId) {
                $found = true;
                if ($merge) {
                    foreach ($props as $key => $value) {
                        $document['modules'][$i]['props'][$key] = $value;
                    }
                } else {
                    $document['modules'][$i]['props'] = $props;
                }
                break;
            }
        }

        if (!$found) {
            return "Module not found: {$moduleId}";
        }
        return null;
    }

    private function applyAddModule(array &$document, array $payload): ?string
    {
        $module = $payload['module'] ?? null;
        $after = $payload['after'] ?? null;

        if ($module === null) {
            return 'module is required for add-module';
        }

        // Check for duplicate hero/footer
        $newType = $module['type'] ?? 'about';
        if ($newType === 'hero' || $newType === 'footer') {
            foreach ($document['modules'] as $existing) {
                if (($existing['type'] ?? '') === $newType) {
                    return "Cannot add duplicate {$newType} module";
                }
            }
        }

        // Generate a fresh id for the new module
        $module['id'] = 'mod-' . bin2hex(random_bytes(4));
        $module['variant'] = $module['variant'] ?? 'default';
        $module['props'] = $module['props'] ?? [];

        if ($after === null) {
            // Insert at start — only valid for hero (but hero is checked above)
            array_unshift($document['modules'], $module);
        } else {
            // Insert after the specified module
            $insertIndex = null;
            foreach ($document['modules'] as $i => $existing) {
                if (($existing['id'] ?? '') === $after) {
                    $insertIndex = $i + 1;
                    break;
                }
            }
            if ($insertIndex === null) {
                return "Target module not found: {$after}";
            }
            array_splice($document['modules'], $insertIndex, 0, [$module]);
        }

        // Store the added module id for reverse patch
        $payload['_added_module_id'] = $module['id'];

        return null;
    }

    private function applyRemoveModule(array &$document, array $payload): ?string
    {
        $moduleId = $payload['module_id'] ?? '';
        $preventIfHero = $payload['prevent_if_hero'] ?? true;
        $preventIfOnly = $payload['prevent_if_only'] ?? true;

        if ($preventIfOnly && count($document['modules']) <= 1) {
            return 'Cannot remove the only module';
        }

        $found = false;
        foreach ($document['modules'] as $i => $module) {
            if (($module['id'] ?? '') === $moduleId) {
                $found = true;
                if ($preventIfHero && ($module['type'] ?? '') === 'hero') {
                    return 'Cannot remove the hero module';
                }
                // Store the removed module for reverse patch
                $payload['_removed_module'] = $module;
                $payload['_previous_neighbor'] = $i > 0 ? $document['modules'][$i - 1]['id'] : null;
                array_splice($document['modules'], $i, 1);
                break;
            }
        }

        if (!$found) {
            return "Module not found: {$moduleId}";
        }
        return null;
    }

    private function applyMoveModule(array &$document, array $payload): ?string
    {
        $moduleId = $payload['module_id'] ?? '';
        $after = $payload['after'] ?? null;

        // Find the module to move
        $moduleIndex = null;
        $module = null;
        foreach ($document['modules'] as $i => $m) {
            if (($m['id'] ?? '') === $moduleId) {
                $moduleIndex = $i;
                $module = $m;
                break;
            }
        }

        if ($module === null) {
            return "Module not found: {$moduleId}";
        }

        // Cannot move to position 0 unless it's a hero
        if ($after === null && ($module['type'] ?? '') !== 'hero') {
            return 'Only hero module can be at position 0';
        }

        // Remove from current position
        array_splice($document['modules'], $moduleIndex, 1);

        // Find insertion point
        if ($after === null) {
            array_unshift($document['modules'], $module);
            $payload['_original_previous'] = null;
        } else {
            $insertIndex = null;
            foreach ($document['modules'] as $i => $m) {
                if (($m['id'] ?? '') === $after) {
                    $insertIndex = $i + 1;
                    break;
                }
            }
            if ($insertIndex === null) {
                // Re-insert at original position if target not found
                array_splice($document['modules'], $moduleIndex, 0, [$module]);
                return "Target module not found: {$after}";
            }
            $payload['_original_previous'] = $moduleIndex > 0
                ? $document['modules'][min($moduleIndex - 1, count($document['modules']) - 1)]['id'] ?? null
                : null;
            array_splice($document['modules'], $insertIndex, 0, [$module]);
        }

        return null;
    }

    private function applyReplaceModule(array &$document, array $payload): ?string
    {
        $moduleId = $payload['module_id'] ?? '';
        $newType = $payload['new_type'] ?? '';
        $newVariant = $payload['new_variant'] ?? '';
        $keepProps = $payload['keep_props'] ?? false;

        // Check for duplicate hero/footer
        if ($newType === 'hero' || $newType === 'footer') {
            foreach ($document['modules'] as $existing) {
                if (($existing['type'] ?? '') === $newType && ($existing['id'] ?? '') !== $moduleId) {
                    return "Cannot replace with duplicate {$newType} module";
                }
            }
        }

        $found = false;
        foreach ($document['modules'] as $i => $module) {
            if (($module['id'] ?? '') === $moduleId) {
                $found = true;
                $oldProps = $document['modules'][$i]['props'];
                $document['modules'][$i]['type'] = $newType;
                $document['modules'][$i]['variant'] = $newVariant;
                if (!$keepProps) {
                    $document['modules'][$i]['props'] = [];
                }
                // If keep props, we keep the existing props array
                break;
            }
        }

        if (!$found) {
            return "Module not found: {$moduleId}";
        }
        return null;
    }

    // ── Helpers ────────────────────────────────────────────────────────────

    private function cloneDocument(array $document): array
    {
        // Deep clone to prevent mutation of the original
        return json_decode(json_encode($document), true);
    }

    private function findModule(array $document, string $moduleId): ?array
    {
        foreach ($document['modules'] as $module) {
            if (($module['id'] ?? '') === $moduleId) {
                return $module;
            }
        }
        return null;
    }

    private function generatePatchId(): string
    {
        return 'patch-' . bin2hex(random_bytes(6));
    }

    private function errorCodeFor(string $op): string
    {
        return match ($op) {
            'set-theme' => 'PATCH_THEME_INVALID',
            'set-module-props' => 'PATCH_PROPS_INVALID',
            'add-module' => 'PATCH_ADD_DUPLICATE_TYPE',
            'remove-module' => 'PATCH_REMOVE_FORBIDDEN',
            'move-module' => 'PATCH_MOVE_INVALID',
            'replace-module' => 'PATCH_REPLACE_INCOMPATIBLE',
            default => 'PATCH_INVALID_OP',
        };
    }
}
