<?php

declare(strict_types=1);

namespace Valoric;

class RecipeCatalog
{
    private array $recipes;
    private array $archetypes;
    private array $palettes;
    private array $tones;
    private array $documentCache = [];

    public function __construct()
    {
        $raw = file_get_contents(__DIR__ . '/../grammar.json');
        $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);

        $this->recipes = $data['recipes'] ?? [];
        $this->archetypes = $data['archetypes'] ?? [];
        $this->palettes = $data['palettes'] ?? [];
        $this->tones = $data['tones'] ?? [];
    }

    /**
     * List all recipes with metadata only (no documents).
     * Returns array of recipe summaries safe for unauthenticated access.
     *
     * @return array<int, array{
     *     id: string,
     *     name: string,
     *     tags: string[],
     *     description: string,
     *     preview_url: string|null,
     *     palette: string
     * }>
     */
    public function list(): array
    {
        return array_map(fn(array $r) => [
            'id' => $r['id'],
            'name' => $r['name'],
            'tags' => $r['tags'],
            'description' => $r['description'],
            'preview_url' => $r['preview_url'] ?? null,
            'palette' => $r['palette'],
        ], $this->recipes);
    }

    /**
     * Get a single recipe by id, including its full document template.
     * Returns null if the recipe id does not exist.
     *
     * @return array{
     *     id: string,
     *     name: string,
     *     tags: string[],
     *     description: string,
     *     preview_url: string|null,
     *     palette: string,
     *     document: array
     * }|null
     */
    public function get(string $id): ?array
    {
        $recipe = $this->findRecipe($id);
        if ($recipe === null) {
            return null;
        }

        if (!isset($this->documentCache[$id])) {
            $this->documentCache[$id] = $this->buildDocument($recipe);
        }

        return [
            'id' => $recipe['id'],
            'name' => $recipe['name'],
            'tags' => $recipe['tags'],
            'description' => $recipe['description'],
            'preview_url' => $recipe['preview_url'] ?? null,
            'palette' => $recipe['palette'],
            'document' => $this->documentCache[$id],
        ];
    }

    /**
     * Fork a recipe: create a fresh Document from the recipe template.
     * Module ids are regenerated (document-scoped, not global).
     *
     * @return array{
     *     recipe_id: string,
     *     version: int,
     *     theme: array{palette: string, tone: string},
     *     modules: array<int, array>
     * }|null
     */
    public function fork(string $id): ?array
    {
        $recipe = $this->findRecipe($id);
        if ($recipe === null) {
            return null;
        }

        $document = $this->buildDocument($recipe);

        // Regenerate fresh module ids for the fork
        $document['modules'] = array_map(fn(array $module) => [
            ...$module,
            'id' => $this->generateModuleId(),
        ], $document['modules']);

        return $document;
    }

    /**
     * Return the total number of recipes in the catalog.
     */
    public function count(): int
    {
        return count($this->recipes);
    }

    /**
     * Build a Document array from a recipe definition.
     * The document includes a hero module followed by section modules
     *
     * @return array{
     *     recipe_id: string,
     *     version: int,
     *     theme: array{palette: string, tone: string},
     *     modules: array<int, array>
     * }
     */
    private function buildDocument(array $recipe): array
    {
        $archetype = $this->archetypes[$recipe['archetype']] ?? null;
        if ($archetype === null) {
            $archetype = [
                'default_sections' => ['about', 'contact'],
                'hero' => 'gradient',
                'tone' => 'professional',
                'suggested_cta' => 'Learn More',
            ];
        }

        $heroStyle = $archetype['hero'] ?? 'gradient';
        $tone = $archetype['tone'] ?? 'professional';
        $cta = $archetype['suggested_cta'] ?? 'Learn More';
        $sections = $archetype['default_sections'] ?? ['about', 'contact'];
        $palette = $recipe['palette'] ?? 'mono';

        $modules = [];

        // First module is always hero
        $modules[] = [
            'id' => $this->generateModuleId(),
            'type' => 'hero',
            'variant' => $this->heroVariantFromStyle($heroStyle),
            'props' => [
                'style' => $heroStyle,
                'cta' => $cta,
                'headline' => '',
                'subhead' => '',
            ],
        ];

        // Remaining modules from the archetype's section list
        foreach ($sections as $sectionName) {
            $modules[] = [
                'id' => $this->generateModuleId(),
                'type' => $sectionName,
                'variant' => 'default',
                'props' => [],
            ];
        }

        return [
            'recipe_id' => $recipe['id'],
            'version' => 1,
            'theme' => [
                'palette' => $palette,
                'tone' => $tone,
            ],
            'modules' => $modules,
        ];
    }

    private function findRecipe(string $id): ?array
    {
        foreach ($this->recipes as $recipe) {
            if ($recipe['id'] === $id) {
                return $recipe;
            }
        }
        return null;
    }

    /**
     * Map a hero style (gradient/solid/image) to a module variant.
     */
    private function heroVariantFromStyle(string $style): string
    {
        return match ($style) {
            'image' => 'split',
            'solid' => 'centered',
            'gradient' => 'split',
            default => 'split',
        };
    }

    /**
     * Generate a unique module id.
     * Format: mod- followed by 8 lowercase hex characters.
     */
    private function generateModuleId(): string
    {
        return 'mod-' . bin2hex(random_bytes(4));
    }
}
