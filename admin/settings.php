<?php
require_once __DIR__ . '/../includes/helpers.php';
requireLogin();
requireAdmin();

$db = getDB();
$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_settings') {
        $settings = $_POST['settings'] ?? [];

        foreach ($settings as $key => $value) {
            $stmt = $db->prepare("UPDATE site_settings SET setting_value = ? WHERE setting_key = ?");
            $stmt->execute([$value, $key]);
        }

        redirect(APP_URL . '/admin/settings.php', 'Settings updated successfully!', 'success');
    } elseif ($action === 'add_setting') {
        $key = trim($_POST['setting_key'] ?? '');
        $value = trim($_POST['setting_value'] ?? '');
        $type = $_POST['setting_type'] ?? 'text';
        $description = trim($_POST['description'] ?? '');

        if (empty($key)) {
            $error = 'Setting key is required';
        } else {
            // Check if key exists
            $stmt = $db->prepare("SELECT id FROM site_settings WHERE setting_key = ?");
            $stmt->execute([$key]);
            if ($stmt->fetch()) {
                $error = 'Setting key already exists';
            } else {
                $stmt = $db->prepare("INSERT INTO site_settings (setting_key, setting_value, setting_type, description) VALUES (?, ?, ?, ?)");
                if ($stmt->execute([$key, $value, $type, $description])) {
                    redirect(APP_URL . '/admin/settings.php', 'Setting added successfully!', 'success');
                } else {
                    $error = 'Failed to add setting';
                }
            }
        }
    } elseif ($action === 'delete_setting') {
        $id = (int)$_POST['id'];

        $stmt = $db->prepare("DELETE FROM site_settings WHERE id = ?");
        if ($stmt->execute([$id])) {
            redirect(APP_URL . '/admin/settings.php', 'Setting deleted successfully!', 'success');
        } else {
            $error = 'Failed to delete setting';
        }
    }
}

// Get all settings
$stmt = $db->query("SELECT * FROM site_settings ORDER BY id ASC");
$settings = $stmt->fetchAll();

$pageTitle = 'Site Settings';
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
            <a href="<?php echo APP_URL; ?>/admin/todos.php">Manage Todos</a>
            <a href="<?php echo APP_URL; ?>/admin/settings.php" class="active">Site Settings</a>
        </aside>

        <main class="admin-content">
            <div class="flex-between mb-20">
                <h1>Site Settings</h1>
                <button onclick="openModal('addModal')" class="btn btn-primary">+ Add Setting</button>
            </div>

            <?php echo flashMessage(); ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo e($error); ?></div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Edit Website Texts</h2>
                    <p style="color: #888; font-size: 0.9rem; margin-top: 5px;">
                        Customize the text content displayed on your website
                    </p>
                </div>

                <form method="POST">
                    <input type="hidden" name="action" value="update_settings">

                    <?php foreach ($settings as $setting): ?>
                    <div class="form-group" style="border-bottom: 1px solid #eee; padding-bottom: 20px; margin-bottom: 20px;">
                        <div class="flex-between" style="margin-bottom: 8px;">
                            <label for="setting_<?php echo $setting['id']; ?>" style="margin-bottom: 0;">
                                <strong><?php echo e($setting['setting_key']); ?></strong>
                                <?php if ($setting['description']): ?>
                                    <br><small style="color: #888; font-weight: normal;"><?php echo e($setting['description']); ?></small>
                                <?php endif; ?>
                            </label>
                            <form method="POST" style="display: inline;" onsubmit="return confirmDelete('Delete this setting?')">
                                <input type="hidden" name="action" value="delete_setting">
                                <input type="hidden" name="id" value="<?php echo $setting['id']; ?>">
                                <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                            </form>
                        </div>

                        <?php if ($setting['setting_type'] === 'html'): ?>
                            <textarea
                                id="setting_<?php echo $setting['id']; ?>"
                                name="settings[<?php echo e($setting['setting_key']); ?>]"
                                class="form-control"
                                rows="4"
                            ><?php echo e($setting['setting_value']); ?></textarea>
                        <?php else: ?>
                            <input
                                type="text"
                                id="setting_<?php echo $setting['id']; ?>"
                                name="settings[<?php echo e($setting['setting_key']); ?>]"
                                class="form-control"
                                value="<?php echo e($setting['setting_value']); ?>"
                            >
                        <?php endif; ?>
                        <small style="color: #aaa;">Type: <?php echo $setting['setting_type']; ?></small>
                    </div>
                    <?php endforeach; ?>

                    <button type="submit" class="btn btn-primary">Save All Changes</button>
                </form>
            </div>
        </main>
    </div>

    <!-- Add Setting Modal -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Add New Setting</h2>
                <button class="modal-close" onclick="closeModal('addModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add_setting">

                <div class="form-group">
                    <label for="setting_key">Setting Key *</label>
                    <input type="text" id="setting_key" name="setting_key" class="form-control" placeholder="e.g., hero_title" required>
                    <small style="color: #888;">Use lowercase with underscores (e.g., welcome_message)</small>
                </div>

                <div class="form-group">
                    <label for="setting_value">Value</label>
                    <textarea id="setting_value" name="setting_value" class="form-control" rows="3"></textarea>
                </div>

                <div class="form-group">
                    <label for="setting_type">Type</label>
                    <select id="setting_type" name="setting_type" class="form-control">
                        <option value="text">Text (single line)</option>
                        <option value="html">HTML/Long text</option>
                        <option value="json">JSON</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="description">Description</label>
                    <input type="text" id="description" name="description" class="form-control" placeholder="Brief description of this setting">
                </div>

                <button type="submit" class="btn btn-primary btn-block">Add Setting</button>
            </form>
        </div>
    </div>

    <script>
        function openModal(modalId) {
            document.getElementById(modalId).classList.add('active');
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
        }

        function confirmDelete(message) {
            return confirm(message || 'Are you sure?');
        }

        // Close modal on outside click
        document.querySelectorAll('.modal').forEach(modal => {
            modal.addEventListener('click', (e) => {
                if (e.target === modal) {
                    modal.classList.remove('active');
                }
            });
        });
    </script>
</body>
</html>
