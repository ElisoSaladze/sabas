<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

$auth = new Auth();
$auth->logout();

redirect(APP_URL . '/login.php', 'You have been logged out.', 'success');
