<?php
require_once __DIR__ . '/../includes/helpers.php';
requireLogin();
requireAdmin();

$db = getDB();
$error = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update') {
        $id = (int)$_POST['id'];
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $status = $_POST['status'] ?? 'pending';
        $priority = $_POST['priority'] ?? 'medium';
        $dueDate = $_POST['due_date'] ?? null;

        $stmt = $db->prepare("UPDATE todos SET title = ?, description = ?, status = ?, priority = ?, due_date = ? WHERE id = ?");
        if ($stmt->execute([$title, $description, $status, $priority, $dueDate ?: null, $id])) {
            $redirectUrl = isset($_GET['user']) ? APP_URL . '/admin/todos.php?user=' . $_GET['user'] : APP_URL . '/admin/todos.php';
            redirect($redirectUrl, 'Task updated successfully!', 'success');
        } else {
            $error = 'Failed to update task';
        }
    } elseif ($action === 'delete') {
        $id = (int)$_POST['id'];

        $stmt = $db->prepare("DELETE FROM todos WHERE id = ?");
        if ($stmt->execute([$id])) {
            $redirectUrl = isset($_GET['user']) ? APP_URL . '/admin/todos.php?user=' . $_GET['user'] : APP_URL . '/admin/todos.php';
            redirect($redirectUrl, 'Task deleted successfully!', 'success');
        } else {
            $error = 'Failed to delete task';
        }
    }
}

// Filter by user
$userId = isset($_GET['user']) ? (int)$_GET['user'] : null;
$userName = '';

if ($userId) {
    $stmt = $db->prepare("SELECT username FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    $userName = $user ? $user['username'] : '';

    $stmt = $db->prepare("
        SELECT t.*, u.username
        FROM todos t
        JOIN users u ON t.user_id = u.id
        WHERE t.user_id = ?
        ORDER BY t.created_at DESC
    ");
    $stmt->execute([$userId]);
} else {
    $stmt = $db->query("
        SELECT t.*, u.username
        FROM todos t
        JOIN users u ON t.user_id = u.id
        ORDER BY t.created_at DESC
    ");
}
$todos = $stmt->fetchAll();

// Edit mode
$editTodo = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $stmt = $db->prepare("SELECT * FROM todos WHERE id = ?");
    $stmt->execute([$editId]);
    $editTodo = $stmt->fetch();
}

$pageTitle = $userName ? "Todos by $userName" : 'Manage All Todos';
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
            <a href="<?php echo APP_URL; ?>/admin/">Dashboard</a>
            <a href="<?php echo APP_URL; ?>/admin/users.php">Manage Users</a>
            <a href="<?php echo APP_URL; ?>/admin/todos.php" class="active">Manage Todos</a>
            <a href="<?php echo APP_URL; ?>/admin/settings.php">Site Settings</a>
        </aside>

        <main class="admin-content">
            <div class="flex-between mb-20">
                <h1><?php echo e($pageTitle); ?></h1>
                <?php if ($userId): ?>
                    <a href="<?php echo APP_URL; ?>/admin/todos.php" class="btn btn-secondary">View All Todos</a>
                <?php endif; ?>
            </div>

            <?php echo flashMessage(); ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo e($error); ?></div>
            <?php endif; ?>

            <div class="card">
                <?php if (empty($todos)): ?>
                    <p style="text-align: center; color: #888; padding: 40px;">No tasks found</p>
                <?php else: ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>User</th>
                            <th>Title</th>
                            <th>Status</th>
                            <th>Priority</th>
                            <th>Due Date</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($todos as $todo): ?>
                        <tr>
                            <td><?php echo $todo['id']; ?></td>
                            <td>
                                <a href="?user=<?php echo $todo['user_id']; ?>"><?php echo e($todo['username']); ?></a>
                            </td>
                            <td><?php echo e($todo['title']); ?></td>
                            <td><span class="badge badge-<?php echo $todo['status']; ?>"><?php echo ucfirst(str_replace('_', ' ', $todo['status'])); ?></span></td>
                            <td><span class="badge badge-<?php echo $todo['priority']; ?>"><?php echo ucfirst($todo['priority']); ?></span></td>
                            <td><?php echo $todo['due_date'] ? date('M j, Y', strtotime($todo['due_date'])) : '-'; ?></td>
                            <td><?php echo date('M j, Y', strtotime($todo['created_at'])); ?></td>
                            <td>
                                <a href="?edit=<?php echo $todo['id']; ?><?php echo $userId ? '&user=' . $userId : ''; ?>" class="btn btn-sm btn-secondary">Edit</a>
                                <form method="POST" style="display: inline;" onsubmit="return confirmDelete('Delete this task?')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $todo['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>

            <!-- Edit Modal -->
            <?php if ($editTodo): ?>
            <div id="editModal" class="modal active">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2>Edit Task</h2>
                        <a href="<?php echo APP_URL; ?>/admin/todos.php<?php echo $userId ? '?user=' . $userId : ''; ?>" class="modal-close">&times;</a>
                    </div>
                    <form method="POST">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="id" value="<?php echo $editTodo['id']; ?>">

                        <div class="form-group">
                            <label for="title">Title</label>
                            <input type="text" id="title" name="title" class="form-control" value="<?php echo e($editTodo['title']); ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="description">Description</label>
                            <textarea id="description" name="description" class="form-control"><?php echo e($editTodo['description']); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label for="status">Status</label>
                            <select id="status" name="status" class="form-control">
                                <option value="pending" <?php echo $editTodo['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="in_progress" <?php echo $editTodo['status'] === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                                <option value="completed" <?php echo $editTodo['status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="priority">Priority</label>
                            <select id="priority" name="priority" class="form-control">
                                <option value="low" <?php echo $editTodo['priority'] === 'low' ? 'selected' : ''; ?>>Low</option>
                                <option value="medium" <?php echo $editTodo['priority'] === 'medium' ? 'selected' : ''; ?>>Medium</option>
                                <option value="high" <?php echo $editTodo['priority'] === 'high' ? 'selected' : ''; ?>>High</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="due_date">Due Date</label>
                            <input type="date" id="due_date" name="due_date" class="form-control" value="<?php echo $editTodo['due_date']; ?>">
                        </div>

                        <button type="submit" class="btn btn-primary btn-block">Update Task</button>
                    </form>
                </div>
            </div>
            <?php endif; ?>
        </main>
    </div>

    <script>
        function confirmDelete(message) {
            return confirm(message || 'Are you sure you want to delete this?');
        }
    </script>
</body>
</html>
