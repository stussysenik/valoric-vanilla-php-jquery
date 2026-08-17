<?php

declare(strict_types=1);

namespace Valoric;

class SiteGenerator
{
    private Grammar $grammar;
    private LayoutEngine $layout;

    public function __construct(Grammar $grammar, LayoutEngine $layout)
    {
        $this->grammar = $grammar;
        $this->layout = $layout;
    }

    public function render(array $params): string
    {
        $palette = $this->layout->resolvePalette($params['palette'] ?? 'mono');
        $tone = $params['tone'] ?? 'professional';
        $sections = $params['sections'] ?? ['about', 'contact'];

        $html = $this->head($params, $palette);
        $html .= $this->hero($params, $palette);

        foreach ($sections as $s) {
            $fn = 'section' . ucfirst($s);
            if (method_exists($this, $fn)) {
                $html .= $this->$fn($params, $palette, $tone);
            }
        }

        $html .= $this->footer($params);
        $html .= '</body></html>';

        return $html;
    }

    private function head(array $p, array $palette): string
    {
        $bg = $palette['bg'];
        $text = $palette['text'];
        $title = $this->layout->escape($p['business'] ?? 'Your Business');
        return '<!DOCTYPE html><html lang="en"><head>'
            . '<meta charset="UTF-8">'
            . '<meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<title>' . $title . '</title>'
            . '<link rel="stylesheet" href="https://unpkg.com/tachyons@4.12.0/css/tachyons.min.css">'
            . '</head><body class="' . $bg . ' ' . $text . ' sans-serif">';
    }

    private function hero(array $p, array $palette): string
    {
        $primary = $palette['primary'];
        $title = $this->layout->escape($p['business'] ?? '');
        $tagline = $this->layout->escape($p['tagline'] ?? '');
        $cta = $this->layout->escape($p['cta'] ?? 'Learn More');
        $ctaUrl = !empty($p['email']) ? 'mailto:' . $this->layout->escape($p['email']) : '#contact';
        $bg = $this->layout->heroBackground($p, $palette);

        $html = '<section' . $bg . ' class="pv5 pv6-l ph3">';
        $html .= '<div class="center mw8">';
        $html .= '<h1 class="f1 f-headline-l fw6 mb3 white">' . $title . '</h1>';
        if ($tagline !== '') {
            $html .= '<p class="f3 f2-l white-80 mb4 mw6">' . $tagline . '</p>';
        }
        $html .= '<a href="' . $ctaUrl . '" class="f4 link dim br-pill ba bw2 ph4 pv2 mb0 white bg-' . $primary
            . '">' . $cta . '</a>';
        $html .= '</div></section>';

        return $html;
    }

    private function sectionAbout(array $p, array $palette, string $tone): string
    {
        $desc = $this->layout->escape($p['description'] ?? ($p['business'] ?? ''));
        $location = $this->layout->escape($p['location'] ?? '');
        $spacing = $this->layout->sectionSpacing($tone);

        $html = '<section class="' . $spacing . ' ph3"><div class="center mw7">';
        $html .= '<h2 class="f2 fw6 tc mb4">About Us</h2>';
        $html .= '<p class="f4 lh-copy measure center">' . $desc . '</p>';
        if ($location !== '') {
            $html .= '<p class="f5 tc mt3"><span class="fw6">Location:</span> ' . $location . '</p>';
        }
        $html .= '</div></section>';
        return $html;
    }

    private function sectionFeatures(array $p, array $palette, string $tone): string
    {
        $features = [
            ['title' => 'Quality', 'desc' => 'We deliver excellence in everything we do.'],
            ['title' => 'Service', 'desc' => 'Our team is dedicated to your satisfaction.'],
            ['title' => 'Value', 'desc' => 'Premium quality at fair prices.'],
        ];

        if (!empty($p['description'])) {
            $custom = array_filter(array_map('trim', explode('.', $p['description'])));
            $custom = array_slice($custom, 0, 3);
            foreach ($custom as $i => $sentence) {
                if (strlen($sentence) > 10 && isset($features[$i])) {
                    $features[$i]['desc'] = $sentence . '.';
                }
            }
        }

        $spacing = $this->layout->sectionSpacing($tone);
        $radius = $this->layout->borderRadiusClass($tone);

        $html = '<section class="' . $spacing . ' ph3 bg-white"><div class="center mw8">';
        $html .= '<h2 class="f2 fw6 tc mb5">Why Choose Us</h2>';
        $html .= '<div class="flex flex-wrap justify-center">';
        foreach ($features as $f) {
            $html .= '<div class="w-100 w-33-l ph3 mb4">';
            $html .= '<h3 class="f4 fw6 mb2">' . $this->layout->escape($f['title']) . '</h3>';
            $html .= '<p class="f5 lh-copy">' . $this->layout->escape($f['desc']) . '</p>';
            $html .= '</div>';
        }
        $html .= '</div></div></section>';
        return $html;
    }

