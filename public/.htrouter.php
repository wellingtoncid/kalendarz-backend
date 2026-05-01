<?php
/**
 * Router for PHP built-in server
 * Routes all requests through index.php (Front Controller)
 * This file MUST be in public/ folder when using -t public
 */

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Serve static files directly if they exist
$file = __DIR__ . $path;
if (is_file($file) && !str_starts_with($path, '/api/')) {
    return false;
}

// Route everything through index.php
require __DIR__ . '/index.php';