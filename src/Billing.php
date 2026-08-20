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
            return [
                'id' => $event->id,
                'type' => $event->type,
                'data' => $event->data->toArray(),
            ];
        } catch (\Exception $e) {
            return null;
        }
    }

    public function isEventProcessed(string $eventId): bool
    {
        $db = Database::connection();
        $stmt = $db->prepare('SELECT id FROM stripe_events WHERE event_id = ?');
        $stmt->execute([$eventId]);
        return (bool) $stmt->fetch();
    }

    public function recordEvent(string $eventId, string $type, array $payload): bool
    {
        $db = Database::connection();
        $stmt = $db->prepare(
            'INSERT INTO stripe_events (event_id, type, payload_json, processed_at) VALUES (?, ?, ?, ?)'
        );
        return $stmt->execute([$eventId, $type, json_encode($payload), time()]);
    }

    public function processEvent(array $event): array
    {
        $type = $event['type'] ?? '';
        $data = $event['data']['object'] ?? ($event['data'] ?? []);
        $eventId = $event['id'] ?? ($data['id'] ?? null);

        if ($eventId && $this->isEventProcessed($eventId)) {
            return ['status' => 'already_processed', 'event_id' => $eventId];
        }

        $db = Database::connection();
        $updated = false;

        switch ($type) {
            case 'checkout.session.completed':
                $customerEmail = $data['customer_email'] ?? $data['customer_details']['email'] ?? null;
                $customerId = $data['customer'] ?? null;
                $clientRef = $data['client_reference_id'] ?? null;
                $tier = $data['metadata']['tier'] ?? 'pro';

                if ($clientRef && is_numeric($clientRef)) {
                    $stmt = $db->prepare('UPDATE users SET tier = ?, stripe_customer_id = COALESCE(?, stripe_customer_id) WHERE id = ?');
                    $stmt->execute([$tier, $customerId, (int) $clientRef]);
                    $updated = true;
                } elseif ($customerEmail) {
                    $stmt = $db->prepare('UPDATE users SET tier = ?, stripe_customer_id = COALESCE(?, stripe_customer_id) WHERE email = ?');
                    $stmt->execute([$tier, $customerId, $customerEmail]);
                    $updated = true;
                } elseif ($customerId) {
                    $stmt = $db->prepare('UPDATE users SET tier = ? WHERE stripe_customer_id = ?');
                    $stmt->execute([$tier, $customerId]);
                    $updated = true;
                }
                break;

            case 'customer.subscription.updated':
                $customerId = $data['customer'] ?? null;
                $priceId = $data['items']['data'][0]['price']['id'] ?? null;
                $tier = $priceId ? ($this->tierFromPrice($priceId) ?? 'pro') : 'pro';
                if ($customerId) {
                    $stmt = $db->prepare('UPDATE users SET tier = ? WHERE stripe_customer_id = ?');
                    $stmt->execute([$tier, $customerId]);
                    $updated = true;
                }
                break;

            case 'customer.subscription.deleted':
                $customerId = $data['customer'] ?? null;
                if ($customerId) {
                    $stmt = $db->prepare('UPDATE users SET tier = "starter" WHERE stripe_customer_id = ?');
                    $stmt->execute([$customerId]);
                    $updated = true;
                }
                break;
        }

        if ($eventId) {
            $this->recordEvent($eventId, $type, $event);
        }

        return ['status' => 'success', 'type' => $type, 'updated' => $updated];
    }

    public function priceIdToTier(string $priceId): ?string
    {
        return $this->tierFromPrice($priceId);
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
