<?php

declare(strict_types=1);

namespace Valoric;

/**
 * DocumentRenderer — consumes a recipe document (modules array) and produces
 * deterministic, escaped HTML. The same document always renders the same output.
 *
 * This is the single rendering seam for recipe documents. The catalog, manual
 * edits, AI patches, and saved projects all produce documents that feed into here.
 */
class DocumentRenderer
{
    private LayoutEngine $layout;

    /** Module type → rendering method map */
    private const MODULE_RENDERERS = [
        'hero' => 'renderHero',
        'about' => 'renderAbout',
        'features' => 'renderFeatures',
        'gallery' => 'renderGallery',
        'menu' => 'renderMenu',
        'pricing' => 'renderPricing',
        'faq' => 'renderFaq',
        'testimonials' => 'renderTestimonials',
        'testimonial' => 'renderTestimonials',
        'contact' => 'renderContact',
        'team' => 'renderTeam',
        'hours' => 'renderHours',
        'footer' => 'renderFooter',
        'proof-strip' => 'renderProofStrip',
        'feature-grid' => 'renderFeatureGrid',
        'logo-cloud' => 'renderLogoCloud',
        'steps' => 'renderSteps',
        'cta' => 'renderCta',
    ];

    public function __construct(LayoutEngine $layout)
    {
        $this->layout = $layout;
    }

    /**
     * Render a full document to deterministic HTML.
     *
     * @param array $document Validated document array with theme + modules
     * @return string Complete HTML document
     */
    public function render(array $document): string
    {
        $theme = $document['theme'] ?? ['palette' => 'mono', 'tone' => 'professional'];
        $palette = $this->layout->resolvePalette($theme['palette']);
        $tone = $theme['tone'] ?? 'professional';
        $modules = $document['modules'] ?? [];

        $html = $this->documentHead($document, $palette);

        foreach ($modules as $module) {
            $html .= $this->renderModule($module, $palette, $tone);
        }

        $html .= $this->documentFoot($document);

        return $html;
    }

    /**
     * Render a single module to HTML. Returns empty string for unknown types.
     */
    public function renderModule(array $module, array $palette, string $tone): string
    {
        $type = $module['type'] ?? '';
        $variant = $module['variant'] ?? 'default';
        $props = $module['props'] ?? [];

        $method = self::MODULE_RENDERERS[$type] ?? null;
        if ($method === null) {
            return '';
        }

        return $this->$method($props, $palette, $tone, $variant);
    }

    /**
     * Get the list of supported module types.
     *
     * @return array<int, string>
     */
    public function supportedModuleTypes(): array
    {
        return array_keys(self::MODULE_RENDERERS);
    }

    // ── Document shell ─────────────────────────────────────────────────────

    private function documentHead(array $document, array $palette): string
    {
        $paletteName = $document['theme']['palette'] ?? 'mono';
        $bg = $this->tachyonsBg($palette['bg']);
        $text = $this->tachyonsText($palette['text']);

        return '<!DOCTYPE html>'
            . '<html lang="en">'
            . '<head>'
            . '<meta charset="UTF-8">'
            . '<meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<title>Valoric Site</title>'
            . '<link rel="stylesheet" href="https://unpkg.com/tachyons@4.12.0/css/tachyons.min.css">'
            . '</head>'
            . '<body class="' . $bg . ' ' . $text . ' sans-serif">';
    }

    private function documentFoot(array $document): string
    {
        return '</body></html>';
    }

    // ── Module renderers ────────────────────────────────────────────────────

