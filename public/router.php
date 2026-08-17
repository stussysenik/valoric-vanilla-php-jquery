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

// Everything else → index.php (SPA-style).
require __DIR__ . '/index.php';
