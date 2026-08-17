<?php

declare(strict_types=1);

namespace Valoric\Tests;

use PHPUnit\Framework\TestCase;
use Valoric\DocumentValidator;
use Valoric\RecipeCatalog;

final class DocumentValidatorTest extends TestCase
{
    private DocumentValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new DocumentValidator();
    }

    private function validDocument(): array
    {
        return [
            'recipe_id' => 'test-recipe',
            'version' => 1,
            'theme' => [
                'palette' => 'ocean',
                'tone' => 'professional',
            ],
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
    }

    public function testValidDocumentPasses(): void
    {
        $result = $this->validator->validate($this->validDocument());
        $this->assertTrue($result['ok']);
        $this->assertEmpty($result['errors']);
    }

    public function testNullRecipeIdIsValid(): void
    {
        $doc = $this->validDocument();
        $doc['recipe_id'] = null;
        $result = $this->validator->validate($doc);
        $this->assertTrue($result['ok']);
    }

    public function testMissingRecipeIdIsValid(): void
    {
        $doc = $this->validDocument();
        unset($doc['recipe_id']);
        $result = $this->validator->validate($doc);
        $this->assertTrue($result['ok']);
    }

    public function testEmptyModulesIsRejected(): void
    {
        $doc = $this->validDocument();
        $doc['modules'] = [];
        $result = $this->validator->validate($doc);
        $this->assertFalse($result['ok']);
        $this->assertNotEmpty($result['errors']);
        $this->assertEquals('DOCUMENT_NO_MODULES', $result['errors'][0]['code']);
    }

    public function testMissingModulesIsRejected(): void
    {
        $doc = $this->validDocument();
        unset($doc['modules']);
        $result = $this->validator->validate($doc);
        $this->assertFalse($result['ok']);
        $codes = array_column($result['errors'], 'code');
        $this->assertContains('DOCUMENT_NO_MODULES', $codes);
    }

    public function testTooManyModulesIsRejected(): void
    {
        $doc = $this->validDocument();
        $doc['modules'] = [];
        for ($i = 0; $i < 21; $i++) {
            $type = $i === 0 ? 'hero' : 'about';
            $doc['modules'][] = [
                'id' => 'mod-' . str_pad(dechex($i), 8, '0', STR_PAD_LEFT),
                'type' => $type,
                'variant' => 'default',
                'props' => [],
            ];
        }
        $result = $this->validator->validate($doc);
        $this->assertFalse($result['ok']);
        $codes = array_column($result['errors'], 'code');
        $this->assertContains('DOCUMENT_TOO_MANY_MODULES', $codes);
    }

    public function testNonHeroFirstModuleIsRejected(): void
    {
        $doc = $this->validDocument();
        $doc['modules'][0]['type'] = 'about';
        $result = $this->validator->validate($doc);
        $this->assertFalse($result['ok']);
        $codes = array_column($result['errors'], 'code');
        $this->assertContains('DOCUMENT_NO_HERO', $codes);
    }

    public function testDuplicateHeroIsRejected(): void
    {
        $doc = $this->validDocument();
        $doc['modules'][] = [
            'id' => 'mod-ddd44444',
            'type' => 'hero',
            'variant' => 'centered',
            'props' => [],
        ];
        $result = $this->validator->validate($doc);
        $this->assertFalse($result['ok']);
        $codes = array_column($result['errors'], 'code');
        $this->assertContains('DOCUMENT_DUPLICATE_HERO', $codes);
    }

    public function testDuplicateFooterIsRejected(): void
    {
        $doc = $this->validDocument();
        // Remove the hero temporarily and rebuild with two footers
        $doc['modules'] = [
            ['id' => 'mod-hhh88888', 'type' => 'hero', 'variant' => 'split', 'props' => []],
            ['id' => 'mod-fff55555', 'type' => 'footer', 'variant' => 'default', 'props' => []],
            ['id' => 'mod-ggg66666', 'type' => 'footer', 'variant' => 'minimal', 'props' => []],
        ];
        $result = $this->validator->validate($doc);
        $this->assertFalse($result['ok']);
        $codes = array_column($result['errors'], 'code');
        $this->assertContains('DOCUMENT_DUPLICATE_FOOTER', $codes);
    }

    public function testDuplicateModuleIdIsRejected(): void
    {
        $doc = $this->validDocument();
        $doc['modules'][2]['id'] = 'mod-aaa11111';
        $result = $this->validator->validate($doc);
        $this->assertFalse($result['ok']);
        $codes = array_column($result['errors'], 'code');
        $this->assertContains('DOCUMENT_DUPLICATE_MODULE_ID', $codes);
    }

    public function testInvalidModuleIdFormatIsRejected(): void
    {
        $doc = $this->validDocument();
        $doc['modules'][1]['id'] = 'invalid-id';
        $result = $this->validator->validate($doc);
        $this->assertFalse($result['ok']);
        $codes = array_column($result['errors'], 'code');
        $this->assertContains('MODULE_INVALID_ID', $codes);
    }

    public function testUnknownModuleTypeIsRejected(): void
    {
        $doc = $this->validDocument();
        $doc['modules'][1]['type'] = 'unknown-module';
        $result = $this->validator->validate($doc);
        $this->assertFalse($result['ok']);
        $codes = array_column($result['errors'], 'code');
        $this->assertContains('MODULE_INVALID_TYPE', $codes);
    }

    public function testInvalidModuleVariantIsRejected(): void
    {
        $doc = $this->validDocument();
        $doc['modules'][1]['variant'] = 'Invalid_Variant';
        $result = $this->validator->validate($doc);
        $this->assertFalse($result['ok']);
        $codes = array_column($result['errors'], 'code');
        $this->assertContains('MODULE_INVALID_VARIANT', $codes);
    }

    public function testEmptyModuleVariantIsRejected(): void
    {
        $doc = $this->validDocument();
        $doc['modules'][1]['variant'] = '';
        $result = $this->validator->validate($doc);
        $this->assertFalse($result['ok']);
        $codes = array_column($result['errors'], 'code');
        $this->assertContains('MODULE_INVALID_VARIANT', $codes);
    }

    public function testTooManyPropsIsRejected(): void
    {
        $doc = $this->validDocument();
        $doc['modules'][0]['props'] = [];
        for ($i = 0; $i < 21; $i++) {
            $doc['modules'][0]['props']["prop{$i}"] = "value{$i}";
        }
        $result = $this->validator->validate($doc);
        $this->assertFalse($result['ok']);
        $codes = array_column($result['errors'], 'code');
        $this->assertContains('MODULE_PROPS_TOO_MANY', $codes);
    }

    public function testPropKeyWithInvalidFormatIsRejected(): void
    {
        $doc = $this->validDocument();
        $doc['modules'][0]['props'] = ['Invalid-Key' => 'value'];
        $result = $this->validator->validate($doc);
        $this->assertFalse($result['ok']);
        $codes = array_column($result['errors'], 'code');
        $this->assertContains('MODULE_PROP_KEY_INVALID', $codes);
    }

    public function testPropValueTooLongIsRejected(): void
    {
        $doc = $this->validDocument();
        $doc['modules'][0]['props'] = ['headline' => str_repeat('x', 501)];
        $result = $this->validator->validate($doc);
        $this->assertFalse($result['ok']);
        $codes = array_column($result['errors'], 'code');
        $this->assertContains('MODULE_PROP_VALUE_TOO_LONG', $codes);
    }

    public function testPropValueInvalidTypeIsRejected(): void
    {
        $doc = $this->validDocument();
        $doc['modules'][0]['props'] = ['data' => ['nested' => 'array']];
        $result = $this->validator->validate($doc);
        $this->assertFalse($result['ok']);
        $codes = array_column($result['errors'], 'code');
        $this->assertContains('MODULE_PROP_VALUE_INVALID_TYPE', $codes);
    }

    public function testInvalidPaletteIsRejected(): void
    {
        $doc = $this->validDocument();
        $doc['theme']['palette'] = 'neon';
        $result = $this->validator->validate($doc);
        $this->assertFalse($result['ok']);
        $codes = array_column($result['errors'], 'code');
        $this->assertContains('THEME_INVALID_PALETTE', $codes);
    }

    public function testInvalidToneIsRejected(): void
    {
        $doc = $this->validDocument();
        $doc['theme']['tone'] = 'aggressive';
        $result = $this->validator->validate($doc);
        $this->assertFalse($result['ok']);
        $codes = array_column($result['errors'], 'code');
        $this->assertContains('THEME_INVALID_TONE', $codes);
    }

    public function testMissingThemeIsRejected(): void
    {
        $doc = $this->validDocument();
        unset($doc['theme']);
        $result = $this->validator->validate($doc);
        $this->assertFalse($result['ok']);
        $codes = array_column($result['errors'], 'code');
        $this->assertContains('THEME_MISSING', $codes);
    }

    public function testInvalidVersionIsRejected(): void
    {
        $doc = $this->validDocument();
        $doc['version'] = 0;
        $result = $this->validator->validate($doc);
        $this->assertFalse($result['ok']);
        $codes = array_column($result['errors'], 'code');
        $this->assertContains('VERSION_INVALID', $codes);
    }

    public function testInvalidRecipeIdIsRejected(): void
    {
        $doc = $this->validDocument();
        $doc['recipe_id'] = 'INVALID';
        $result = $this->validator->validate($doc);
        $this->assertFalse($result['ok']);
        $codes = array_column($result['errors'], 'code');
        $this->assertContains('RECIPE_ID_INVALID', $codes);
    }

    public function testAllErrorsReturnedNotJustFirst(): void
    {
        $doc = $this->validDocument();
        $doc['modules'][1]['type'] = 'unknown';
        $doc['modules'][1]['variant'] = '';
        $doc['modules'][2]['id'] = 'invalid';
        $doc['theme']['palette'] = 'bad';

        $result = $this->validator->validate($doc);
        $this->assertFalse($result['ok']);
        $this->assertGreaterThan(1, count($result['errors']));
    }

    public function testErrorHasFieldCodeAndMessage(): void
    {
        $doc = $this->validDocument();
        $doc['theme']['palette'] = 'bad';

        $result = $this->validator->validate($doc);
        $this->assertFalse($result['ok']);

        foreach ($result['errors'] as $error) {
            $this->assertArrayHasKey('field', $error);
            $this->assertArrayHasKey('code', $error);
            $this->assertArrayHasKey('message', $error);
            $this->assertNotEmpty($error['field']);
            $this->assertNotEmpty($error['code']);
            $this->assertNotEmpty($error['message']);
        }
    }

    public function testForkedRecipeDocumentsPassValidation(): void
    {
        $catalog = new RecipeCatalog();
        $recipes = $catalog->list();

        foreach ($recipes as $summary) {
            $forked = $catalog->fork($summary['id']);
            $this->assertNotNull($forked, "Fork of {$summary['id']} should not be null");

            $result = $this->validator->validate($forked);
            $this->assertTrue(
                $result['ok'],
                "Forked document for {$summary['id']} should pass validation: " . json_encode($result['errors'])
            );
        }
    }

    public function testSingleHeroModuleIsValid(): void
    {
        $doc = [
            'recipe_id' => null,
            'version' => 1,
            'theme' => ['palette' => 'mono', 'tone' => 'minimal'],
            'modules' => [
                [
                    'id' => 'mod-onlyhero',
                    'type' => 'hero',
                    'variant' => 'centered',
                    'props' => [],
                ],
            ],
        ];
        $result = $this->validator->validate($doc);
        $this->assertTrue($result['ok'], 'Document with single hero module should be valid: ' . json_encode($result['errors']));
    }

    public function testExactly20ModulesIsValid(): void
    {
        $doc = [
            'recipe_id' => null,
            'version' => 1,
            'theme' => ['palette' => 'ocean', 'tone' => 'professional'],
            'modules' => [],
        ];

        for ($i = 0; $i < 20; $i++) {
            $type = $i === 0 ? 'hero' : 'about';
            $doc['modules'][] = [
                'id' => 'mod-' . substr(md5("exact20-{$i}"), 0, 8),
                'type' => $type,
                'variant' => 'default',
                'props' => [],
            ];
        }

        $result = $this->validator->validate($doc);
        $this->assertTrue($result['ok'], 'Document with exactly 20 modules should be valid: ' . json_encode($result['errors']));
    }

    public function testHeroWithImageStyleIsValid(): void
    {
        $doc = $this->validDocument();
        $doc['modules'][0]['props']['style'] = 'image';
        $result = $this->validator->validate($doc);
        $this->assertTrue($result['ok']);
    }

    public function testValidDocumentWithAllSectionTypes(): void
    {
        $doc = [
            'recipe_id' => 'full-test',
            'version' => 1,
            'theme' => ['palette' => 'ocean', 'tone' => 'professional'],
            'modules' => [
                ['id' => 'mod-aaa10000', 'type' => 'hero', 'variant' => 'split', 'props' => []],
                ['id' => 'mod-bbb20000', 'type' => 'about', 'variant' => 'default', 'props' => []],
                ['id' => 'mod-ccc30000', 'type' => 'features', 'variant' => 'three-up', 'props' => []],
                ['id' => 'mod-ddd40000', 'type' => 'gallery', 'variant' => 'default', 'props' => []],
                ['id' => 'mod-eee50000', 'type' => 'pricing', 'variant' => 'default', 'props' => []],
                ['id' => 'mod-fff60000', 'type' => 'faq', 'variant' => 'default', 'props' => []],
                ['id' => 'mod-ggg70000', 'type' => 'testimonials', 'variant' => 'default', 'props' => []],
                ['id' => 'mod-hhh80000', 'type' => 'contact', 'variant' => 'default', 'props' => []],
            ],
        ];

        $result = $this->validator->validate($doc);
        $this->assertTrue($result['ok'], 'Valid document with all section types should pass: ' . json_encode($result['errors']));
    }
}
