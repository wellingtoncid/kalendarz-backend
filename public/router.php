<?php
/**
 * Router for PHP built-in server
 * Routes all requests through index.php (Front Controller)
 */

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Serve static files directly
$file = __DIR__ . $path;
if (is_file($file) && !str_starts_with($path, '/api/')) {
    return false;
}

// Route everything through index.php
require __DIR__ . '/index.php';