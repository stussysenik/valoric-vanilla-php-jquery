<?php

declare(strict_types=1);

namespace Valoric\Tests;

use PHPUnit\Framework\TestCase;
use Valoric\RecipeCatalog;
use Valoric\DocumentValidator;

final class RecipeCatalogTest extends TestCase
{
    private RecipeCatalog $catalog;

    protected function setUp(): void
    {
        $this->catalog = new RecipeCatalog();
    }

    public function testListReturnsAtLeastThreeRecipes(): void
    {
        $recipes = $this->catalog->list();
        $this->assertGreaterThanOrEqual(3, count($recipes));
    }

    public function testListReturnsAllFiveRecipes(): void
    {
        $recipes = $this->catalog->list();
        $this->assertCount(5, $recipes);
    }

    public function testListReturnsRecipeIds(): void
    {
        $recipes = $this->catalog->list();
        $ids = array_column($recipes, 'id');
        $this->assertContains('bistro-signal', $ids);
        $this->assertContains('shop-front', $ids);
        $this->assertContains('studio-reel', $ids);
        $this->assertContains('service-launch', $ids);
        $this->assertContains('product-pulse', $ids);
    }

    public function testListReturnsMetadataWithoutDocuments(): void
    {
        $recipes = $this->catalog->list();
        foreach ($recipes as $recipe) {
            $this->assertArrayHasKey('id', $recipe);
            $this->assertArrayHasKey('name', $recipe);
            $this->assertArrayHasKey('tags', $recipe);
            $this->assertArrayHasKey('description', $recipe);
            $this->assertArrayHasKey('preview_url', $recipe);
            $this->assertArrayHasKey('palette', $recipe);
            $this->assertArrayNotHasKey('document', $recipe);
        }
    }

    public function testListRecipeHasValidIdFormat(): void
    {
        $recipes = $this->catalog->list();
        foreach ($recipes as $recipe) {
            $this->assertMatchesRegularExpression('/^[a-z][a-z0-9-]{2,39}$/', $recipe['id']);
        }
    }

    public function testListRecipeHasNonEmptyName(): void
    {
        $recipes = $this->catalog->list();
        foreach ($recipes as $recipe) {
            $this->assertNotEmpty($recipe['name']);
            $this->assertLessThanOrEqual(60, strlen($recipe['name']));
        }
    }

    public function testListRecipeHasTags(): void
    {
        $recipes = $this->catalog->list();
        foreach ($recipes as $recipe) {
            $this->assertIsArray($recipe['tags']);
            $this->assertGreaterThan(0, count($recipe['tags']));
            $this->assertLessThanOrEqual(5, count($recipe['tags']));
        }
    }

    public function testListRecipeHasValidPalette(): void
    {
        $recipes = $this->catalog->list();
        $validPalettes = ['ocean', 'forest', 'sunset', 'mono', 'earth'];
        foreach ($recipes as $recipe) {
            $this->assertContains($recipe['palette'], $validPalettes);
        }
    }

    public function testGetReturnsFullRecipeWithDocument(): void
    {
        $recipe = $this->catalog->get('bistro-signal');
        $this->assertNotNull($recipe);
        $this->assertEquals('bistro-signal', $recipe['id']);
        $this->assertEquals('Bistro Signal', $recipe['name']);
        $this->assertArrayHasKey('document', $recipe);
    }

    public function testGetDocumentHasCorrectStructure(): void
    {
        $recipe = $this->catalog->get('bistro-signal');
        $document = $recipe['document'];

        $this->assertArrayHasKey('recipe_id', $document);
        $this->assertArrayHasKey('version', $document);
        $this->assertArrayHasKey('theme', $document);
        $this->assertArrayHasKey('modules', $document);

        $this->assertEquals('bistro-signal', $document['recipe_id']);
        $this->assertEquals(1, $document['version']);
        $this->assertIsArray($document['modules']);
        $this->assertGreaterThan(0, count($document['modules']));
    }

    public function testGetDocumentThemeHasPaletteAndTone(): void
    {
        $recipe = $this->catalog->get('bistro-signal');
        $theme = $recipe['document']['theme'];

        $this->assertArrayHasKey('palette', $theme);
        $this->assertArrayHasKey('tone', $theme);
        $this->assertEquals('earth', $theme['palette']);
        $this->assertEquals('friendly', $theme['tone']);
    }

    public function testGetDocumentFirstModuleIsHero(): void
    {
        $recipe = $this->catalog->get('bistro-signal');
        $modules = $recipe['document']['modules'];

        $this->assertEquals('hero', $modules[0]['type']);
    }

