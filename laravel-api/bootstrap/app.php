<?php

// Start output buffering to prevent stray output
ob_start();

// Load environment variables
$envFile = __DIR__ . '/../.env';
if (file_exists($envFile)) {
    $env = array_filter(array_map('trim', file($envFile)));
    foreach ($env as $line) {
        if (strpos($line, '=') && strpos($line, '#') !== 0) {
            [$key, $value] = explode('=', $line, 2);
            $_ENV[trim($key)] = trim($value);
            putenv(trim($key) . '=' . trim($value));
        }
    }
}

// Set error reporting
error_reporting(E_ALL);
ini_set('display_errors', getenv('APP_DEBUG') ? '1' : '0');

// CORS headers
header('X-API-Version: 2.0');
header('X-Framework: Laravel-API');
header('Access-Control-Max-Age: 3600');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS, PATCH');
header('Access-Control-Allow-Credentials: true');
header('Content-Type: application/json; charset=utf-8');

// Handle preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Autoloader
spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $baseDir = __DIR__ . '/../';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relative_class = substr($class, $len);
    $file = $baseDir . 'app/' . str_replace('\\', '/', $relative_class) . '.php';

    if (file_exists($file)) {
        require $file;
    } else {
        error_log("Autoloader: File not found: $file for class $class");
    }
});

// Manually load core classes
require __DIR__ . '/../app/Response.php';
require __DIR__ . '/../app/Database.php';

// Initialize database connection
try {
    \App\Database::getInstance();
} catch (\Exception $e) {
    \App\Response::error('Database connection failed: ' . $e->getMessage(), 500);
}

// Initialize and dispatch router
$router = require __DIR__ . '/../routes/api.php';
$router();
