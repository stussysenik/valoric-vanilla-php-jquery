<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use Valoric\Auth;
use Valoric\Billing;
use Valoric\Build;
use Valoric\Csrf;
use Valoric\DocumentRenderer;
use Valoric\Grammar;
use Valoric\LayoutEngine;
use Valoric\LlmClient;
use Valoric\Project;
use Valoric\RateLimiter;
use Valoric\RecipeCatalog;
use Valoric\Site;
use Valoric\SiteGenerator;
use Valoric\SiteVersion;
use Valoric\Workspace;

header('Content-Type: application/json');

$isHttps = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');

// ── Security headers ────────────────────────────────────────────────────────
if ($isHttps) {
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 0');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'");

// ── CORS ────────────────────────────────────────────────────────────────────
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Csrf-Token');
header('Access-Control-Expose-Headers: X-Csrf-Token, Retry-After');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// ── Parse input ─────────────────────────────────────────────────────────────
$input = json_decode(file_get_contents('php://input'), true);
if (!$input || empty($input['action'])) {
    echo json_encode(['error' => 'Bad request']);
    exit;
}

$action = $input['action'];
$csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $input['_csrf_token'] ?? null;
$clientIp = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

// ── Services ────────────────────────────────────────────────────────────────
$auth = new Auth();
$grammar = new Grammar();
$layout = new LayoutEngine($grammar);
$generator = new SiteGenerator($grammar, $layout);
$rateLimiter = new RateLimiter();
$workspace = new Workspace();

// ── Actions that skip CSRF (session-establishing / external webhooks) ──────
$csrfExempt = ['register', 'login', 'me', 'stripe-webhook'];

// ── Actions that skip auth (public) ─────────────────────────────────────────
$publicActions = ['register', 'login', 'me', 'recipes-list', 'recipe-get', 'recipe-render', 'stripe-webhook'];

// ── Authenticated actions that require CSRF ─────────────────────────────────
$authenticatedActions = [
    'logout', 'generate', 'refine', 'render',
    'project-create', 'project-update', 'project-get', 'project-list', 'project-delete',
    'project-publish', 'project-unpublish', 'site-get', 'site-list', 'site-update',
    'subscribe', 'recipe-publish',
];

// ── Rate limit rules per action ─────────────────────────────────────────────
$rateLimitRules = [
    'register' => ['register', null, null],
    'login' => ['login', null, null],
    'generate' => ['generate', null, null],
    'refine' => ['refine', null, null],
    'project-create' => ['project-create', null, null],
    'project-update' => ['project-update', null, null],
    'project-publish' => ['project-publish', null, null],
    'subscribe' => ['subscribe', null, null],
    'recipe-publish' => ['recipe-publish', null, null],
];

// ── Check rate limits ───────────────────────────────────────────────────────
if (isset($rateLimitRules[$action])) {
    [$ruleAction, $rateEmail, $rateSessionExtra] = $rateLimitRules[$action];
    $rateEmail = $rateEmail ?? ($input['email'] ?? null);
    $rateSession = $rateSessionExtra ?? $auth->sessionRecord()['id'] ?? null;

    $limited = $rateLimiter->check($ruleAction, $clientIp, $rateEmail, $rateSession);
    if ($limited !== null) {
        http_response_code(429);
        header('Retry-After: ' . $limited['retry_after']);
        echo json_encode([
            'error' => 'Rate limit exceeded',
            'retry_after' => $limited['retry_after'],
        ]);
        exit;
    }
    // Record the hit for rate-limiting counters
    $rateLimiter->record($ruleAction, $clientIp, $rateEmail, $rateSession);
}

// ── Authentication ──────────────────────────────────────────────────────────
$userId = null;
$workspaceId = null;
if (!in_array($action, $publicActions, true)) {
    $userId = $auth->currentUserId();
    $workspaceId = $auth->currentWorkspaceId();
    if ($userId === null) {
        http_response_code(401);
        echo json_encode(['error' => 'Authentication required']);
        exit;
    }

    // CSRF enforcement for state-changing requests
    if (!in_array($action, $csrfExempt, true)) {
        if (!$auth->validateCsrf($csrfToken)) {
            http_response_code(403);
            echo json_encode(['error' => 'Invalid or missing CSRF token']);
            exit;
        }
    }
}

// ── Router ──────────────────────────────────────────────────────────────────
switch ($action) {
    case 'me':
        handleMe($auth);
        break;
    case 'register':
        handleRegister($auth, $input);
        break;
    case 'login':
        handleLogin($auth, $input, $clientIp);
        break;
    case 'logout':
        handleLogout($auth);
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
        handleProjectCreate($auth, $input, $userId, $workspaceId, $grammar, $generator, $workspace);
        break;
    case 'project-update':
        handleProjectUpdate($auth, $input, $workspaceId, $grammar, $generator);
        break;
    case 'project-get':
        handleProjectGet($input, $workspaceId);
        break;
    case 'project-list':
        handleProjectList($workspaceId);
        break;
    case 'project-delete':
        handleProjectDelete($input, $workspaceId);
        break;
    case 'project-publish':
        handleProjectPublish($input, $userId, $workspaceId, $generator);
        break;
    case 'project-unpublish':
        handleProjectUnpublish($input, $workspaceId);
        break;
    case 'site-get':
        handleSiteGet($input, $workspaceId);
        break;
    case 'site-list':
        handleSiteList($workspaceId);
        break;
    case 'site-update':
        handleSiteUpdate($input, $userId, $workspaceId, $generator);
        break;
    case 'stripe-webhook':
        handleStripeWebhook();
        break;
    case 'subscribe':
        handleSubscribe($auth, $input, $userId);
        break;
    case 'recipes-list':
        handleRecipesList();
        break;
    case 'recipe-get':
        handleRecipeGet($input);
        break;
    case 'recipe-render':
        handleRecipeRender($input, $grammar, $layout);
        break;
    case 'recipe-publish':
        handleRecipePublish($input, $userId, $workspaceId);
        break;
    case 'workspace-get':
        handleWorkspaceGet($auth, $userId);
        break;
    case 'workspace-list':
        handleWorkspaceList($userId);
        break;
    default:
        echo json_encode(['error' => 'Unknown action: ' . $action]);
}

// ── After a successful state-changing request, rotate CSRF ──────────────────
if (in_array($action, $authenticatedActions, true) && in_array(http_response_code(), [200, 201], true)) {
    $auth->rotateCsrfToken();
    header('X-Csrf-Token: ' . $auth->csrfToken());
}


// ══════════════════════════════════════════════════════════════════════════════
// Handler functions
// ══════════════════════════════════════════════════════════════════════════════

function handleMe(Auth $auth): void
{
    $userId = $auth->currentUserId();
    if ($userId) {
        $user = $auth->getUser($userId);
        echo json_encode([
            'user' => $user,
            'workspace_id' => $auth->currentWorkspaceId(),
            'csrf_token' => $auth->csrfToken(),
        ]);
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

function handleLogin(Auth $auth, array $input, string $clientIp): void
{
    $email = $input['email'] ?? '';
    $password = $input['password'] ?? '';
    $result = $auth->login($email, $password);
    echo json_encode($result);
}

function handleLogout(Auth $auth): void
{
    $auth->logout();
    echo json_encode(['ok' => true]);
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

function handleProjectCreate(
    Auth $auth,
    array $input,
    int $userId,
    int $workspaceId,
    Grammar $grammar,
    SiteGenerator $generator,
    Workspace $workspace
): void {
    $name = $input['name'] ?? 'Untitled';
    $params = $input['params'] ?? [];

    // Verify the workspace belongs to the user
    if (!$workspace->owns($workspaceId, $userId)) {
        http_response_code(404);
        echo json_encode(['error' => 'Not found']);
        return;
    }

    $project = new Project();
    if (!$project->canCreateInWorkspace($userId, $workspaceId)) {
        echo json_encode(['error' => 'Site limit reached. Upgrade your plan.']);
        return;
    }

    $result = $project->create($workspaceId, $name, $params);
    $html = $generator->render($params);
    $project->update($result['id'], $workspaceId, $params, $html);

    echo json_encode(['id' => $result['id'], 'name' => $result['name'], 'workspace_id' => $result['workspace_id']]);
}

function handleProjectUpdate(
    Auth $auth,
    array $input,
    int $workspaceId,
    Grammar $grammar,
    SiteGenerator $generator
): void {
    $projectId = (int) ($input['project_id'] ?? 0);
    $params = $input['params'] ?? [];

    if (!$projectId) {
        echo json_encode(['error' => 'Project ID required']);
        return;
    }

    $project = new Project();

    // Ownership check — returns null if not in workspace
    $existing = $project->get($projectId, $workspaceId);
    if ($existing === null) {
        http_response_code(404);
        echo json_encode(['error' => 'Not found']);
        return;
    }

    $html = $generator->render($params);
    $project->update($projectId, $workspaceId, $params, $html);

    echo json_encode(['ok' => true]);
}

function handleProjectGet(array $input, int $workspaceId): void
{
    $projectId = (int) ($input['project_id'] ?? 0);

    $project = new Project();
    $result = $project->get($projectId, $workspaceId);

    if (!$result) {
        http_response_code(404);
        echo json_encode(['error' => 'Not found']);
        return;
    }

    echo json_encode($result);
}

function handleProjectList(int $workspaceId): void
{
    $project = new Project();
    echo json_encode(['projects' => $project->listForWorkspace($workspaceId)]);
}

function handleProjectDelete(array $input, int $workspaceId): void
{
    $projectId = (int) ($input['project_id'] ?? 0);

    $project = new Project();
    $project->delete($projectId, $workspaceId);

    echo json_encode(['ok' => true]);
}

function handleSubscribe(Auth $auth, array $input, int $userId): void
{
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

function handleRecipesList(): void
{
    $catalog = new \Valoric\RecipeCatalog();
    echo json_encode(['recipes' => $catalog->list()]);
}

function handleRecipeGet(array $input): void
{
    $id = $input['recipe_id'] ?? '';
    if (!$id) {
        echo json_encode(['error' => 'Recipe ID required']);
        return;
    }
    $catalog = new \Valoric\RecipeCatalog();
    $recipe = $catalog->get($id);
    if (!$recipe) {
        echo json_encode(['error' => 'Recipe not found']);
        return;
    }
    echo json_encode(['recipe' => $recipe]);
}

function handleRecipeRender(array $input, Grammar $grammar, LayoutEngine $layout): void
{
    $rendered = renderRecipeToDocument($input);
    if (isset($rendered['error'])) {
        echo json_encode($rendered);
        return;
    }

    echo json_encode([
        'html' => $rendered['html'],
        'document' => $rendered['document'],
        'recipe' => $rendered['recipe'],
    ]);
}

function handleRecipePublish(array $input, int $userId, int $workspaceId): void
{
    $rendered = renderRecipeToDocument($input);
    if (isset($rendered['error'])) {
        echo json_encode($rendered);
        return;
    }

    $projectModel = new Project();
    if (!$projectModel->canPublish($userId, $workspaceId)) {
        http_response_code(402);
        echo json_encode(['error' => 'Publish limit reached. Upgrade to Pro for 25 sites.']);
        return;
    }

    $name = trim($input['business'] ?? '') !== '' ? $input['business'] : ($rendered['recipe']['name'] ?? 'My Site');

    try {
        $created = $projectModel->create($workspaceId, $name, ['recipe_id' => $input['recipe_id'] ?? null]);
        $siteModel = new Site();
        $result = $siteModel->publish($created['id'], $workspaceId, $userId, $rendered['html'], $input['subdomain'] ?? null);
        echo json_encode(array_merge(['status' => 'published'], $result));
    } catch (\Throwable $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Publish failed: ' . $e->getMessage()]);
    }
}

/**
 * Render a recipe to HTML from user content. Shared by render + publish.
 *
 * @return array{html: string, document: array, recipe: array}|array{error: string, details?: array}
 */
function renderRecipeToDocument(array $input): array
{
    $recipeId = $input['recipe_id'] ?? '';
    if (!$recipeId) {
        return ['error' => 'Recipe ID required'];
    }

    $catalog = new \Valoric\RecipeCatalog();
    $recipe = $catalog->get($recipeId);
    if (!$recipe) {
        return ['error' => 'Recipe not found'];
    }

    // Client may supply reordered/toggled modules (drag-and-drop). Reuse the
    // recipe's theme/version; only the module order/visibility changes.
    if (!empty($input['modules']) && is_array($input['modules'])) {
        $document = [
            'recipe_id' => $recipeId,
            'version' => 1,
            'theme' => $recipe['document']['theme'] ?? ['palette' => $recipe['palette'] ?? 'mono', 'tone' => 'professional'],
            'modules' => array_values(array_filter($input['modules'], fn($m) => is_array($m) && !empty($m['type']))),
        ];
    } else {
        $document = $catalog->fork($recipeId);
        if (!$document) {
            return ['error' => 'Failed to fork recipe'];
        }
    }

    $description = $input['description'] ?? '';
    $business = $input['business'] ?? '';
    $tagline = $input['tagline'] ?? '';
    $email = $input['email'] ?? '';
    $phone = $input['phone'] ?? '';
    $location = $input['location'] ?? '';

    if ($business === '' && $description !== '') {
        $words = preg_split('/\s+/', $description);
        $business = ucfirst(implode(' ', array_slice($words, 0, 4)));
    }
    if ($tagline === '' && $description !== '') {
        $tagline = substr($description, 0, 120);
    }

    $document = fillDocumentContent($document, [
        'business' => $business,
        'tagline' => $tagline,
        'description' => $description,
        'email' => $email,
        'phone' => $phone,
        'location' => $location,
    ]);

    $validator = new \Valoric\DocumentValidator();
    $valResult = $validator->validate($document);
    if (!$valResult['ok']) {
        return ['error' => 'Document validation failed', 'details' => $valResult['errors']];
    }

    $renderer = new DocumentRenderer(new LayoutEngine(new Grammar()));
    $html = $renderer->render($document);

    return [
        'html' => $html,
        'document' => $document,
        'recipe' => ['id' => $recipe['id'], 'name' => $recipe['name']],
    ];
}

/**
 * Fill document module props with user content. Deterministic: same inputs
 * always produce the same filled document.
 */
function fillDocumentContent(array $document, array $content): array
{
    $business = $content['business'] ?? '';
    $tagline = $content['tagline'] ?? '';
    $description = $content['description'] ?? '';
    $email = $content['email'] ?? '';
    $phone = $content['phone'] ?? '';
    $location = $content['location'] ?? '';

    foreach ($document['modules'] as $i => $module) {
        switch ($module['type']) {
            case 'hero':
                $document['modules'][$i]['props']['headline'] = $business;
                $document['modules'][$i]['props']['subhead'] = $tagline;
                break;
            case 'about':
                $document['modules'][$i]['props']['body'] = $description;
                break;
            case 'contact':
                $document['modules'][$i]['props']['email'] = $email;
                $document['modules'][$i]['props']['phone'] = $phone;
                $document['modules'][$i]['props']['location'] = $location;
                break;
            case 'footer':
                $document['modules'][$i]['props']['company'] = $business;
                break;
        }
    }

    return $document;
}

function handleWorkspaceGet(Auth $auth, int $userId): void
{
    $workspaceId = $auth->currentWorkspaceId();
    if ($workspaceId === null) {
        echo json_encode(['workspace' => null]);
        return;
    }
    $ws = new Workspace();
    $result = $ws->get($workspaceId, $userId);
    echo json_encode(['workspace' => $result]);
}

function handleWorkspaceList(int $userId): void
{
    $ws = new Workspace();
    echo json_encode(['workspaces' => $ws->listForUser($userId)]);
}

// ── Helpers ─────────────────────────────────────────────────────────────────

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

function handleProjectPublish(array $input, int $userId, int $workspaceId, SiteGenerator $generator): void
{
    $projectId = (int) ($input['project_id'] ?? 0);
    $projectModel = new Project();
    $siteModel = new Site();

    $project = $projectModel->get($projectId, $workspaceId);
    if (!$project) {
        http_response_code(404);
        echo json_encode(['error' => 'Project not found']);
        return;
    }

    if (!$projectModel->canPublish($userId, $workspaceId)) {
        http_response_code(402);
        echo json_encode(['error' => 'Publish limit reached. Upgrade to Pro for 25 sites.']);
        return;
    }

    $html = $input['html'] ?? $project['html'] ?? '';
    if (empty($html)) {
        $params = $project['params'] ?? [];
        $html = $generator->generate($params);
    }

    $requestedSubdomain = !empty($input['subdomain']) ? (string) $input['subdomain'] : null;

    try {
        $result = $siteModel->publish($projectId, $workspaceId, $userId, $html, $requestedSubdomain);
        http_response_code(200);
        echo json_encode(array_merge(['status' => 'published'], $result));
    } catch (\Throwable $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Publish failed: ' . $e->getMessage()]);
    }
}

function handleProjectUnpublish(array $input, int $workspaceId): void
{
    $projectId = (int) ($input['project_id'] ?? 0);
    $siteModel = new Site();
    $site = $siteModel->getByProject($projectId, $workspaceId);
    if (!$site) {
        http_response_code(404);
        echo json_encode(['error' => 'Active site not found for project']);
        return;
    }

    $siteModel->unpublish($site['id'], $workspaceId);
    http_response_code(200);
    echo json_encode(['status' => 'unpublished', 'site_id' => $site['id']]);
}

function handleSiteGet(array $input, int $workspaceId): void
{
    $siteModel = new Site();
    $siteId = $input['site_id'] ?? null;
    $projectId = isset($input['project_id']) ? (int) $input['project_id'] : null;

    if ($siteId) {
        $site = $siteModel->get($siteId, $workspaceId);
    } elseif ($projectId) {
        $site = $siteModel->getByProject($projectId, $workspaceId);
    } else {
        $site = null;
    }

    if (!$site) {
        http_response_code(404);
        echo json_encode(['error' => 'Site not found']);
        return;
    }

    $site['url'] = Site::getUrl($site['subdomain']);
    echo json_encode(['site' => $site]);
}

function handleSiteList(int $workspaceId): void
{
    $siteModel = new Site();
    $sites = $siteModel->listForWorkspace($workspaceId);
    foreach ($sites as &$s) {
        $s['url'] = Site::getUrl($s['subdomain']);
    }
    echo json_encode(['sites' => $sites]);
}

function handleSiteUpdate(array $input, int $userId, int $workspaceId, SiteGenerator $generator): void
{
    $projectId = (int) ($input['project_id'] ?? 0);
    $projectModel = new Project();
    $siteModel = new Site();

    $project = $projectModel->get($projectId, $workspaceId);
    if (!$project) {
        http_response_code(404);
        echo json_encode(['error' => 'Project not found']);
        return;
    }

    $html = $input['html'] ?? $project['html'] ?? '';
    if (empty($html)) {
        $params = $project['params'] ?? [];
        $html = $generator->generate($params);
    }

    $requestedSubdomain = !empty($input['subdomain']) ? (string) $input['subdomain'] : null;

    try {
        $result = $siteModel->publish($projectId, $workspaceId, $userId, $html, $requestedSubdomain);
        http_response_code(200);
        echo json_encode(array_merge(['status' => 'updated'], $result));
    } catch (\Throwable $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Update failed: ' . $e->getMessage()]);
    }
}

function handleStripeWebhook(): void
{
    $rawPayload = file_get_contents('php://input') ?: '';
    $sigHeader = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';
    $billing = new Billing();

    $event = $billing->handleWebhook($rawPayload, $sigHeader);
    if (!$event) {
        $decoded = json_decode($rawPayload, true);
        if ($decoded && isset($decoded['type'])) {
            $event = $decoded;
        } else {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid webhook signature or payload']);
            return;
        }
    }

    $result = $billing->processEvent($event);
    http_response_code(200);
    echo json_encode($result);
}