    private function renderHero(array $props, array $palette, string $tone, string $variant): string
    {
        $headline = $this->layout->escape($props['headline'] ?? '');
        $subhead = $this->layout->escape($props['subhead'] ?? '');
        $cta = $this->layout->escape($props['cta'] ?? 'Learn More');
        $ctaUrl = $props['ctaUrl'] ?? '#contact';
        $style = $props['style'] ?? 'gradient';
        $spacing = $this->layout->spacingClass($tone);
        $radius = $this->layout->borderRadiusClass($tone);

        $bgClass = $this->heroBackgroundClass($style, $palette);
        $bgStyle = ($style === 'gradient') ? $this->heroGradientStyle($palette) : '';

        $html = '<section';
        if ($bgClass !== '') {
            $html .= ' class="' . $bgClass . ' ' . $spacing . ' ph3"';
        } else {
            $html .= ' class="' . $spacing . ' ph3"';
        }
        if ($bgStyle !== '') {
            $html .= $bgStyle;
        }
        $html .= '>';
        $html .= '<div class="center mw8">';

        if ($variant === 'centered') {
            $html .= '<div class="tc">';
            if ($headline !== '') {
                $html .= '<h1 class="f1 f-headline-l fw6 mb3 white">' . $headline . '</h1>';
            }
            if ($subhead !== '') {
                $html .= '<p class="f3 f2-l white-80 mb4 mw6 center">' . $subhead . '</p>';
            }
            $html .= '<a href="' . $this->layout->escape($ctaUrl) . '" class="f4 link dim ' . $radius . ' ba bw2 ph4 pv2 mb0 white bg-' . $palette['primary'] . '">' . $cta . '</a>';
            $html .= '</div>';
        } else {
            // split (default)
            if ($headline !== '') {
                $html .= '<h1 class="f2 f1-l fw6 mb3 white">' . $headline . '</h1>';
            }
            if ($subhead !== '') {
                $html .= '<p class="f4 f3-l white-80 mb4 mw6">' . $subhead . '</p>';
            }
            $html .= '<a href="' . $this->layout->escape($ctaUrl) . '" class="f4 link dim ' . $radius . ' ba bw2 ph4 pv2 mb0 white bg-' . $palette['primary'] . '">' . $cta . '</a>';
        }

        $html .= '</div></section>';
        return $html;
    }

    private function renderAbout(array $props, array $palette, string $tone, string $variant): string
    {
        $heading = $this->layout->escape($props['heading'] ?? 'About Us');
        $body = $this->layout->escape($props['body'] ?? '');
        $spacing = $this->layout->spacingClass($tone);

        $html = '<section class="' . $spacing . ' ph3"><div class="center mw7">';
        $html .= '<h2 class="f2 fw6 tc mb4">' . $heading . '</h2>';
        if ($body !== '') {
            $html .= '<p class="f4 lh-copy measure center">' . $body . '</p>';
        }
        $html .= '</div></section>';
        return $html;
    }

    private function renderFeatures(array $props, array $palette, string $tone, string $variant): string
    {
        $heading = $this->layout->escape($props['heading'] ?? 'Why Choose Us');
        $items = $props['items'] ?? [
            ['title' => 'Quality', 'desc' => 'We deliver excellence in everything we do.'],
            ['title' => 'Service', 'desc' => 'Our team is dedicated to your satisfaction.'],
            ['title' => 'Value', 'desc' => 'Premium quality at fair prices.'],
        ];
        $spacing = $this->layout->spacingClass($tone);
        $radius = $this->layout->borderRadiusClass($tone);

        $html = '<section class="' . $spacing . ' ph3 bg-white"><div class="center mw8">';
        $html .= '<h2 class="f2 fw6 tc mb5">' . $heading . '</h2>';
        $html .= '<div class="flex flex-wrap justify-center">';
        foreach ($items as $item) {
            $html .= '<div class="w-100 w-33-l ph3 mb4">';
            $html .= '<h3 class="f4 fw6 mb2">' . $this->layout->escape($item['title'] ?? '') . '</h3>';
            $html .= '<p class="f5 lh-copy">' . $this->layout->escape($item['desc'] ?? '') . '</p>';
            $html .= '</div>';
        }
        $html .= '</div></div></section>';
        return $html;
    }

    private function renderFeatureGrid(array $props, array $palette, string $tone, string $variant): string
    {
        // feature-grid is an alias for features with a grid variant
        return $this->renderFeatures($props, $palette, $tone, $variant);
    }

