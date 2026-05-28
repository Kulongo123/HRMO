<?php
require_once dirname(dirname(__DIR__)) . '/app/bootstrap.php';
Middleware::requireRole('hr_admin');

$pageTitle = 'User Management';
$errors    = [];
$success   = '';

// Handle create/update/toggle via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Middleware::verifyCsrf();
    $action = sanitize($_POST['action'] ?? '');

    if ($action === 'create') {
        $username  = sanitize($_POST['username'] ?? '');
        $fullName  = sanitize($_POST['full_name'] ?? '');
        $role      = sanitize($_POST['role'] ?? '');
        $password  = $_POST['password'] ?? '';

        if (empty($username))  $errors['username']  = 'Username is required.';
        if (empty($fullName))  $errors['full_name']  = 'Full name is required.';
        if (!in_array($role, ['hr_staff', 'hr_admin'])) $errors['role'] = 'Invalid role.';
        if (strlen($password) < 8) $errors['password'] = 'Password must be at least 8 characters.';

        if (empty($errors)) {
            $existing = Database::fetchOne('SELECT id FROM users WHERE username = ?', [$username]);
            if ($existing) {
                $errors['username'] = 'Username already exists.';
            } else {
                Database::execute(
                    'INSERT INTO users (username, password, full_name, role) VALUES (?, ?, ?, ?)',
                    [$username, password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]), $fullName, $role]
                );
                flash('success', "User '{$username}' created successfully.");
                redirect(APP_URL . '/users/index.php');
            }
        }
    } elseif ($action === 'toggle') {
        $userId = (int) ($_POST['user_id'] ?? 0);
        if ($userId === Auth::id()) {
            flash('error', 'You cannot deactivate your own account.', 'error');
        } else {
            $user = Database::fetchOne('SELECT is_active FROM users WHERE id = ?', [$userId]);
            if ($user) {
                $newStatus = $user['is_active'] ? 0 : 1;
                Database::execute('UPDATE users SET is_active = ? WHERE id = ?', [$newStatus, $userId]);
                flash('success', 'User status updated.');
            }
        }
        redirect(APP_URL . '/users/index.php');
    } elseif ($action === 'reset_password') {
        $userId      = (int) ($_POST['user_id'] ?? 0);
        $newPassword = $_POST['new_password'] ?? '';
        if (strlen($newPassword) < 8) {
            flash('error', 'Password must be at least 8 characters.', 'error');
        } else {
            Database::execute(
                'UPDATE users SET password = ? WHERE id = ?',
                [password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 12]), $userId]
            );
            flash('success', 'Password reset successfully.');
        }
        redirect(APP_URL . '/users/index.php');
    }
}

$users = Database::fetchAll('SELECT id, username, full_name, role, is_active, created_at FROM users ORDER BY created_at ASC');

ob_start();
?>
<div class="page-header d-flex justify-content-between align-items-center">
    <h1><i class="bi bi-people-fill me-2 text-primary"></i>User Management</h1>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createUserModal">
        <i class="bi bi-person-plus me-1"></i>Add User
    </button>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Username</th><th>Full Name</th><th>Role</th>
                        <th>Status</th><th>Created</th><th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                    <tr>
                        <td><code><?= e($u['username']) ?></code></td>
                        <td><?= e($u['full_name']) ?></td>
                        <td>
                            <span class="badge <?= $u['role'] === 'hr_admin' ? 'bg-primary' : 'bg-secondary' ?>">
                                <?= e($u['role']) ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge <?= $u['is_active'] ? 'bg-success' : 'bg-danger' ?>">
                                <?= $u['is_active'] ? 'Active' : 'Inactive' ?>
                            </span>
                        </td>
                        <td><small><?= format_date($u['created_at'], 'M d, Y') ?></small></td>
                        <td class="text-end">
                            <!-- Reset Password -->
                            <button class="btn btn-sm btn-outline-secondary"
                                    data-bs-toggle="modal"
                                    data-bs-target="#resetPwModal"
                                    data-userid="<?= $u['id'] ?>"
                                    data-username="<?= e($u['username']) ?>">
                                <i class="bi bi-key"></i>
                            </button>
                            <!-- Toggle Active -->
                            <?php if ($u['id'] !== Auth::id()): ?>
                            <form method="POST" class="d-inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                <button type="submit" class="btn btn-sm <?= $u['is_active'] ? 'btn-outline-danger' : 'btn-outline-success' ?>"
                                        data-confirm="<?= $u['is_active'] ? 'Deactivate' : 'Activate' ?> this user?">
                                    <i class="bi bi-<?= $u['is_active'] ? 'person-x' : 'person-check' ?>"></i>
                                </button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Create User Modal -->
