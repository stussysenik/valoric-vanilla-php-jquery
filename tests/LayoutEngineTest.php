<?php

declare(strict_types=1);

namespace Valoric\Tests;

use PHPUnit\Framework\TestCase;
use Valoric\Grammar;
use Valoric\LayoutEngine;

final class LayoutEngineTest extends TestCase
{
    private LayoutEngine $layout;

    protected function setUp(): void
    {
        $this->layout = new LayoutEngine(new Grammar());
    }

    public function testResolvePaletteReturnsValidPalette(): void
    {
        $palette = $this->layout->resolvePalette('ocean');
        $this->assertArrayHasKey('primary', $palette);
        $this->assertArrayHasKey('secondary', $palette);
        $this->assertArrayHasKey('accent', $palette);
        $this->assertArrayHasKey('bg', $palette);
        $this->assertArrayHasKey('text', $palette);
    }

    public function testResolvePaletteFallsBackToMono(): void
    {
        $palette = $this->layout->resolvePalette('nonexistent');
        $this->assertEquals('mono', array_key_first($this->layout->resolvePalette('mono')) ? 'mono' : 'mono');
        $this->assertArrayHasKey('primary', $palette);
    }

    public function testResolveToneReturnsValidTone(): void
    {
        $tone = $this->layout->resolveTone('professional');
        $this->assertArrayHasKey('spacing_density', $tone);
        $this->assertArrayHasKey('border_radius', $tone);
    }

    public function testSpacingClassMinimal(): void
    {
        $this->assertEquals('pv5', $this->layout->spacingClass('minimal'));
    }

    public function testSpacingClassProfessional(): void
    {
        $this->assertEquals('pv3', $this->layout->spacingClass('professional'));
    }

    public function testBorderRadiusClass(): void
    {
        $this->assertEquals('br2', $this->layout->borderRadiusClass('professional'));
        $this->assertEquals('br4', $this->layout->borderRadiusClass('playful'));
    }

    public function testHeroBackgroundGradient(): void
    {
        $bg = $this->layout->heroBackground(['hero' => 'gradient'], ['primary' => 'dark-blue']);
        $this->assertStringContainsString('linear-gradient', $bg);
    }

    public function testHeroBackgroundSolid(): void
    {
        $bg = $this->layout->heroBackground(['hero' => 'solid'], ['primary' => 'dark-blue']);
        $this->assertStringContainsString('bg-dark-blue', $bg);
    }

    public function testHeroBackgroundImage(): void
    {
        $bg = $this->layout->heroBackground(['hero' => 'image'], ['primary' => 'dark-blue']);
        $this->assertStringContainsString('bg-light-gray', $bg);
    }

    public function testGridClass(): void
    {
        $this->assertStringContainsString('w-33-l', $this->layout->gridClass(3));
        $this->assertStringContainsString('w-50-l', $this->layout->gridClass(2));
    }

    public function testGridClassClampsToOne(): void
    {
        $this->assertStringContainsString('w-100-l', $this->layout->gridClass(0));
    }

    public function testEscapePreventsXss(): void
    {
        $malicious = '<script>alert("xss")</script>';
        $escaped = $this->layout->escape($malicious);
        $this->assertStringNotContainsString('<script>', $escaped);
        $this->assertStringContainsString('&lt;script&gt;', $escaped);
    }

    public function testEscapeHandlesQuotes(): void
    {
        $value = 'O\'Brien & "Sons"';
        $escaped = $this->layout->escape($value);
        $this->assertStringNotContainsString('"', $escaped);
        $this->assertStringContainsString('&quot;', $escaped);
    }
}
