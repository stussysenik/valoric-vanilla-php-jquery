<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use Valoric\Auth;
use Valoric\Billing;
use Valoric\Grammar;
use Valoric\LayoutEngine;
use Valoric\LlmClient;
use Valoric\Project;
use Valoric\SiteGenerator;

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input || empty($input['action'])) {
    echo json_encode(['error' => 'Bad request']);
    exit;
}

$action = $input['action'];
$grammar = new Grammar();
$layout = new LayoutEngine($grammar);
$generator = new SiteGenerator($grammar, $layout);
$auth = new Auth();

switch ($action) {
    case 'me':
        handleMe($auth);
        break;
    case 'register':
        handleRegister($auth, $input);
        break;
    case 'login':
        handleLogin($auth, $input);
        break;
    case 'logout':
        $auth->logout();
        echo json_encode(['ok' => true]);
        break;
    case 'generate':
        handleGenerate($input, $grammar, $generator);
        break;
    case 'refine':
        handleRefine($input, $grammar, $generator);
        break;
    case 'render':
        handleRender($input, $grammar, $generator);
        break;
    case 'project-create':
        handleProjectCreate($auth, $input, $grammar, $generator);
        break;
    case 'project-update':
        handleProjectUpdate($auth, $input, $grammar, $generator);
        break;
    case 'project-get':
        handleProjectGet($auth, $input);
        break;
    case 'project-list':
        handleProjectList($auth);
        break;
    case 'project-delete':
        handleProjectDelete($auth, $input);
        break;
    case 'subscribe':
        handleSubscribe($auth, $input);
        break;
    case 'webhook':
        handleWebhook($input);
        break;
    default:
        echo json_encode(['error' => 'Unknown action: ' . $action]);
}

function handleMe(Auth $auth): void
{
    $userId = $auth->currentUserId();
    if ($userId) {
        $user = $auth->getUser($userId);
        echo json_encode(['user' => $user]);
    } else {
        echo json_encode(['user' => null]);
    }
}

function handleRegister(Auth $auth, array $input): void
{
    $email = $input['email'] ?? '';
    $password = $input['password'] ?? '';
    $result = $auth->register($email, $password);
    if (isset($result['error'])) {
        echo json_encode($result);
    } else {
        echo json_encode($result);
    }
}

function handleLogin(Auth $auth, array $input): void
{
    $email = $input['email'] ?? '';
    $password = $input['password'] ?? '';
    $result = $auth->login($email, $password);
    echo json_encode($result);
}

function handleGenerate(array $input, Grammar $grammar, SiteGenerator $generator): void
{
    $prompt = $input['prompt'] ?? '';
    $key = $input['key'] ?? '';
    $archetype = $input['archetype'] ?? detectArchetype($prompt, $grammar);

    if (!$prompt) {
        echo json_encode(['error' => 'Prompt required']);
        return;
    }

    $params = !$key
        ? fallbackParams($prompt, $archetype, $grammar)
        : llmParams($prompt, $key, $input['provider'] ?? 'openai', $grammar);

    if (!$params) {
        echo json_encode(['error' => 'Generation failed. Check your API key.']);
        return;
    }

    $params = $grammar->applyDefaults($params, $archetype);
    $errors = $grammar->validate($params);

    if ($errors) {
        echo json_encode(['error' => 'Validation failed', 'details' => $errors]);
        return;
    }

    $html = $generator->render($params);
    echo json_encode(['params' => $params, 'html' => $html, 'archetype' => $archetype]);
}

function handleRefine(array $input, Grammar $grammar, SiteGenerator $generator): void
{
    $params = $input['params'] ?? [];
    $instruction = $input['instruction'] ?? '';
    $key = $input['key'] ?? '';

    if (!$instruction || !$key) {
        echo json_encode(['error' => 'Instruction and key required']);
        return;
    }

    $schemaDesc = array_map(
        fn($v) => $v['type'] . ' (' . $v['description'] . ')',
        $grammar->params()
    );
    $system = 'You edit a website parameter vector. Given the current params and an instruction, '
        . 'return updated params as JSON. Only change what the instruction asks. '
        . 'Return ONLY valid JSON matching this schema:\n'
        . json_encode($schemaDesc);

    $user = 'Current params: ' . json_encode($params) . "\nInstruction: {$instruction}\nReturn updated params JSON:";

    $client = new LlmClient($key, $input['provider'] ?? 'openai');
    $result = $client->complete($system, $user);

    if (!$result) {
        echo json_encode(['error' => 'Refinement failed']);
        return;
    }

    $updated = json_decode($result, true);
    if (!is_array($updated)) {
        echo json_encode(['error' => 'Invalid LLM response']);
        return;
    }

    $merged = array_merge($params, $updated);
    $errors = $grammar->validate($merged);

    if ($errors) {
        echo json_encode(['error' => 'Invalid params from refinement', 'details' => $errors]);
        return;
    }

    $html = $generator->render($merged);
    echo json_encode(['params' => $merged, 'html' => $html]);
}

function handleRender(array $input, Grammar $grammar, SiteGenerator $generator): void
{
    $params = $input['params'] ?? [];
    $errors = $grammar->validate($params);

    if ($errors) {
        echo json_encode(['error' => 'Validation failed', 'details' => $errors]);
        return;
    }

    $html = $generator->render($params);
    echo json_encode(['html' => $html]);
}

function handleProjectCreate(Auth $auth, array $input, Grammar $grammar, SiteGenerator $generator): void
{
    $userId = $auth->requireAuth();
    $name = $input['name'] ?? 'Untitled';
    $params = $input['params'] ?? [];

    $project = new Project();
    $result = $project->create($userId, $name, $params);

    if (isset($result['error'])) {
        echo json_encode($result);
        return;
    }

    $html = $generator->render($params);
    $project->update($result['id'], $userId, $params, $html);

    echo json_encode(['id' => $result['id'], 'name' => $result['name']]);
}