    private function sectionGallery(array $p, array $palette, string $tone): string
    {
        $accent = $palette['accent'];
        $spacing = $this->layout->sectionSpacing($tone);

        $html = '<section class="' . $spacing . ' ph3"><div class="center mw8">';
        $html .= '<h2 class="f2 fw6 tc mb5">Gallery</h2>';
        $html .= '<div class="flex flex-wrap">';
        for ($i = 0; $i < 3; $i++) {
            $html .= '<div class="w-100 w-33-l pa2">';
            $html .= '<div class="aspect-ratio aspect-ratio--1x1 bg-' . $accent . '"></div>';
            $html .= '</div>';
        }
        $html .= '</div></div></section>';
        return $html;
    }

    private function sectionMenu(array $p, array $palette, string $tone): string
    {
        $items = [
            ['name' => 'Signature Dish', 'price' => '$24', 'desc' => 'Most popular, prepared fresh daily.'],
            ['name' => 'Classic Favorite', 'price' => '$18', 'desc' => 'Timeless recipe, premium ingredients.'],
            ['name' => 'Daily Special', 'price' => '$22', 'desc' => 'Ask your server for today\'s creation.'],
        ];

        $spacing = $this->layout->sectionSpacing($tone);

        $html = '<section class="' . $spacing . ' ph3 bg-white"><div class="center mw7">';
        $html .= '<h2 class="f2 fw6 tc mb5">Menu</h2>';
        $html .= '<div class="flex flex-wrap">';
        foreach ($items as $item) {
            $html .= '<div class="w-100 ph2 mb4">';
            $html .= '<div class="flex justify-between items-baseline">';
            $html .= '<h3 class="f4 fw6">' . $this->layout->escape($item['name']) . '</h3>';
            $html .= '<span class="f4 fw6">' . $this->layout->escape($item['price']) . '</span>';
            $html .= '</div>';
            $html .= '<p class="f5 lh-copy mt1">' . $this->layout->escape($item['desc']) . '</p>';
            $html .= '</div>';
        }
        $html .= '</div></div></section>';
        return $html;
    }

    private function sectionPricing(array $p, array $palette, string $tone): string
    {
        $primary = $palette['primary'];
        $radius = $this->layout->borderRadiusClass($tone);
        $spacing = $this->layout->sectionSpacing($tone);

        $tiers = [
            ['name' => 'Starter', 'price' => '$29', 'features' => ['Basic support', 'Core features', '1 project']],
            ['name' => 'Pro', 'price' => '$79', 'features' => ['Priority support', 'All features', '5 projects']],
            ['name' => 'Enterprise', 'price' => '$199', 'features' => ['24/7 support', 'Custom', 'Unlimited']],
        ];

        $html = '<section class="' . $spacing . ' ph3"><div class="center mw8">';
        $html .= '<h2 class="f2 fw6 tc mb5">Pricing</h2>';
        $html .= '<div class="flex flex-wrap justify-center">';
        foreach ($tiers as $tier) {
            $html .= '<div class="w-100 w-33-l ph2 mb4">';
            $html .= '<div class="ba ' . $radius . ' pa4 h-100">';
            $html .= '<h3 class="f4 fw6 mb2">' . $this->layout->escape($tier['name']) . '</h3>';
            $html .= '<p class="f2 fw6 ' . $primary . '">';
            $html .= $this->layout->escape($tier['price']) . '<span class="f5 fw4">/mo</span></p>';
            $html .= '<ul class="list pl0 mt3 f5 lh-copy">';
            foreach ($tier['features'] as $f) {
                $html .= '<li class="mb2">✓ ' . $this->layout->escape($f) . '</li>';
            }
            $html .= '</ul></div></div>';
        }
        $html .= '</div></div></section>';
        return $html;
    }

