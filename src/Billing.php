<?php

declare(strict_types=1);

namespace Valoric;

use Stripe\Checkout\Session as CheckoutSession;
use Stripe\Stripe;
use Stripe\Webhook;

class Billing
{
    private array $config;
    private Database $db;

    private const TIERS = [
        'starter' => ['name' => 'Starter', 'price' => 9, 'sites' => 3],
        'pro' => ['name' => 'Pro', 'price' => 29, 'sites' => 25],
        'agency' => ['name' => 'Agency', 'price' => 79, 'sites' => -1],
    ];

    public function __construct()
    {
        $this->config = $this->loadConfig();
        $this->db = new Database();
    }

    public function isEnabled(): bool
    {
        return !empty($this->config['stripe_secret_key']);
    }

    public function getTiers(): array
    {
        return self::TIERS;
    }

    public function createCheckoutSession(string $tier, string $successUrl, string $cancelUrl): ?array
    {
        if (!$this->isEnabled() || !isset(self::TIERS[$tier])) {
            return null;
        }

        Stripe::setApiKey($this->config['stripe_secret_key']);
        $priceId = $this->config['stripe_price_' . $tier] ?? null;
        if (!$priceId) {
            return null;
        }

        $session = CheckoutSession::create([
            'payment_method_types' => ['card'],
            'line_items' => [['price' => $priceId, 'quantity' => 1]],
            'mode' => 'subscription',
            'success_url' => $successUrl,
            'cancel_url' => $cancelUrl,
        ]);

        return ['url' => $session->url, 'session_id' => $session->id];
    }

    public function handleWebhook(string $payload, string $sigHeader): ?array
    {
        if (!$this->isEnabled()) {
            return null;
        }

        $secret = $this->config['stripe_webhook_secret'] ?? '';
        if (!$secret) {
            return null;
        }

        try {
            $event = Webhook::constructEvent($payload, $sigHeader, $secret);
        } catch (\Exception $e) {
            return null;
        }

        return ['type' => $event->type, 'data' => $event->data->toArray()];
    }

    public function tierFromPrice(string $priceId): ?string
    {
        $map = array_filter([
            'starter' => $this->config['stripe_price_starter'] ?? null,
            'pro' => $this->config['stripe_price_pro'] ?? null,
            'agency' => $this->config['stripe_price_agency'] ?? null,
        ]);
        return array_search($priceId, $map, true) ?: null;
    }

    private function loadConfig(): array
    {
        $envFile = dirname(__DIR__) . '/.env';
        if (!file_exists($envFile)) {
            return [];
        }
        $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $config = [];
        foreach ($lines as $line) {
            if (str_starts_with(trim($line), '#')) {
                continue;
            }
            if (str_contains($line, '=')) {
                [$key, $val] = explode('=', $line, 2);
                $config[strtolower(trim($key))] = trim($val);
            }
        }
        return $config;
    }
}
