<?php
require_once __DIR__ . '/helpers.php';
$siteTitle = getSetting('site_title', 'TaskMaster');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($pageTitle ?? $siteTitle); ?></title>
    <link rel="stylesheet" href="<?php echo APP_URL; ?>/assets/css/style.css">
</head>
<body>
    <nav class="appbar">
        <div class="appbar-container">
            <a href="<?php echo APP_URL; ?>" class="appbar-brand">
                <?php echo e($siteTitle); ?>
            </a>
            <div class="appbar-nav">
                <?php if (isLoggedIn()): ?>
                    <a href="<?php echo APP_URL; ?>/dashboard.php">Dashboard</a>
                    <a href="<?php echo APP_URL; ?>/todos.php">My Todos</a>
                    <?php if (isAdmin()): ?>
                        <a href="<?php echo APP_URL; ?>/admin/" class="btn-admin">Admin Panel</a>
                    <?php endif; ?>
                    <span style="color: rgba(255,255,255,0.7);">Hi, <?php echo e($_SESSION['username']); ?></span>
                    <a href="<?php echo APP_URL; ?>/logout.php" class="btn-logout">Logout</a>
                <?php else: ?>
                    <a href="<?php echo APP_URL; ?>/login.php">Login</a>
                    <a href="<?php echo APP_URL; ?>/register.php">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>
    <main class="main-content">
        <?php echo flashMessage(); ?>