<div class="modal fade" id="createUserModal" tabindex="-1" aria-labelledby="createUserLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" class="needs-validation" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="create">
                <div class="modal-header">
                    <h5 class="modal-title" id="createUserLabel">Add New User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="username" class="form-label fw-semibold">Username <span class="text-danger">*</span></label>
                        <input type="text" class="form-control <?= isset($errors['username']) ? 'is-invalid' : '' ?>"
                               id="username" name="username" value="<?= e($_POST['username'] ?? '') ?>" required>
                        <?php if (isset($errors['username'])): ?><div class="invalid-feedback"><?= e($errors['username']) ?></div><?php endif; ?>
                    </div>
                    <div class="mb-3">
                        <label for="full_name" class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control <?= isset($errors['full_name']) ? 'is-invalid' : '' ?>"
                               id="full_name" name="full_name" value="<?= e($_POST['full_name'] ?? '') ?>" required>
                        <?php if (isset($errors['full_name'])): ?><div class="invalid-feedback"><?= e($errors['full_name']) ?></div><?php endif; ?>
                    </div>
                    <div class="mb-3">
                        <label for="role" class="form-label fw-semibold">Role <span class="text-danger">*</span></label>
                        <select class="form-select <?= isset($errors['role']) ? 'is-invalid' : '' ?>" id="role" name="role" required>
                            <option value="hr_staff" <?= ($_POST['role'] ?? '') === 'hr_staff' ? 'selected' : '' ?>>HR Staff</option>
                            <option value="hr_admin" <?= ($_POST['role'] ?? '') === 'hr_admin' ? 'selected' : '' ?>>HR Admin</option>
                        </select>
                        <?php if (isset($errors['role'])): ?><div class="invalid-feedback"><?= e($errors['role']) ?></div><?php endif; ?>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label fw-semibold">Password <span class="text-danger">*</span></label>
                        <input type="password" class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
                               id="password" name="password" minlength="8" required>
                        <div class="form-text">Minimum 8 characters.</div>
                        <?php if (isset($errors['password'])): ?><div class="invalid-feedback"><?= e($errors['password']) ?></div><?php endif; ?>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Reset Password Modal -->
<div class="modal fade" id="resetPwModal" tabindex="-1" aria-labelledby="resetPwLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" class="needs-validation" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" name="user_id" id="resetUserId">
                <div class="modal-header">
                    <h5 class="modal-title" id="resetPwLabel">Reset Password</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Resetting password for: <strong id="resetUsername"></strong></p>
                    <div class="mb-3">
                        <label for="new_password" class="form-label fw-semibold">New Password <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" id="new_password" name="new_password" minlength="8" required>
                        <div class="form-text">Minimum 8 characters.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning">Reset Password</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
$scripts = '<script>
// Populate reset password modal
document.getElementById("resetPwModal").addEventListener("show.bs.modal", function(e) {
    var btn = e.relatedTarget;
    document.getElementById("resetUserId").value   = btn.dataset.userid;
    document.getElementById("resetUsername").textContent = btn.dataset.username;
});
</script>';

// Auto-open create modal if there were validation errors
if (!empty($errors)) {
    $scripts .= '<script>
    document.addEventListener("DOMContentLoaded", function() {
        new bootstrap.Modal(document.getElementById("createUserModal")).show();
    });
    </script>';
}

require_once APP_ROOT . '/resources/views/layouts/main.php';