function handleProjectUpdate(Auth $auth, array $input, Grammar $grammar, SiteGenerator $generator): void
{
    $userId = $auth->requireAuth();
    $projectId = (int) ($input['project_id'] ?? 0);
    $params = $input['params'] ?? [];

    if (!$projectId) {
        echo json_encode(['error' => 'Project ID required']);
        return;
    }

    $project = new Project();
    $html = $generator->render($params);
    $project->update($projectId, $userId, $params, $html);

    echo json_encode(['ok' => true]);
}

function handleProjectGet(Auth $auth, array $input): void
{
    $userId = $auth->requireAuth();
    $projectId = (int) ($input['project_id'] ?? 0);

    $project = new Project();
    $result = $project->get($projectId, $userId);

    if (!$result) {
        echo json_encode(['error' => 'Project not found']);
        return;
    }

    echo json_encode($result);
}

function handleProjectList(Auth $auth): void
{
    $userId = $auth->requireAuth();
    $project = new Project();
    echo json_encode(['projects' => $project->listForUser($userId)]);
}

function handleProjectDelete(Auth $auth, array $input): void
{
    $userId = $auth->requireAuth();
    $projectId = (int) ($input['project_id'] ?? 0);

    $project = new Project();
    $project->delete($projectId, $userId);

    echo json_encode(['ok' => true]);
}

function handleSubscribe(Auth $auth, array $input): void
{
    $userId = $auth->requireAuth();
    $tier = $input['tier'] ?? '';

    $billing = new Billing();
    if (!$billing->isEnabled()) {
        echo json_encode(['error' => 'Billing not configured']);
        return;
    }

    $successUrl = 'http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '#/dashboard';
    $cancelUrl = 'http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '#/pricing';

    $session = $billing->createCheckoutSession($tier, $successUrl, $cancelUrl);
    if (!$session) {
        echo json_encode(['error' => 'Failed to create checkout session']);
        return;
    }

    echo json_encode(['url' => $session['url']]);
}

function handleWebhook(array $input): void
{
    $billing = new Billing();
    $payload = file_get_contents('php://input');
    $sigHeader = $_SERVER['HTTP_X_STRIPE_SIGNATURE'] ?? '';

    $result = $billing->handleWebhook($payload, $sigHeader);
    if (!$result) {
        http_response_code(400);
        echo json_encode(['error' => 'Webhook processing failed']);
        return;
    }

    echo json_encode(['received' => true, 'type' => $result['type']]);
}

function detectArchetype(string $prompt, Grammar $grammar): string
{
    $prompt = strtolower($prompt);
    $keywords = [
        'restaurant' => ['restaurant', 'food', 'dining', 'cafe', 'bistro', 'eatery'],
        'shop' => ['shop', 'store', 'retail', 'sell', 'product', 'ecommerce'],
        'portfolio' => ['portfolio', 'photograph', 'design', 'art', 'creative', 'studio'],
        'service' => ['service', 'agency', 'consult', 'coach', 'freelance'],
        'landing' => ['startup', 'launch', 'app', 'saas', 'product launch'],
    ];

    foreach ($keywords as $arch => $words) {
        foreach ($words as $w) {
            if (str_contains($prompt, $w)) {
                return $arch;
            }
        }
    }
    return 'landing';
}

function llmParams(string $prompt, string $key, string $provider, Grammar $grammar): ?array
{
    $schema = json_encode($grammar->params());
    $system = "You are a website parameter extractor. "
        . "Given a business description, extract parameters as JSON. Schema:\n{$schema}\n\nRules:\n"
        . "- business: extract the business name or create one\n"
        . "- tagline: create a short value proposition (max 120 chars)\n"
        . "- palette: pick from ocean/forest/sunset/mono/earth based on vibe\n"
        . "- hero: pick image/gradient/solid based on business type\n"
        . "- sections: pick 3-5 from about/features/gallery/menu/pricing/faq/testimonials/contact/team/hours\n"
        . "- cta: short call-to-action (max 40 chars)\n"
        . "- tone: pick professional/friendly/playful/minimal\n"
        . "- description: 1-2 sentences about the business\n"
        . "- email, phone, location: extract if mentioned, else empty string\n\n"
        . "Return ONLY valid JSON. No markdown, no explanation.";

    $client = new LlmClient($key, $provider);
    $result = $client->complete($system, "Business description: {$prompt}");

    if (!$result) {
        return null;
    }

    $params = json_decode($result, true);
    if (!is_array($params)) {
        $params = json_decode(preg_replace('/^```json\s*|\s*```$/', '', trim($result)), true);
    }

    return is_array($params) ? $params : null;
}

function fallbackParams(string $prompt, string $archetype, Grammar $grammar): array
{
    $arch = $grammar->archetype($archetype);
    $words = preg_split('/\s+/', $prompt);
    $name = implode(' ', array_slice($words, 0, 4));

    return [
        'business' => ucfirst($name),
        'tagline' => ucfirst($archetype) . ' serving you.',
        'palette' => 'ocean',
        'hero' => $arch['hero'] ?? 'gradient',
        'sections' => $arch['default_sections'] ?? ['about', 'contact'],
        'cta' => $arch['suggested_cta'] ?? 'Learn More',
        'tone' => $arch['tone'] ?? 'professional',
        'description' => $prompt,
        'email' => '',
        'phone' => '',
        'location' => '',
    ];
}