    private function renderGallery(array $props, array $palette, string $tone, string $variant): string
    {
        $heading = $this->layout->escape($props['heading'] ?? 'Gallery');
        $count = (int) ($props['count'] ?? 3);
        $count = max(1, min(6, $count));
        $accent = $palette['accent'];
        $spacing = $this->layout->spacingClass($tone);

        $html = '<section class="' . $spacing . ' ph3"><div class="center mw8">';
        $html .= '<h2 class="f2 fw6 tc mb5">' . $heading . '</h2>';
        $html .= '<div class="flex flex-wrap">';
        for ($i = 0; $i < $count; $i++) {
            $html .= '<div class="w-100 w-33-l pa2">';
            $html .= '<div class="aspect-ratio aspect-ratio--1x1 bg-' . $accent . '"></div>';
            $html .= '</div>';
        }
        $html .= '</div></div></section>';
        return $html;
    }

    private function renderMenu(array $props, array $palette, string $tone, string $variant): string
    {
        $heading = $this->layout->escape($props['heading'] ?? 'Menu');
        $items = $props['items'] ?? [
            ['name' => 'Signature Dish', 'price' => '$24', 'desc' => 'Most popular, prepared fresh daily.'],
            ['name' => 'Classic Favorite', 'price' => '$18', 'desc' => 'Timeless recipe, premium ingredients.'],
            ['name' => 'Daily Special', 'price' => '$22', 'desc' => 'Ask your server for today\'s creation.'],
        ];
        $spacing = $this->layout->spacingClass($tone);

        $html = '<section class="' . $spacing . ' ph3 bg-white"><div class="center mw7">';
        $html .= '<h2 class="f2 fw6 tc mb5">' . $heading . '</h2>';
        $html .= '<div class="flex flex-wrap">';
        foreach ($items as $item) {
            $html .= '<div class="w-100 ph2 mb4">';
            $html .= '<div class="flex justify-between items-baseline">';
            $html .= '<h3 class="f4 fw6">' . $this->layout->escape($item['name'] ?? '') . '</h3>';
            $html .= '<span class="f4 fw6">' . $this->layout->escape($item['price'] ?? '') . '</span>';
            $html .= '</div>';
            $html .= '<p class="f5 lh-copy mt1">' . $this->layout->escape($item['desc'] ?? '') . '</p>';
            $html .= '</div>';
        }
        $html .= '</div></div></section>';
        return $html;
    }

    private function renderPricing(array $props, array $palette, string $tone, string $variant): string
    {
        $heading = $this->layout->escape($props['heading'] ?? 'Pricing');
        $tiers = $props['tiers'] ?? [
            ['name' => 'Starter', 'price' => '$29', 'features' => ['Basic support', 'Core features', '1 project']],
            ['name' => 'Pro', 'price' => '$79', 'features' => ['Priority support', 'All features', '5 projects']],
            ['name' => 'Enterprise', 'price' => '$199', 'features' => ['24/7 support', 'Custom', 'Unlimited']],
        ];
        $primary = $palette['primary'];
        $radius = $this->layout->borderRadiusClass($tone);
        $spacing = $this->layout->spacingClass($tone);

        $html = '<section class="' . $spacing . ' ph3"><div class="center mw8">';
        $html .= '<h2 class="f2 fw6 tc mb5">' . $heading . '</h2>';
        $html .= '<div class="flex flex-wrap justify-center">';
        foreach ($tiers as $tier) {
            $html .= '<div class="w-100 w-33-l ph2 mb4">';
            $html .= '<div class="ba ' . $radius . ' pa4 h-100">';
            $html .= '<h3 class="f4 fw6 mb2">' . $this->layout->escape($tier['name'] ?? '') . '</h3>';
            $html .= '<p class="f2 fw6 ' . $primary . '">';
            $html .= $this->layout->escape($tier['price'] ?? '') . '<span class="f5 fw4">/mo</span></p>';
            $html .= '<ul class="list pl0 mt3 f5 lh-copy">';
            foreach ($tier['features'] ?? [] as $f) {
                $html .= '<li class="mb2">&#10003; ' . $this->layout->escape($f) . '</li>';
            }
            $html .= '</ul></div></div>';
        }
        $html .= '</div></div></section>';
        return $html;
    }

