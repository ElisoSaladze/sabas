<?php
require_once __DIR__ . '/includes/helpers.php';
requireLogin();

$db = getDB();
$userId = $_SESSION['user_id'];
$error = '';
$success = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $priority = $_POST['priority'] ?? 'medium';
        $dueDate = $_POST['due_date'] ?? null;

        if (empty($title)) {
            $error = 'Title is required';
        } else {
            $stmt = $db->prepare("INSERT INTO todos (user_id, title, description, priority, due_date) VALUES (?, ?, ?, ?, ?)");
            if ($stmt->execute([$userId, $title, $description, $priority, $dueDate ?: null])) {
                redirect(APP_URL . '/todos.php', 'Task created successfully!', 'success');
            } else {
                $error = 'Failed to create task';
            }
        }
    } elseif ($action === 'update') {
        $id = (int)$_POST['id'];
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $status = $_POST['status'] ?? 'pending';
        $priority = $_POST['priority'] ?? 'medium';
        $dueDate = $_POST['due_date'] ?? null;

        $stmt = $db->prepare("UPDATE todos SET title = ?, description = ?, status = ?, priority = ?, due_date = ? WHERE id = ? AND user_id = ?");
        if ($stmt->execute([$title, $description, $status, $priority, $dueDate ?: null, $id, $userId])) {
            redirect(APP_URL . '/todos.php', 'Task updated successfully!', 'success');
        } else {
            $error = 'Failed to update task';
        }
    } elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
        $stmt = $db->prepare("DELETE FROM todos WHERE id = ? AND user_id = ?");
        if ($stmt->execute([$id, $userId])) {
            redirect(APP_URL . '/todos.php', 'Task deleted successfully!', 'success');
        } else {
            $error = 'Failed to delete task';
        }
    } elseif ($action === 'toggle_status') {
        $id = (int)$_POST['id'];
        $stmt = $db->prepare("SELECT status FROM todos WHERE id = ? AND user_id = ?");
        $stmt->execute([$id, $userId]);
        $todo = $stmt->fetch();

        if ($todo) {
            $newStatus = $todo['status'] === 'completed' ? 'pending' : 'completed';
            $stmt = $db->prepare("UPDATE todos SET status = ? WHERE id = ? AND user_id = ?");
            $stmt->execute([$newStatus, $id, $userId]);
        }
        redirect(APP_URL . '/todos.php');
    }
}

// Filtering
$filter = $_GET['filter'] ?? 'all';
$where = "user_id = ?";
$params = [$userId];

if ($filter === 'pending') {
    $where .= " AND status = 'pending'";
} elseif ($filter === 'in_progress') {
    $where .= " AND status = 'in_progress'";
} elseif ($filter === 'completed') {
    $where .= " AND status = 'completed'";
}

$stmt = $db->prepare("SELECT * FROM todos WHERE $where ORDER BY
    CASE WHEN status = 'completed' THEN 1 ELSE 0 END,
    CASE priority WHEN 'high' THEN 0 WHEN 'medium' THEN 1 ELSE 2 END,
    due_date ASC, created_at DESC");
$stmt->execute($params);
$todos = $stmt->fetchAll();

// Edit mode
$editTodo = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $stmt = $db->prepare("SELECT * FROM todos WHERE id = ? AND user_id = ?");
    $stmt->execute([$editId, $userId]);
    $editTodo = $stmt->fetch();
}

$pageTitle = 'My Todos - ' . getSetting('site_title');
include __DIR__ . '/includes/header.php';
?>

<div class="flex-between mb-20">
    <h1>My Todos</h1>
    <button onclick="openModal('createModal')" class="btn btn-primary">+ Add Task</button>
</div>

<?php if ($error): ?>
    <div class="alert alert-error"><?php echo e($error); ?></div>
<?php endif; ?>

<!-- Filter Tabs -->
<div style="display: flex; gap: 10px; margin-bottom: 20px;">
    <a href="?filter=all" class="btn <?php echo $filter === 'all' ? 'btn-primary' : 'btn-secondary'; ?> btn-sm">All</a>
    <a href="?filter=pending" class="btn <?php echo $filter === 'pending' ? 'btn-primary' : 'btn-secondary'; ?> btn-sm">Pending</a>
    <a href="?filter=in_progress" class="btn <?php echo $filter === 'in_progress' ? 'btn-primary' : 'btn-secondary'; ?> btn-sm">In Progress</a>
    <a href="?filter=completed" class="btn <?php echo $filter === 'completed' ? 'btn-primary' : 'btn-secondary'; ?> btn-sm">Completed</a>
</div>