    public function testGetDocumentModulesHaveValidIds(): void
    {
        $recipe = $this->catalog->get('bistro-signal');
        foreach ($recipe['document']['modules'] as $module) {
            $this->assertMatchesRegularExpression('/^mod-[a-z0-9]{8}$/', $module['id']);
        }
    }

    public function testGetDocumentModulesHaveUniqueIds(): void
    {
        $recipe = $this->catalog->get('bistro-signal');
        $ids = array_column($recipe['document']['modules'], 'id');
        $this->assertEquals(count($ids), count(array_unique($ids)));
    }

    public function testGetDocumentModulesHaveTypeAndVariant(): void
    {
        $recipe = $this->catalog->get('bistro-signal');
        foreach ($recipe['document']['modules'] as $module) {
            $this->assertArrayHasKey('type', $module);
            $this->assertArrayHasKey('variant', $module);
            $this->assertArrayHasKey('props', $module);
            $this->assertIsString($module['type']);
            $this->assertIsString($module['variant']);
            $this->assertIsArray($module['props']);
        }
    }

    public function testGetReturnsNullForNonExistentRecipe(): void
    {
        $this->assertNull($this->catalog->get('nonexistent'));
    }

    public function testForkReturnsDocumentWithFreshModuleIds(): void
    {
        $recipe = $this->catalog->get('bistro-signal');
        $originalIds = array_column($recipe['document']['modules'], 'id');

        $forked = $this->catalog->fork('bistro-signal');
        $this->assertNotNull($forked);
        $forkedIds = array_column($forked['modules'], 'id');

        // Forked ids should be different from original
        $this->assertNotEquals($originalIds, $forkedIds);

        // All forked ids should be valid
        foreach ($forkedIds as $id) {
            $this->assertMatchesRegularExpression('/^mod-[a-z0-9]{8}$/', $id);
        }

        // All forked ids should be unique
        $this->assertEquals(count($forkedIds), count(array_unique($forkedIds)));
    }

    public function testForkPreservesStructure(): void
    {
        $recipe = $this->catalog->get('bistro-signal');
        $forked = $this->catalog->fork('bistro-signal');

        // Same number of modules
        $this->assertEquals(
            count($recipe['document']['modules']),
            count($forked['modules'])
        );

        // Same types in same order
        $this->assertEquals(
            array_column($recipe['document']['modules'], 'type'),
            array_column($forked['modules'], 'type')
        );

        // Same variants
        $this->assertEquals(
            array_column($recipe['document']['modules'], 'variant'),
            array_column($forked['modules'], 'variant')
        );

        // Same theme
        $this->assertEquals($recipe['document']['theme'], $forked['theme']);

        // Same recipe_id
        $this->assertEquals($recipe['document']['recipe_id'], $forked['recipe_id']);

        // Same version
        $this->assertEquals(1, $forked['version']);
    }

    public function testForkDoesNotMutateOriginal(): void
    {
        $recipeBefore = $this->catalog->get('bistro-signal');
        $originalIds = array_column($recipeBefore['document']['modules'], 'id');

        // Fork multiple times
        $this->catalog->fork('bistro-signal');
        $this->catalog->fork('bistro-signal');
        $this->catalog->fork('bistro-signal');

        $recipeAfter = $this->catalog->get('bistro-signal');
        $afterIds = array_column($recipeAfter['document']['modules'], 'id');

        // Original recipe ids should be unchanged
        $this->assertEquals($originalIds, $afterIds);
    }

    public function testForkReturnsNullForNonExistentRecipe(): void
    {
        $this->assertNull($this->catalog->fork('nonexistent'));
    }

    public function testForkedDocumentPassesValidation(): void
    {
        $validator = new DocumentValidator();
        $forked = $this->catalog->fork('bistro-signal');
        $result = $validator->validate($forked);
        $this->assertTrue($result['ok'], 'Forked document should pass validation: ' . json_encode($result['errors']));
    }

    public function testAllRecipeDocumentsPassValidation(): void
    {
        $validator = new DocumentValidator();
        $recipes = $this->catalog->list();

        foreach ($recipes as $summary) {
            $recipe = $this->catalog->get($summary['id']);
            $result = $validator->validate($recipe['document']);
            $this->assertTrue($result['ok'], "Recipe {$summary['id']} document should pass validation: " . json_encode($result['errors']));
        }
    }

    public function testCountReturnsRecipeCount(): void
    {
        $this->assertGreaterThanOrEqual(3, $this->catalog->count());
    }
}