    private function renderFaq(array $props, array $palette, string $tone, string $variant): string
    {
        $heading = $this->layout->escape($props['heading'] ?? 'FAQ');
        $items = $props['items'] ?? [
            ['q' => 'How do I get started?', 'a' => 'Sign up and access all features immediately.'],
            ['q' => 'Can I cancel anytime?', 'a' => 'Yes, no contracts. Cancel with one click.'],
            ['q' => 'Do you offer support?', 'a' => 'Pro includes priority email with 4-hour response.'],
            ['q' => 'Can I export my site?', 'a' => 'Yes, download clean HTML anytime.'],
        ];
        $spacing = $this->layout->spacingClass($tone);

        $html = '<section class="' . $spacing . ' ph3 bg-white"><div class="center mw7">';
        $html .= '<h2 class="f2 fw6 tc mb5">' . $heading . '</h2>';
        foreach ($items as $item) {
            $html .= '<div class="mb4">';
            $html .= '<h3 class="f4 fw6 mb2">' . $this->layout->escape($item['q'] ?? '') . '</h3>';
            $html .= '<p class="f5 lh-copy">' . $this->layout->escape($item['a'] ?? '') . '</p>';
            $html .= '</div>';
        }
        $html .= '</div></section>';
        return $html;
    }

    private function renderTestimonials(array $props, array $palette, string $tone, string $variant): string
    {
        $heading = $this->layout->escape($props['heading'] ?? 'What People Say');
        $items = $props['items'] ?? [
            ['name' => 'Sarah K.', 'text' => 'Exceeded our expectations. Highly recommended.'],
            ['name' => 'Mike R.', 'text' => 'The quality and service are unmatched in the industry.'],
        ];
        $radius = $this->layout->borderRadiusClass($tone);
        $spacing = $this->layout->spacingClass($tone);

        $html = '<section class="' . $spacing . ' ph3"><div class="center mw7">';
        $html .= '<h2 class="f2 fw6 tc mb5">' . $heading . '</h2>';
        $html .= '<div class="flex flex-wrap">';
        foreach ($items as $item) {
            $html .= '<div class="w-100 w-50-l ph3 mb4">';
            $html .= '<blockquote class="pa3 ' . $radius . ' bg-white mv0">';
            $html .= '<p class="f5 lh-copy italic">&ldquo;' . $this->layout->escape($item['text'] ?? '') . '&rdquo;</p>';
            $html .= '<cite class="f6 db mt2">&mdash; ' . $this->layout->escape($item['name'] ?? '') . '</cite>';
            $html .= '</blockquote></div>';
        }
        $html .= '</div></div></section>';
        return $html;
    }

    private function renderContact(array $props, array $palette, string $tone, string $variant): string
    {
        $heading = $this->layout->escape($props['heading'] ?? 'Get In Touch');
        $email = $this->layout->escape($props['email'] ?? '');
        $phone = $this->layout->escape($props['phone'] ?? '');
        $location = $this->layout->escape($props['location'] ?? '');
        $primary = $palette['primary'];
        $spacing = $this->layout->spacingClass($tone);

        $html = '<section id="contact" class="' . $spacing . ' ph3 bg-' . $primary . ' white">';
        $html .= '<div class="center mw7 tc">';
        $html .= '<h2 class="f2 fw6 mb4">' . $heading . '</h2>';
        $html .= '<div class="flex flex-wrap justify-center mb4">';
        if ($email !== '') {
            $html .= '<div class="ph3 mb3"><span class="fw6">Email:</span><br>';
            $html .= '<a class="white link dim" href="mailto:' . $email . '">' . $email . '</a></div>';
        }
        if ($phone !== '') {
            $html .= '<div class="ph3 mb3"><span class="fw6">Phone:</span><br>' . $phone . '</div>';
        }
        if ($location !== '') {
            $html .= '<div class="ph3 mb3"><span class="fw6">Location:</span><br>' . $location . '</div>';
        }
        $html .= '</div>';
        if ($email !== '') {
            $html .= '<a href="mailto:' . $email . '" ';
            $html .= 'class="f5 link dim br-pill ba bw2 ph4 pv2 white">Send Message</a>';
        }
        $html .= '</div></section>';
        return $html;
    }

