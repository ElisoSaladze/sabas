<?php
require_once __DIR__ . '/includes/helpers.php';

$welcomeMessage = getSetting('welcome_message', 'Welcome to TaskMaster!');
$siteDescription = getSetting('site_description', 'Manage your tasks efficiently');

$pageTitle = getSetting('site_title');
include __DIR__ . '/includes/header.php';
?>

<div class="text-center" style="padding: 60px 20px;">
    <h1 style="font-size: 3rem; color: #ffffff; margin-bottom: 20px;">
        <?php echo e(getSetting('site_title', 'TaskMaster')); ?>
    </h1>
    <p style="font-size: 1.25rem; color: #b0b0b0; max-width: 600px; margin: 0 auto 30px;">
        <?php echo e($welcomeMessage); ?>
    </p>
    <p style="color: #888; max-width: 600px; margin: 0 auto 40px;">
        <?php echo e($siteDescription); ?>
    </p>

    <?php if (!isLoggedIn()): ?>
        <div style="display: flex; gap: 15px; justify-content: center;">
            <a href="<?php echo APP_URL; ?>/register.php" class="btn btn-primary">Get Started</a>
            <a href="<?php echo APP_URL; ?>/login.php" class="btn btn-secondary">Login</a>
        </div>
    <?php else: ?>
        <a href="<?php echo APP_URL; ?>/dashboard.php" class="btn btn-primary">Go to Dashboard</a>
    <?php endif; ?>
</div>

<div style="max-width: 900px; margin: 0 auto;">
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 30px;">
        <div class="card text-center">
            <h3 style="color: #ffffff; margin-bottom: 15px;">Organize Tasks</h3>
            <p style="color: #888;">Create, manage, and track your to-dos with ease. Set priorities and due dates.</p>
        </div>
        <div class="card text-center">
            <h3 style="color: #ffffff; margin-bottom: 15px;">Stay Productive</h3>
            <p style="color: #888;">Keep track of your progress and never miss a deadline again.</p>
        </div>
        <div class="card text-center">
            <h3 style="color: #ffffff; margin-bottom: 15px;">Simple & Clean</h3>
            <p style="color: #888;">A distraction-free interface that helps you focus on what matters.</p>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
