<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
Middleware::requireAuth();

$pageTitle = 'My Profile';
$user      = Auth::user();
$errors    = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Middleware::verifyCsrf();

    $currentPw = $_POST['current_password'] ?? '';
    $newPw     = $_POST['new_password']     ?? '';
    $confirmPw = $_POST['confirm_password'] ?? '';

    // Verify current password
    $dbUser = Database::fetchOne('SELECT password FROM users WHERE id = ?', [$user['id']]);
    if (!password_verify($currentPw, $dbUser['password'])) {
        $errors['current_password'] = 'Current password is incorrect.';
    }
    if (strlen($newPw) < 8) {
        $errors['new_password'] = 'New password must be at least 8 characters.';
    }
    if ($newPw !== $confirmPw) {
        $errors['confirm_password'] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        Database::execute(
            'UPDATE users SET password = ? WHERE id = ?',
            [password_hash($newPw, PASSWORD_BCRYPT, ['cost' => 12]), $user['id']]
        );
        flash('success', 'Password changed successfully.');
        redirect(APP_URL . '/profile.php');
    }
}

ob_start();
?>
<div class="page-header">
    <h1><i class="bi bi-person-circle me-2 text-primary"></i>My Profile</h1>
</div>

<div class="row g-3">
    <div class="col-md-5">
        <div class="card mb-3">
            <div class="card-header fw-semibold"><i class="bi bi-info-circle me-2"></i>Account Info</div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-5">Username</dt>
                    <dd class="col-sm-7"><code><?= e($user['username']) ?></code></dd>
                    <dt class="col-sm-5">Full Name</dt>
                    <dd class="col-sm-7"><?= e($user['full_name']) ?></dd>
                    <dt class="col-sm-5">Role</dt>
                    <dd class="col-sm-7">
                        <span class="badge <?= $user['role'] === 'hr_admin' ? 'bg-primary' : 'bg-secondary' ?>">
                            <?= e($user['role']) ?>
                        </span>
                    </dd>
                </dl>
            </div>
        </div>

        <div class="card">
            <div class="card-header fw-semibold"><i class="bi bi-lock me-2"></i>Change Password</div>
            <div class="card-body">
                <form method="POST" class="needs-validation" novalidate>
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label for="current_password" class="form-label fw-semibold">Current Password</label>
                        <input type="password" class="form-control <?= isset($errors['current_password']) ? 'is-invalid' : '' ?>"
                               id="current_password" name="current_password" required>
                        <?php if (isset($errors['current_password'])): ?>
                            <div class="invalid-feedback"><?= e($errors['current_password']) ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="mb-3">
                        <label for="new_password" class="form-label fw-semibold">New Password</label>
                        <input type="password" class="form-control <?= isset($errors['new_password']) ? 'is-invalid' : '' ?>"
                               id="new_password" name="new_password" minlength="8" required>
                        <div class="form-text">Minimum 8 characters.</div>
                        <?php if (isset($errors['new_password'])): ?>
                            <div class="invalid-feedback"><?= e($errors['new_password']) ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="mb-4">
                        <label for="confirm_password" class="form-label fw-semibold">Confirm New Password</label>
                        <input type="password" class="form-control <?= isset($errors['confirm_password']) ? 'is-invalid' : '' ?>"
                               id="confirm_password" name="confirm_password" minlength="8" required>
                        <?php if (isset($errors['confirm_password'])): ?>
                            <div class="invalid-feedback"><?= e($errors['confirm_password']) ?></div>
                        <?php endif; ?>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-check-lg me-1"></i>Update Password
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php
$content = ob_get_clean();
require_once APP_ROOT . '/resources/views/layouts/main.php';