    private function sectionFaq(array $p, array $palette, string $tone): string
    {
        $items = [
            ['q' => 'How do I get started?', 'a' => 'Sign up and access all features immediately.'],
            ['q' => 'Can I cancel anytime?', 'a' => 'Yes, no contracts. Cancel with one click.'],
            ['q' => 'Do you offer support?', 'a' => 'Pro includes priority email with 4-hour response.'],
            ['q' => 'Can I export my site?', 'a' => 'Yes, download clean HTML anytime.'],
        ];

        $spacing = $this->layout->sectionSpacing($tone);

        $html = '<section class="' . $spacing . ' ph3 bg-white"><div class="center mw7">';
        $html .= '<h2 class="f2 fw6 tc mb5">FAQ</h2>';
        foreach ($items as $item) {
            $html .= '<div class="mb4">';
            $html .= '<h3 class="f4 fw6 mb2">' . $this->layout->escape($item['q']) . '</h3>';
            $html .= '<p class="f5 lh-copy">' . $this->layout->escape($item['a']) . '</p>';
            $html .= '</div>';
        }
        $html .= '</div></section>';
        return $html;
    }

    private function sectionTestimonials(array $p, array $palette, string $tone): string
    {
        $items = [
            ['name' => 'Sarah K.', 'text' => 'Exceeded our expectations. Highly recommended.'],
            ['name' => 'Mike R.', 'text' => 'The quality and service are unmatched in the industry.'],
        ];

        $radius = $this->layout->borderRadiusClass($tone);
        $spacing = $this->layout->sectionSpacing($tone);

        $html = '<section class="' . $spacing . ' ph3"><div class="center mw7">';
        $html .= '<h2 class="f2 fw6 tc mb5">What People Say</h2>';
        $html .= '<div class="flex flex-wrap">';
        foreach ($items as $item) {
            $html .= '<div class="w-100 w-50-l ph3 mb4">';
            $html .= '<blockquote class="pa3 ' . $radius . ' bg-white mv0">';
            $html .= '<p class="f5 lh-copy italic">"' . $this->layout->escape($item['text']) . '"</p>';
            $html .= '<cite class="f6 db mt2">— ' . $this->layout->escape($item['name']) . '</cite>';
            $html .= '</blockquote></div>';
        }
        $html .= '</div></div></section>';
        return $html;
    }

    private function sectionContact(array $p, array $palette, string $tone): string
    {
        $primary = $palette['primary'];
        $email = $this->layout->escape($p['email'] ?? '');
        $phone = $this->layout->escape($p['phone'] ?? '');
        $location = $this->layout->escape($p['location'] ?? '');
        $spacing = $this->layout->sectionSpacing($tone);

        $html = '<section id="contact" class="' . $spacing . ' ph3 bg-' . $primary . ' white">';
        $html .= '<div class="center mw7 tc">';
        $html .= '<h2 class="f2 fw6 mb4">Get In Touch</h2>';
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

    private function sectionHours(array $p, array $palette, string $tone): string
    {
        $spacing = $this->layout->sectionSpacing($tone);
        $hours = [
            'Mon–Thu' => '11am – 10pm',
            'Fri–Sat' => '11am – 11pm',
            'Sunday' => '12pm – 9pm',
        ];

        $html = '<section class="' . $spacing . ' ph3 bg-white"><div class="center mw6 tc">';
        $html .= '<h2 class="f2 fw6 mb4">Hours</h2>';
        $html .= '<table class="f5 center"><tbody>';
        foreach ($hours as $day => $time) {
            $html .= '<tr class="bb"><td class="pa2 fw6">' . $day . '</td><td class="pa2">' . $time . '</td></tr>';
        }
        $html .= '</tbody></table></div></section>';
        return $html;
    }

    private function sectionTeam(array $p, array $palette, string $tone): string
    {
        $spacing = $this->layout->sectionSpacing($tone);

        $html = '<section class="' . $spacing . ' ph3"><div class="center mw8">';
        $html .= '<h2 class="f2 fw6 tc mb5">Our Team</h2>';
        $html .= '<div class="flex flex-wrap justify-center">';
        for ($i = 0; $i < 3; $i++) {
            $html .= '<div class="w-100 w-33-l ph3 tc mb4">';
            $html .= '<div class="aspect-ratio aspect-ratio--1x1 br-100 bg-light-gray w4 center mb3"></div>';
            $html .= '<h3 class="f5 fw6">Team Member</h3>';
            $html .= '<p class="f6">Role</p>';
            $html .= '</div>';
        }
        $html .= '</div></div></section>';
        return $html;
    }

    private function footer(array $p): string
    {
        $title = $this->layout->escape($p['business'] ?? '');
        return '<footer class="pv4 ph3 tc bg-black white-60 f6">&copy; '
            . date('Y') . ' ' . $title . '. All rights reserved.</footer>';
    }
}
