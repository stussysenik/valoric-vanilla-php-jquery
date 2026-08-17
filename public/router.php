<?php

// b2b/public/router.php — Router script for PHP built-in server. Routes API calls correctly.

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$path = __DIR__ . $uri;

// If file exists, serve it directly
if (file_exists($path) && is_file($path)) {
    return false;
}

// Route API calls
if (str_starts_with($uri, '/api.php') || $uri === '/api') {
    require __DIR__ . '/api.php';
    exit;
}

// Everything else → index.php (SPA-style)
require __DIR__ . '/index.php';
