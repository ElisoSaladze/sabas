<?php
/**
 * Application Entry Point
 */

// Load configuration
require_once __DIR__ . '/../config/config.php';

// Autoload classes
spl_autoload_register(function ($class) {
    $file = __DIR__ . '/../src/' . str_replace('\\', '/', $class) . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

// Simple routing
$page = $_GET['page'] ?? 'home';

// Load the appropriate view
$viewFile = __DIR__ . '/../views/' . $page . '.php';
if (file_exists($viewFile)) {
    require_once $viewFile;
} else {
    http_response_code(404);
    require_once __DIR__ . '/../views/404.php';
}
