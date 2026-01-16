<?php
require_once __DIR__ . '/includes/helpers.php';
requireLogin();

$db = getDB();
$userId = $_SESSION['user_id'];

// Get todo statistics
$stats = [];
$stmt = $db->prepare("SELECT status, COUNT(*) as count FROM todos WHERE user_id = ? GROUP BY status");
$stmt->execute([$userId]);
$results = $stmt->fetchAll();
foreach ($results as $row) {
    $stats[$row['status']] = $row['count'];
}

$totalTodos = array_sum($stats);
$pendingTodos = $stats['pending'] ?? 0;
$inProgressTodos = $stats['in_progress'] ?? 0;
$completedTodos = $stats['completed'] ?? 0;

// Get recent todos
$stmt = $db->prepare("SELECT * FROM todos WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
$stmt->execute([$userId]);
$recentTodos = $stmt->fetchAll();

// Get upcoming due todos
$stmt = $db->prepare("SELECT * FROM todos WHERE user_id = ? AND due_date >= CURDATE() AND status != 'completed' ORDER BY due_date ASC LIMIT 5");
$stmt->execute([$userId]);
$upcomingTodos = $stmt->fetchAll();

$pageTitle = 'Dashboard - ' . getSetting('site_title');
include __DIR__ . '/includes/header.php';
?>

<h1 style="margin-bottom: 30px;">Dashboard</h1>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-number"><?php echo $totalTodos; ?></div>
        <div class="stat-label">Total Tasks</div>
    </div>
    <div class="stat-card">
        <div class="stat-number" style="color: #a5b4fc;"><?php echo $pendingTodos; ?></div>
        <div class="stat-label">Pending</div>
    </div>
    <div class="stat-card">
        <div class="stat-number" style="color: #fcd34d;"><?php echo $inProgressTodos; ?></div>
        <div class="stat-label">In Progress</div>
    </div>
    <div class="stat-card">
        <div class="stat-number" style="color: #86efac;"><?php echo $completedTodos; ?></div>
        <div class="stat-label">Completed</div>
    </div>
</div>

<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 30px;">
    <div class="card">
        <div class="card-header flex-between">
            <h2 class="card-title">Recent Tasks</h2>
            <a href="<?php echo APP_URL; ?>/todos.php" class="btn btn-sm btn-primary">View All</a>
        </div>

        <?php if (empty($recentTodos)): ?>
            <p style="color: #888; text-align: center; padding: 20px;">No tasks yet. <a href="<?php echo APP_URL; ?>/todos.php">Create your first task!</a></p>
        <?php else: ?>
            <ul class="todo-list">
                <?php foreach ($recentTodos as $todo): ?>
                    <li class="todo-item <?php echo $todo['status'] === 'completed' ? 'completed' : ''; ?>">
                        <div class="todo-content">
                            <div class="todo-title"><?php echo e($todo['title']); ?></div>
                            <div class="todo-meta">
                                <span class="badge badge-<?php echo $todo['priority']; ?>"><?php echo ucfirst($todo['priority']); ?></span>
                                <span class="badge badge-<?php echo $todo['status']; ?>"><?php echo ucfirst(str_replace('_', ' ', $todo['status'])); ?></span>
                            </div>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Upcoming Due Dates</h2>
        </div>

        <?php if (empty($upcomingTodos)): ?>
            <p style="color: #888; text-align: center; padding: 20px;">No upcoming deadlines</p>
        <?php else: ?>
            <ul class="todo-list">
                <?php foreach ($upcomingTodos as $todo): ?>
                    <li class="todo-item">
                        <div class="todo-content">
                            <div class="todo-title"><?php echo e($todo['title']); ?></div>
                            <div class="todo-meta">
                                Due: <?php echo date('M j, Y', strtotime($todo['due_date'])); ?>
                            </div>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
