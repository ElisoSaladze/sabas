<?php
require_once __DIR__ . '/../includes/helpers.php';
requireLogin();
requireAdmin();

$db = getDB();

// Get statistics
$stmt = $db->query("SELECT COUNT(*) as count FROM users");
$totalUsers = $stmt->fetch()['count'];

$stmt = $db->query("SELECT COUNT(*) as count FROM users WHERE role = 'admin'");
$adminUsers = $stmt->fetch()['count'];

$stmt = $db->query("SELECT COUNT(*) as count FROM todos");
$totalTodos = $stmt->fetch()['count'];

$stmt = $db->query("SELECT COUNT(*) as count FROM todos WHERE status = 'completed'");
$completedTodos = $stmt->fetch()['count'];

// Recent users
$stmt = $db->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 5");
$recentUsers = $stmt->fetchAll();

$pageTitle = 'Admin Dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($pageTitle); ?> - <?php echo e(getSetting('site_title')); ?></title>
    <link rel="stylesheet" href="<?php echo APP_URL; ?>/assets/css/style.css">
</head>
<body>
    <nav class="appbar">
        <div class="appbar-container">
            <a href="<?php echo APP_URL; ?>/admin/" class="appbar-brand">Admin Panel</a>
            <div class="appbar-nav">
                <a href="<?php echo APP_URL; ?>/">View Site</a>
                <a href="<?php echo APP_URL; ?>/logout.php" class="btn-logout">Logout</a>
            </div>
        </div>
    </nav>

    <div class="admin-layout">
        <aside class="admin-sidebar">
            <a href="<?php echo APP_URL; ?>/admin/" class="active">Dashboard</a>
            <a href="<?php echo APP_URL; ?>/admin/users.php">Manage Users</a>
            <a href="<?php echo APP_URL; ?>/admin/todos.php">Manage Todos</a>
            <a href="<?php echo APP_URL; ?>/admin/settings.php">Site Settings</a>
        </aside>

        <main class="admin-content">
            <h1 style="margin-bottom: 30px;">Admin Dashboard</h1>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $totalUsers; ?></div>
                    <div class="stat-label">Total Users</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" style="color: #fca5a5;"><?php echo $adminUsers; ?></div>
                    <div class="stat-label">Admin Users</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" style="color: #a5b4fc;"><?php echo $totalTodos; ?></div>
                    <div class="stat-label">Total Tasks</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" style="color: #86efac;"><?php echo $completedTodos; ?></div>
                    <div class="stat-label">Completed Tasks</div>
                </div>
            </div>

            <div class="card">
                <div class="card-header flex-between">
                    <h2 class="card-title">Recent Users</h2>
                    <a href="<?php echo APP_URL; ?>/admin/users.php" class="btn btn-sm btn-primary">View All</a>
                </div>

                <table class="table">
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Joined</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentUsers as $user): ?>
                        <tr>
                            <td><?php echo e($user['username']); ?></td>
                            <td><?php echo e($user['email']); ?></td>
                            <td><span class="badge badge-<?php echo $user['role']; ?>"><?php echo ucfirst($user['role']); ?></span></td>
                            <td><span class="badge badge-<?php echo $user['status']; ?>"><?php echo ucfirst($user['status']); ?></span></td>
                            <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</body>
</html>
