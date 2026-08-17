<?php

declare(strict_types=1);

namespace Valoric;

class DocumentValidator
{
    private array $validPaletteIds;
    private array $validToneIds;
    private array $validModuleTypes;
    private array $validHeroStyles;

    public function __construct()
    {
        $raw = file_get_contents(__DIR__ . '/../grammar.json');
        $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);

        $this->validPaletteIds = $data['lexicon']['palette']['domain'] ?? [];
        $this->validToneIds = $data['lexicon']['tone']['domain'] ?? [];
        $this->validHeroStyles = $data['lexicon']['hero']['domain'] ?? [];
        $this->validModuleTypes = $data['lexicon']['sections']['domain'] ?? [];

        // The sections domain covers most module types; hero is separate
        if (!in_array('hero', $this->validModuleTypes, true)) {
            $this->validModuleTypes[] = 'hero';
        }
    }

    /**
     * Validate a document against the full document validation rules.
     * Returns all errors found (not just the first one).
     *
     * @param array $document The document to validate
     * @return array{ok: bool, errors: array<int, array{field: string, code: string, message: string}>}
     */
    public function validate(array $document): array
    {
        $errors = [];

        // Check recipe_id
        if (isset($document['recipe_id']) && $document['recipe_id'] !== null) {
            if (!is_string($document['recipe_id']) || !preg_match('/^[a-z][a-z0-9-]{2,39}$/', $document['recipe_id'])) {
                $errors[] = [
                    'field' => 'recipe_id',
                    'code' => 'RECIPE_ID_INVALID',
                    'message' => 'recipe_id must be a valid recipe identifier (3-40 chars, kebab-case)',
                ];
            }
        }

        // Check version
        if (!isset($document['version']) || !is_int($document['version']) || $document['version'] < 1) {
            $errors[] = [
                'field' => 'version',
                'code' => 'VERSION_INVALID',
                'message' => 'version must be a positive integer (>= 1)',
            ];
        }

        // Check theme
        if (!isset($document['theme']) || !is_array($document['theme'])) {
            $errors[] = [
                'field' => 'theme',
                'code' => 'THEME_MISSING',
                'message' => 'theme is required',
            ];
        } else {
            $palette = $document['theme']['palette'] ?? null;
            if ($palette === null || !in_array($palette, $this->validPaletteIds, true)) {
                $validList = implode(', ', $this->validPaletteIds);
                $errors[] = [
                    'field' => 'theme.palette',
                    'code' => 'THEME_INVALID_PALETTE',
                    'message' => "palette '{$palette}' not in [{$validList}]",
                ];
            }

            // Check tone
            $tone = $document['theme']['tone'] ?? null;
            if ($tone === null || !in_array($tone, $this->validToneIds, true)) {
                $validList = implode(', ', $this->validToneIds);
                $errors[] = [
                    'field' => 'theme.tone',
                    'code' => 'THEME_INVALID_TONE',
                    'message' => "tone '{$tone}' not in [{$validList}]",
                ];
            }
        }

        // Check modules
        if (!isset($document['modules']) || !is_array($document['modules'])) {
            $errors[] = [
                'field' => 'modules',
                'code' => 'DOCUMENT_NO_MODULES',
                'message' => 'modules array is required',
            ];
        } else {
            $moduleCount = count($document['modules']);

            if ($moduleCount === 0) {
                $errors[] = [
                    'field' => 'modules',
                    'code' => 'DOCUMENT_NO_MODULES',
                    'message' => 'document must contain at least one module',
                ];
            }

            if ($moduleCount > 20) {
                $errors[] = [
                    'field' => 'modules',
                    'code' => 'DOCUMENT_TOO_MANY_MODULES',
                    'message' => 'document must contain at most 20 modules',
                ];
            }

            // Check first module is hero
            $firstType = $document['modules'][0]['type'] ?? null;
            if ($moduleCount > 0 && $firstType !== 'hero') {
                $errors[] = [
                    'field' => 'modules',
                    'code' => 'DOCUMENT_NO_HERO',
                    'message' => 'first module must be of type hero',
                ];
            }

            // Count heroes and footers
            $heroCount = 0;
            $footerCount = 0;
            $moduleIds = [];

            foreach ($document['modules'] as $i => $module) {
                if (!is_array($module)) {
                    $errors[] = [
                        'field' => "modules[{$i}]",
                        'code' => 'MODULE_INVALID',
                        'message' => "module at index {$i} must be an array",
                    ];
                    continue;
                }

                $type = $module['type'] ?? null;
                if ($type === 'hero') {
                    $heroCount++;
                }
                if ($type === 'footer') {
                    $footerCount++;
                }

                // Check module id
                $moduleId = $module['id'] ?? null;
                $idValid = is_string($moduleId) && preg_match('/^mod-[a-z0-9]{8}$/', $moduleId);
                if (!$idValid) {
                    $errors[] = [
                        'field' => "modules[{$i}].id",
                        'code' => 'MODULE_INVALID_ID',
                        'message' => "module id must match format mod-xxxxxxxx (8 lowercase alphanumeric chars)",
                    ];
                } else {
                    if (in_array($moduleId, $moduleIds, true)) {
                        $errors[] = [
                            'field' => "modules[{$i}].id",
                            'code' => 'DOCUMENT_DUPLICATE_MODULE_ID',
                            'message' => "duplicate module id: {$moduleId}",
                        ];
                    }
                    $moduleIds[] = $moduleId;
                }

                // Check module type
                if (!isset($module['type']) || !in_array($module['type'], $this->validModuleTypes, true)) {
                    $validList = implode(', ', $this->validModuleTypes);
                    $errors[] = [
                        'field' => "modules[{$i}].type",
                        'code' => 'MODULE_INVALID_TYPE',
                        'message' => "module type '{$module['type']}' not in [{$validList}]",
                    ];
                }

                // Check module variant
                $variant = $module['variant'] ?? null;
                $variantValid = is_string($variant)
                    && preg_match('/^[a-z][a-z0-9-]*$/', $variant)
                    && strlen($variant) <= 40;
                if (!$variantValid) {
                    $errors[] = [
                        'field' => "modules[{$i}].variant",
                        'code' => 'MODULE_INVALID_VARIANT',
                        'message' => "module variant must be kebab-case, max 40 chars",
                    ];
                }

                // Check module props
                if (!isset($module['props']) || !is_array($module['props'])) {
                    $errors[] = [
                        'field' => "modules[{$i}].props",
                        'code' => 'MODULE_PROPS_MISSING',
                        'message' => "module props must be an array",
                    ];
                } else {
                    $propCount = count($module['props']);
                    if ($propCount > 20) {
                        $errors[] = [
                            'field' => "modules[{$i}].props",
                            'code' => 'MODULE_PROPS_TOO_MANY',
                            'message' => "module props must have at most 20 keys",
                        ];
                    }

                    foreach ($module['props'] as $key => $value) {
                        if (!is_string($key) || !preg_match('/^[a-z][a-zA-Z0-9]*$/', $key)) {
                            $errors[] = [
                                'field' => "modules[{$i}].props.{$key}",
                                'code' => 'MODULE_PROP_KEY_INVALID',
                                'message' => "prop key '{$key}' must be camelCase",
                            ];
                        }

                        if (is_string($value) && strlen($value) > 500) {
                            $errors[] = [
                                'field' => "modules[{$i}].props.{$key}",
                                'code' => 'MODULE_PROP_VALUE_TOO_LONG',
                                'message' => "prop value exceeds 500 char limit",
                            ];
                        }

                        if (!is_string($value) && !is_int($value) && !is_float($value) && !is_bool($value)) {
                            $errors[] = [
                                'field' => "modules[{$i}].props.{$key}",
                                'code' => 'MODULE_PROP_VALUE_INVALID_TYPE',
                                'message' => "prop value must be string, number, or boolean",
                            ];
                        }
                    }
                }
            }

            if ($heroCount > 1) {
                $errors[] = [
                    'field' => 'modules',
                    'code' => 'DOCUMENT_DUPLICATE_HERO',
                    'message' => 'document must contain at most one hero module',
                ];
            }

            if ($footerCount > 1) {
                $errors[] = [
                    'field' => 'modules',
                    'code' => 'DOCUMENT_DUPLICATE_FOOTER',
                    'message' => 'document must contain at most one footer module',
                ];
            }
        }

        if (empty($errors)) {
            return ['ok' => true, 'errors' => []];
        }

        return ['ok' => false, 'errors' => $errors];
    }
}
