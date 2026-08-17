<?php

declare(strict_types=1);

namespace Valoric\Tests;

use PHPUnit\Framework\TestCase;
use Valoric\Grammar;

final class GrammarTest extends TestCase
{
    private Grammar $grammar;

    protected function setUp(): void
    {
        $this->grammar = new Grammar();
    }

    public function testParamsReturnsLexicon(): void
    {
        $params = $this->grammar->params();
        $this->assertIsArray($params);
        $this->assertArrayHasKey('business', $params);
        $this->assertArrayHasKey('palette', $params);
        $this->assertArrayHasKey('sections', $params);
    }

    public function testArchetypesReturnsAllFive(): void
    {
        $archetypes = $this->grammar->archetypes();
        $this->assertCount(5, $archetypes);
        $this->assertArrayHasKey('restaurant', $archetypes);
        $this->assertArrayHasKey('shop', $archetypes);
        $this->assertArrayHasKey('portfolio', $archetypes);
        $this->assertArrayHasKey('service', $archetypes);
        $this->assertArrayHasKey('landing', $archetypes);
    }

    public function testPalettesReturnsAllFive(): void
    {
        $palettes = $this->grammar->palettes();
        $this->assertCount(5, $palettes);
        $this->assertArrayHasKey('ocean', $palettes);
        $this->assertArrayHasKey('forest', $palettes);
        $this->assertArrayHasKey('sunset', $palettes);
        $this->assertArrayHasKey('mono', $palettes);
        $this->assertArrayHasKey('earth', $palettes);
    }

    public function testTonesReturnsAllFour(): void
    {
        $tones = $this->grammar->tones();
        $this->assertCount(4, $tones);
        $this->assertArrayHasKey('professional', $tones);
        $this->assertArrayHasKey('friendly', $tones);
        $this->assertArrayHasKey('playful', $tones);
        $this->assertArrayHasKey('minimal', $tones);
    }

    public function testValidateValidParamsReturnsNoErrors(): void
    {
        $params = [
            'business' => 'Test Co',
            'tagline' => 'Quality products',
            'palette' => 'ocean',
            'hero' => 'gradient',
            'sections' => ['about', 'contact'],
            'cta' => 'Get Started',
            'tone' => 'professional',
            'email' => 'test@example.com',
        ];
        $errors = $this->grammar->validate($params);
        $this->assertEmpty($errors);
    }

    public function testValidateRejectsInvalidEnum(): void
    {
        $params = ['palette' => 'neon'];
        $errors = $this->grammar->validate($params);
        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('palette', $errors[0]);
    }

    public function testValidateRejectsInvalidSection(): void
    {
        $params = ['sections' => ['about', 'invalid_section']];
        $errors = $this->grammar->validate($params);
        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('sections', $errors[0]);
    }

    public function testValidateRejectsLongString(): void
    {
        $params = ['business' => str_repeat('x', 61)];
        $errors = $this->grammar->validate($params);
        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('too long', $errors[0]);
    }

    public function testValidateRejectsInvalidEmail(): void
    {
        $params = ['email' => 'not-an-email'];
        $errors = $this->grammar->validate($params);
        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('email', $errors[0]);
    }

    public function testValidateAcceptsValidEmail(): void
    {
        $params = ['email' => 'user@example.com'];
        $errors = $this->grammar->validate($params);
        $this->assertEmpty($errors);
    }

    public function testApplyDefaultsRestaurant(): void
    {
        $params = $this->grammar->applyDefaults([], 'restaurant');
        $this->assertEquals(['about', 'menu', 'gallery', 'hours', 'contact'], $params['sections']);
        $this->assertEquals('image', $params['hero']);
        $this->assertEquals('friendly', $params['tone']);
        $this->assertEquals('Reserve a Table', $params['cta']);
    }

    public function testApplyDefaultsService(): void
    {
        $params = $this->grammar->applyDefaults([], 'service');
        $this->assertEquals(['about', 'features', 'pricing', 'faq', 'contact'], $params['sections']);
        $this->assertEquals('gradient', $params['hero']);
        $this->assertEquals('professional', $params['tone']);
        $this->assertEquals('Get Started', $params['cta']);
    }

    public function testApplyDefaultsUnknownArchetypeReturnsUnchanged(): void
    {
        $params = ['business' => 'Test'];
        $result = $this->grammar->applyDefaults($params, 'nonexistent');
        $this->assertEquals($params, $result);
    }

    public function testPaletteReturnsCorrectColors(): void
    {
        $ocean = $this->grammar->palette('ocean');
        $this->assertEquals('dark-blue', $ocean['primary']);
        $this->assertEquals('light-blue', $ocean['secondary']);
    }

    public function testPaletteReturnsNullForInvalid(): void
    {
        $this->assertNull($this->grammar->palette('nonexistent'));
    }

    public function testToneReturnsCorrectSpacing(): void
    {
        $minimal = $this->grammar->tone('minimal');
        $this->assertEquals('5', $minimal['spacing_density']);
    }
}
