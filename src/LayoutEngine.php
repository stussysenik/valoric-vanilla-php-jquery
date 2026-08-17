<?php

declare(strict_types=1);

namespace Valoric;

class LayoutEngine
{
    private Grammar $grammar;

    private const SPACING_MAP = [1 => 'pv1', 2 => 'pv2', 3 => 'pv3', 4 => 'pv4', 5 => 'pv5'];

    private const HERO_GRADIENTS = [
        'dark-blue' => 'linear-gradient(135deg,#00449e,#96ccff)',
        'dark-green' => 'linear-gradient(135deg,#137752,#e8fdf5)',
        'red' => 'linear-gradient(135deg,#ff4136,#ff6300)',
        'black' => 'linear-gradient(135deg,#000,#777)',
        'brown' => 'linear-gradient(135deg,#7b3f00,#ffe064)',
    ];

    public function __construct(Grammar $grammar)
    {
        $this->grammar = $grammar;
    }

    public function resolvePalette(string $name): array
    {
        $palette = $this->grammar->palette($name);
        return $palette ?? $this->grammar->palette('mono');
    }

    public function resolveTone(string $name): array
    {
        $tone = $this->grammar->tone($name);
        return $tone ?? $this->grammar->tone('professional');
    }

    public function spacingClass(string $toneName): string
    {
        $tone = $this->resolveTone($toneName);
        $density = (int) ($tone['spacing_density'] ?? 3);
        return self::SPACING_MAP[$density] ?? 'pv3';
    }

    public function borderRadiusClass(string $toneName): string
    {
        $tone = $this->resolveTone($toneName);
        $radius = (int) ($tone['border_radius'] ?? 2);
        return 'br' . $radius;
    }

    public function heroBackground(array $params, array $palette): string
    {
        $style = $params['hero'] ?? 'gradient';
        $primary = $palette['primary'];

        if ($style === 'gradient') {
            $gradient = self::HERO_GRADIENTS[$primary] ?? self::HERO_GRADIENTS['black'];
            return ' style="background:' . $gradient . '"';
        }

        if ($style === 'image') {
            return ' class="bg-light-gray"';
        }

        return ' class="bg-' . $primary . '"';
    }

    public function gridClass(int $columns): string
    {
        $cols = max(1, min(12, $columns));
        return 'w-100 w-' . (int) floor(100 / $cols) . '-l';
    }

    public function sectionSpacing(string $toneName): string
    {
        return $this->spacingClass($toneName);
    }

    public function headingFont(string $toneName): string
    {
        $tone = $this->resolveTone($toneName);
        $font = $tone['heading_font'] ?? 'system-sans-serif';
        return match ($font) {
            'avenir' => 'avenir',
            'roboto' => 'roboto',
            default => '',
        };
    }

    public function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}