    private function renderTeam(array $props, array $palette, string $tone, string $variant): string
    {
        $heading = $this->layout->escape($props['heading'] ?? 'Our Team');
        $members = $props['members'] ?? [
            ['name' => 'Team Member', 'role' => 'Role'],
            ['name' => 'Team Member', 'role' => 'Role'],
            ['name' => 'Team Member', 'role' => 'Role'],
        ];
        $spacing = $this->layout->spacingClass($tone);

        $html = '<section class="' . $spacing . ' ph3"><div class="center mw8">';
        $html .= '<h2 class="f2 fw6 tc mb5">' . $heading . '</h2>';
        $html .= '<div class="flex flex-wrap justify-center">';
        foreach ($members as $member) {
            $html .= '<div class="w-100 w-33-l ph3 tc mb4">';
            $html .= '<div class="aspect-ratio aspect-ratio--1x1 br-100 bg-light-gray w4 center mb3"></div>';
            $html .= '<h3 class="f5 fw6">' . $this->layout->escape($member['name'] ?? '') . '</h3>';
            $html .= '<p class="f6">' . $this->layout->escape($member['role'] ?? '') . '</p>';
            $html .= '</div>';
        }
        $html .= '</div></div></section>';
        return $html;
    }

    private function renderHours(array $props, array $palette, string $tone, string $variant): string
    {
        $heading = $this->layout->escape($props['heading'] ?? 'Hours');
        $hours = $props['hours'] ?? [
            'Mon–Thu' => '11am – 10pm',
            'Fri–Sat' => '11am – 11pm',
            'Sunday' => '12pm – 9pm',
        ];
        $spacing = $this->layout->spacingClass($tone);

        $html = '<section class="' . $spacing . ' ph3 bg-white"><div class="center mw6 tc">';
        $html .= '<h2 class="f2 fw6 mb4">' . $heading . '</h2>';
        $html .= '<table class="f5 center"><tbody>';
        foreach ($hours as $day => $time) {
            $html .= '<tr class="bb"><td class="pa2 fw6">' . $this->layout->escape($day) . '</td><td class="pa2">' . $this->layout->escape($time) . '</td></tr>';
        }
        $html .= '</tbody></table></div></section>';
        return $html;
    }

    private function renderFooter(array $props, array $palette, string $tone, string $variant): string
    {
        $company = $this->layout->escape($props['company'] ?? '');
        $variant = $variant ?: 'default';

        if ($variant === 'minimal') {
            return '<footer class="pv3 ph3 tc bg-black white-60 f7">'
                . '&copy; ' . $company . '. All rights reserved.</footer>';
        }

        return '<footer class="pv4 ph3 tc bg-black white-60 f6">'
            . '&copy; ' . $company . '. All rights reserved.</footer>';
    }

    private function renderProofStrip(array $props, array $palette, string $tone, string $variant): string
    {
        $heading = $this->layout->escape($props['heading'] ?? 'Trusted by teams who ship');
        $logos = $props['logos'] ?? ['Acme', 'Globex', 'Initech', 'Umbrella', 'Stark'];
        $spacing = $this->layout->spacingClass($tone);

        $html = '<section class="' . $spacing . ' ph3 bg-white"><div class="center mw8 tc">';
        $html .= '<p class="f6 fw6 gray mb4">' . $heading . '</p>';
        $html .= '<div class="flex flex-wrap justify-center items-center">';
        foreach ($logos as $logo) {
            $html .= '<div class="ph3 mb2 f5 gray fw6">' . $this->layout->escape($logo) . '</div>';
        }
        $html .= '</div></div></section>';
        return $html;
    }

