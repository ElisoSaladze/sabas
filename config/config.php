<?php
/**
 * Application Configuration
 */

// Error reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', '1');

// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'todo_app');
define('DB_USER', 'root');
define('DB_PASS', '');

// Application settings
define('APP_NAME', 'TaskMaster');
define('APP_URL', 'http://localhost/sabas');

// Session Configuration
define('SESSION_NAME', 'todo_app_session');

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}
