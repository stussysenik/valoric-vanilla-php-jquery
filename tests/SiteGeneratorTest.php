<?php

declare(strict_types=1);

namespace Valoric\Tests;

use PHPUnit\Framework\TestCase;
use Valoric\Grammar;
use Valoric\LayoutEngine;
use Valoric\SiteGenerator;

final class SiteGeneratorTest extends TestCase
{
    private SiteGenerator $generator;

    protected function setUp(): void
    {
        $grammar = new Grammar();
        $this->generator = new SiteGenerator($grammar, new LayoutEngine($grammar));
    }

    private function defaultParams(): array
    {
        return [
            'business' => 'Test Business',
            'tagline' => 'Quality service',
            'palette' => 'ocean',
            'hero' => 'gradient',
            'sections' => ['about', 'contact'],
            'cta' => 'Get Started',
            'tone' => 'professional',
            'description' => 'A great business.',
            'email' => 'test@example.com',
            'phone' => '555-1234',
            'location' => 'NYC',
        ];
    }

    public function testRenderProducesValidHtml(): void
    {
        $html = $this->generator->render($this->defaultParams());
        $this->assertStringContainsString('<!DOCTYPE html>', $html);
        $this->assertStringContainsString('</html>', $html);
        $this->assertStringContainsString('</body>', $html);
    }

    public function testRenderContainsBusinessName(): void
    {
        $html = $this->generator->render($this->defaultParams());
        $this->assertStringContainsString('Test Business', $html);
    }

    public function testRenderContainsAllSections(): void
    {
        $params = $this->defaultParams();
        $params['sections'] = ['about', 'features', 'gallery', 'pricing', 'faq', 'testimonials', 'contact'];
        $html = $this->generator->render($params);
        $this->assertStringContainsString('About Us', $html);
        $this->assertStringContainsString('Why Choose Us', $html);
        $this->assertStringContainsString('Gallery', $html);
        $this->assertStringContainsString('Pricing', $html);
        $this->assertStringContainsString('FAQ', $html);
        $this->assertStringContainsString('What People Say', $html);
        $this->assertStringContainsString('Get In Touch', $html);
    }

    public function testRenderDeterministic(): void
    {
        $params = $this->defaultParams();
        $html1 = $this->generator->render($params);
        $html2 = $this->generator->render($params);
        $this->assertSame($html1, $html2);
    }

    public function testRenderAllPalettes(): void
    {
        foreach (['ocean', 'forest', 'sunset', 'mono', 'earth'] as $palette) {
            $params = $this->defaultParams();
            $params['palette'] = $palette;
            $html = $this->generator->render($params);
            $this->assertStringContainsString('<!DOCTYPE html>', $html);
        }
    }

    public function testRenderAllSections(): void
    {
        foreach (['about', 'features', 'gallery', 'menu', 'pricing', 'faq', 'testimonials', 'contact', 'team', 'hours'] as $section) {
            $params = $this->defaultParams();
            $params['sections'] = [$section];
            $html = $this->generator->render($params);
            $this->assertNotEmpty($html);
            $this->assertStringContainsString('</html>', $html);
        }
    }

    public function testRenderEscapesXss(): void
    {
        $params = $this->defaultParams();
        $params['business'] = '<script>alert(1)</script>';
        $html = $this->generator->render($params);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    public function testRenderSectionOrder(): void
    {
        $params = $this->defaultParams();
        $params['sections'] = ['about', 'features', 'pricing'];
        $html = $this->generator->render($params);
        $aboutPos = strpos($html, 'About Us');
        $featuresPos = strpos($html, 'Why Choose Us');
        $pricingPos = strpos($html, 'Pricing');
        $this->assertLessThan($featuresPos, $aboutPos);
        $this->assertLessThan($pricingPos, $featuresPos);
    }

    public function testRenderSkipsUnknownSections(): void
    {
        $params = $this->defaultParams();
        $params['sections'] = ['about', 'nonexistent', 'contact'];
        $html = $this->generator->render($params);
        $this->assertStringContainsString('About Us', $html);
        $this->assertStringContainsString('Get In Touch', $html);
    }

    public function testRenderMinimalTone(): void
    {
        $params = $this->defaultParams();
        $params['tone'] = 'minimal';
        $html = $this->generator->render($params);
        $this->assertStringContainsString('pv5', $html);
    }

    public function testRenderContainsFooter(): void
    {
        $html = $this->generator->render($this->defaultParams());
        $this->assertStringContainsString('<footer', $html);
        $this->assertStringContainsString('All rights reserved', $html);
    }
}