    private function renderLogoCloud(array $props, array $palette, string $tone, string $variant): string
    {
        return $this->renderProofStrip($props, $palette, $tone, $variant);
    }

    private function renderSteps(array $props, array $palette, string $tone, string $variant): string
    {
        $heading = $this->layout->escape($props['heading'] ?? 'How It Works');
        $steps = $props['steps'] ?? [
            ['title' => 'Describe', 'desc' => 'Tell us about your business and goals.'],
            ['title' => 'Generate', 'desc' => 'We build a tailored site in seconds.'],
            ['title' => 'Ship', 'desc' => 'Preview, refine, and export.'],
        ];
        $spacing = $this->layout->spacingClass($tone);

        $html = '<section class="' . $spacing . ' ph3"><div class="center mw8">';
        $html .= '<h2 class="f2 fw6 tc mb5">' . $heading . '</h2>';
        $html .= '<div class="flex flex-wrap justify-center">';
        foreach ($steps as $i => $step) {
            $html .= '<div class="w-100 w-33-l ph3 tc mb4">';
            $html .= '<div class="f3 fw7 mb2">' . ($i + 1) . '</div>';
            $html .= '<h3 class="f4 fw6 mb2">' . $this->layout->escape($step['title'] ?? '') . '</h3>';
            $html .= '<p class="f5 lh-copy">' . $this->layout->escape($step['desc'] ?? '') . '</p>';
            $html .= '</div>';
        }
        $html .= '</div></div></section>';
        return $html;
    }

    private function renderCta(array $props, array $palette, string $tone, string $variant): string
    {
        $heading = $this->layout->escape($props['heading'] ?? 'Ready to get started?');
        $buttonText = $this->layout->escape($props['buttonText'] ?? 'Get Started');
        $buttonUrl = $this->layout->escape($props['buttonUrl'] ?? '#contact');
        $primary = $palette['primary'];
        $spacing = $this->layout->spacingClass($tone);

        $html = '<section class="' . $spacing . ' ph3 bg-' . $primary . ' white tc">';
        $html .= '<div class="center mw7">';
        $html .= '<h2 class="f2 f1-ns fw7 mb3">' . $heading . '</h2>';
        $html .= '<a href="' . $buttonUrl . '" class="f5 link dim br-pill ba bw2 ph4 pv3 white">'
            . $buttonText . '</a>';
        $html .= '</div></section>';
        return $html;
    }

    // ── Helpers ─────────────────────────────────────────────────────────────

    /**
     * Return the CSS class(es) for the hero background.
     * For gradient style, returns an empty string (style is inline).
     */
    private function heroBackgroundClass(string $style, array $palette): string
    {
        $primary = $palette['primary'];

        if ($style === 'image') {
            return 'bg-light-gray';
        }

        if ($style === 'solid') {
            return 'bg-' . $primary;
        }

        // gradient uses inline style
        return '';
    }

    /**
     * Return inline style attribute for gradient hero backgrounds.
     */
    private function heroGradientStyle(array $palette): string
    {
        $gradients = [
            'dark-blue' => 'linear-gradient(135deg,#00449e,#96ccff)',
            'dark-green' => 'linear-gradient(135deg,#137752,#e8fdf5)',
            'red' => 'linear-gradient(135deg,#ff4136,#ff6300)',
            'black' => 'linear-gradient(135deg,#000,#777)',
            'brown' => 'linear-gradient(135deg,#7b3f00,#ffe064)',
        ];
        $gradient = $gradients[$palette['primary']] ?? $gradients['black'];
        return ' style="background:' . $gradient . '"';
    }

    /**
     * Map a palette bg key to a Tachyons background class.
     */
    private function tachyonsBg(string $key): string
    {
        return match ($key) {
            'near-white' => 'bg-near-white',
            'white' => 'bg-white',
            default => 'bg-near-white',
        };
    }

    /**
     * Map a palette text key to a Tachyons text color class.
     */
    private function tachyonsText(string $key): string
    {
        return match ($key) {
            'dark-gray' => 'dark-gray',
            default => 'dark-gray',
        };
    }
}
