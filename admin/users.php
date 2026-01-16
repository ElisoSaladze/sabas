<?php
require_once __DIR__ . '/../includes/helpers.php';
requireLogin();
requireAdmin();

$db = getDB();
$error = '';
$success = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update') {
        $id = (int)$_POST['id'];
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $fullName = trim($_POST['full_name'] ?? '');
        $role = $_POST['role'] ?? 'user';
        $status = $_POST['status'] ?? 'active';

        // Check for duplicate username/email
        $stmt = $db->prepare("SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?");
        $stmt->execute([$username, $email, $id]);
        if ($stmt->fetch()) {
            $error = 'Username or email already exists';
        } else {
            $stmt = $db->prepare("UPDATE users SET username = ?, email = ?, full_name = ?, role = ?, status = ? WHERE id = ?");
            if ($stmt->execute([$username, $email, $fullName, $role, $status, $id])) {
                redirect(APP_URL . '/admin/users.php', 'User updated successfully!', 'success');
            } else {
                $error = 'Failed to update user';
            }
        }
    } elseif ($action === 'delete') {
        $id = (int)$_POST['id'];

        // Prevent deleting yourself
        if ($id === $_SESSION['user_id']) {
            $error = 'You cannot delete your own account';
        } else {
            $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
            if ($stmt->execute([$id])) {
                redirect(APP_URL . '/admin/users.php', 'User deleted successfully!', 'success');
            } else {
                $error = 'Failed to delete user';
            }
        }
    } elseif ($action === 'reset_password') {
        $id = (int)$_POST['id'];
        $newPassword = password_hash('password123', PASSWORD_DEFAULT);

        $stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
        if ($stmt->execute([$newPassword, $id])) {
            redirect(APP_URL . '/admin/users.php', 'Password reset to: password123', 'success');
        } else {
            $error = 'Failed to reset password';
        }
    }
}

// Get users with todo counts
$stmt = $db->query("
    SELECT u.*, COUNT(t.id) as todo_count
    FROM users u
    LEFT JOIN todos t ON u.id = t.user_id
    GROUP BY u.id
    ORDER BY u.created_at DESC
");
$users = $stmt->fetchAll();

// Edit mode
$editUser = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$editId]);
    $editUser = $stmt->fetch();
}

$pageTitle = 'Manage Users';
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
            <a href="<?php echo APP_URL; ?>/admin/users.php" class="active">Manage Users</a>
            <a href="<?php echo APP_URL; ?>/admin/todos.php">Manage Todos</a>
            <a href="<?php echo APP_URL; ?>/admin/settings.php">Site Settings</a>
        </aside>

        <main class="admin-content">
            <h1 style="margin-bottom: 30px;">Manage Users</h1>

            <?php echo flashMessage(); ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo e($error); ?></div>
            <?php endif; ?>

            <div class="card">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Full Name</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Todos</th>
                            <th>Joined</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?php echo $user['id']; ?></td>
                            <td><?php echo e($user['username']); ?></td>
                            <td><?php echo e($user['email']); ?></td>
                            <td><?php echo e($user['full_name']); ?></td>
                            <td><span class="badge badge-<?php echo $user['role']; ?>"><?php echo ucfirst($user['role']); ?></span></td>
                            <td><span class="badge badge-<?php echo $user['status']; ?>"><?php echo ucfirst($user['status']); ?></span></td>
                            <td><?php echo $user['todo_count']; ?></td>
                            <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                            <td>
                                <a href="?edit=<?php echo $user['id']; ?>" class="btn btn-sm btn-secondary">Edit</a>
                                <a href="<?php echo APP_URL; ?>/admin/todos.php?user=<?php echo $user['id']; ?>" class="btn btn-sm btn-primary">Todos</a>
                                <?php if ($user['id'] !== $_SESSION['user_id']): ?>
                                    <form method="POST" style="display: inline;" onsubmit="return confirmDelete('Delete this user and all their todos?')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo $user['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Edit Modal -->
            <?php if ($editUser): ?>
            <div id="editModal" class="modal active">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2>Edit User</h2>
                        <a href="<?php echo APP_URL; ?>/admin/users.php" class="modal-close">&times;</a>
                    </div>
                    <form method="POST">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="id" value="<?php echo $editUser['id']; ?>">

                        <div class="form-group">
                            <label for="username">Username</label>
                            <input type="text" id="username" name="username" class="form-control" value="<?php echo e($editUser['username']); ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email" class="form-control" value="<?php echo e($editUser['email']); ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="full_name">Full Name</label>
                            <input type="text" id="full_name" name="full_name" class="form-control" value="<?php echo e($editUser['full_name']); ?>">
                        </div>

                        <div class="form-group">
                            <label for="role">Role</label>
                            <select id="role" name="role" class="form-control">
                                <option value="user" <?php echo $editUser['role'] === 'user' ? 'selected' : ''; ?>>User</option>
                                <option value="admin" <?php echo $editUser['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="status">Status</label>
                            <select id="status" name="status" class="form-control">
                                <option value="active" <?php echo $editUser['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                                <option value="inactive" <?php echo $editUser['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                <option value="banned" <?php echo $editUser['status'] === 'banned' ? 'selected' : ''; ?>>Banned</option>
                            </select>
                        </div>

                        <button type="submit" class="btn btn-primary btn-block">Update User</button>
                    </form>

                    <hr style="margin: 20px 0;">

                    <form method="POST" onsubmit="return confirm('Reset password to: password123?')">
                        <input type="hidden" name="action" value="reset_password">
                        <input type="hidden" name="id" value="<?php echo $editUser['id']; ?>">
                        <button type="submit" class="btn btn-secondary btn-block">Reset Password</button>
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