<!-- Todo List -->
<?php if (empty($todos)): ?>
    <div class="card text-center" style="padding: 60px;">
        <p style="color: #888; font-size: 1.2rem;">No tasks found</p>
        <button onclick="openModal('createModal')" class="btn btn-primary mt-20">Create Your First Task</button>
    </div>
<?php else: ?>
    <ul class="todo-list">
        <?php foreach ($todos as $todo): ?>
            <li class="todo-item <?php echo $todo['status'] === 'completed' ? 'completed' : ''; ?>">
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="action" value="toggle_status">
                    <input type="hidden" name="id" value="<?php echo $todo['id']; ?>">
                    <button type="submit" style="background: none; border: none; cursor: pointer; padding: 0; margin-right: 15px;">
                        <input type="checkbox" class="todo-checkbox" <?php echo $todo['status'] === 'completed' ? 'checked' : ''; ?> onclick="this.form.submit()">
                    </button>
                </form>
                <div class="todo-content">
                    <div class="todo-title"><?php echo e($todo['title']); ?></div>
                    <?php if ($todo['description']): ?>
                        <div style="color: #666; font-size: 0.9rem; margin: 5px 0;"><?php echo e($todo['description']); ?></div>
                    <?php endif; ?>
                    <div class="todo-meta">
                        <span class="badge badge-<?php echo $todo['priority']; ?>"><?php echo ucfirst($todo['priority']); ?></span>
                        <span class="badge badge-<?php echo $todo['status']; ?>"><?php echo ucfirst(str_replace('_', ' ', $todo['status'])); ?></span>
                        <?php if ($todo['due_date']): ?>
                            <span style="margin-left: 10px;">Due: <?php echo date('M j, Y', strtotime($todo['due_date'])); ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="todo-actions">
                    <a href="?edit=<?php echo $todo['id']; ?>" class="btn btn-sm btn-secondary">Edit</a>
                    <form method="POST" style="display: inline;" onsubmit="return confirmDelete('Delete this task?')">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?php echo $todo['id']; ?>">
                        <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                    </form>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<!-- Create Modal -->
<div id="createModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Add New Task</h2>
            <button class="modal-close" onclick="closeModal('createModal')">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="create">

            <div class="form-group">
                <label for="title">Title *</label>
                <input type="text" id="title" name="title" class="form-control" required>
            </div>

            <div class="form-group">
                <label for="description">Description</label>
                <textarea id="description" name="description" class="form-control"></textarea>
            </div>

            <div class="form-group">
                <label for="priority">Priority</label>
                <select id="priority" name="priority" class="form-control">
                    <option value="low">Low</option>
                    <option value="medium" selected>Medium</option>
                    <option value="high">High</option>
                </select>
            </div>

            <div class="form-group">
                <label for="due_date">Due Date</label>
                <input type="date" id="due_date" name="due_date" class="form-control">
            </div>

            <button type="submit" class="btn btn-primary btn-block">Create Task</button>
        </form>
    </div>
</div>

<!-- Edit Modal -->
<?php if ($editTodo): ?>
<div id="editModal" class="modal active">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Edit Task</h2>
            <a href="<?php echo APP_URL; ?>/todos.php" class="modal-close">&times;</a>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" value="<?php echo $editTodo['id']; ?>">

            <div class="form-group">
                <label for="edit_title">Title *</label>
                <input type="text" id="edit_title" name="title" class="form-control" value="<?php echo e($editTodo['title']); ?>" required>
            </div>

            <div class="form-group">
                <label for="edit_description">Description</label>
                <textarea id="edit_description" name="description" class="form-control"><?php echo e($editTodo['description']); ?></textarea>
            </div>

            <div class="form-group">
                <label for="edit_status">Status</label>
                <select id="edit_status" name="status" class="form-control">
                    <option value="pending" <?php echo $editTodo['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="in_progress" <?php echo $editTodo['status'] === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                    <option value="completed" <?php echo $editTodo['status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                </select>
            </div>

            <div class="form-group">
                <label for="edit_priority">Priority</label>
                <select id="edit_priority" name="priority" class="form-control">
                    <option value="low" <?php echo $editTodo['priority'] === 'low' ? 'selected' : ''; ?>>Low</option>
                    <option value="medium" <?php echo $editTodo['priority'] === 'medium' ? 'selected' : ''; ?>>Medium</option>
                    <option value="high" <?php echo $editTodo['priority'] === 'high' ? 'selected' : ''; ?>>High</option>
                </select>
            </div>

            <div class="form-group">
                <label for="edit_due_date">Due Date</label>
                <input type="date" id="edit_due_date" name="due_date" class="form-control" value="<?php echo $editTodo['due_date']; ?>">
            </div>

            <button type="submit" class="btn btn-primary btn-block">Update Task</button>
        </form>
    </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
