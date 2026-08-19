<?php

// b2b/public/router.php — Router script for PHP built-in server. Routes API calls correctly.

// Runtime assertions — fail fast if the environment is misconfigured.
assert(is_string($_SERVER['SCRIPT_FILENAME']));
assert(is_string($_SERVER['REQUEST_URI']));
assert(is_string(__DIR__));

// Validate URI: reject malformed paths (trailing dots, null bytes, empty).
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($uri === null || $uri === '' || str_contains($uri, "\0") || preg_match('/\.+$/', basename($uri))) {
    http_response_code(400);
    exit('Malformed request URI');
}

$path = __DIR__ . $uri;

// Never serve the router script itself — always route through front controller.
if (realpath($path) === realpath(__FILE__)) {
    require __DIR__ . '/index.php';
    exit;
}

// If a real static file exists, serve it directly.
if (file_exists($path) && is_file($path) && realpath($path) !== realpath(__FILE__)) {
    return false;
}

// Route API calls.
if (str_starts_with($uri, '/api.php') || $uri === '/api') {
    require __DIR__ . '/api.php';
    exit;
}

// Check for direct /sites/{subdomain} path
if (preg_match('#^/sites/([a-z0-9-]+)(/.*)?$#i', $uri, $matches)) {
    $subdomain = strtolower($matches[1]);
    $sitesEnv = getenv('SITES_PATH');
    $sitesBase = ($sitesEnv !== false && $sitesEnv !== '') ? rtrim($sitesEnv, '/') : __DIR__ . '/sites';
    $siteDir = $sitesBase . '/' . $subdomain;
    $filePath = $siteDir . ($matches[2] ?? '/index.html');
    if ($matches[2] === '' || $matches[2] === '/') {
        $filePath = $siteDir . '/index.html';
    }

    if (file_exists($filePath) && is_file($filePath)) {
        $ext = pathinfo($filePath, PATHINFO_EXTENSION);
        $mime = match ($ext) {
            'html' => 'text/html; charset=utf-8',
            'css' => 'text/css; charset=utf-8',
            'js' => 'application/javascript; charset=utf-8',
            'json' => 'application/json',
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            'svg' => 'image/svg+xml',
            default => 'text/plain',
        };
        header("Content-Type: {$mime}");
        header("Content-Security-Policy: default-src 'self'; img-src 'self' data: https:; style-src 'self' 'unsafe-inline'; script-src 'self'");
        readfile($filePath);
        exit;
    }

    http_response_code(404);
    echo '<!DOCTYPE html><html><head><title>404 - Site Not Found</title></head><body style="font-family:system-ui,sans-serif;padding:2rem;text-align:center;"><h1>404</h1><p>Site not found or published yet.</p></body></html>';
    exit;
}

// Subdomain Host resolution (e.g., custom.valoric.io or custom.localhost)
$host = strtolower($_SERVER['HTTP_HOST'] ?? '');
$host = explode(':', $host)[0]; // strip port

$appDomain = getenv('APP_DOMAIN') ?: 'valoric.io';
$baseDomains = array_unique([
    $appDomain, 'www.' . $appDomain,
    'valoric.io', 'www.valoric.io',
    'localhost', '127.0.0.1', '0.0.0.0',
]);
if (!in_array($host, $baseDomains, true)) {
    // Check if it's a subdomain of valoric.io / localhost / platform.com
    $parts = explode('.', $host);
    if (count($parts) >= 2) {
        $sub = $parts[0];
        $siteDir = __DIR__ . '/sites/' . $sub;
        $siteFile = $siteDir . ($uri === '/' ? '/index.html' : $uri);
        if (file_exists($siteFile) && is_file($siteFile)) {
            $ext = pathinfo($siteFile, PATHINFO_EXTENSION);
            $mime = match ($ext) {
                'html' => 'text/html; charset=utf-8',
                'css' => 'text/css; charset=utf-8',
                'js' => 'application/javascript; charset=utf-8',
                'json' => 'application/json',
                'png' => 'image/png',
                'jpg', 'jpeg' => 'image/jpeg',
                'svg' => 'image/svg+xml',
                default => 'text/plain',
            };
            header("Content-Type: {$mime}");
            header("Content-Security-Policy: default-src 'self'; img-src 'self' data: https:; style-src 'self' 'unsafe-inline'; script-src 'self'");
            readfile($siteFile);
            exit;
        } elseif (file_exists($siteDir . '/index.html')) {
            // SPA fallback
            header("Content-Type: text/html; charset=utf-8");
            header("Content-Security-Policy: default-src 'self'; img-src 'self' data: https:; style-src 'self' 'unsafe-inline'; script-src 'self'");
            readfile($siteDir . '/index.html');
            exit;
        } else {
            http_response_code(404);
            echo '<!DOCTYPE html><html><head><title>404 - Site Not Found</title></head><body style="font-family:system-ui,sans-serif;padding:2rem;text-align:center;"><h1>404</h1><p>Hosted site not found.</p></body></html>';
            exit;
        }
    }
}

// Everything else → index.php (SPA-style).
require __DIR__ . '/index.php';
