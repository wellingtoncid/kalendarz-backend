<?php
/**
 * Router for PHP built-in server
 * Routes all requests through public/index.php (Front Controller)
 * This ensures all requests go through the proper CORS and routing logic
 */

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Serve static files (images, CSS, JS) directly from public/
$file = __DIR__ . '/public' . $path;
if (is_file($file) && !str_starts_with($path, '/api/')) {
    return false;
}

// Route everything else through index.php
require __DIR__ . '/public/index.php';