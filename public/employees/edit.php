<?php
require_once dirname(dirname(__DIR__)) . '/app/bootstrap.php';
Middleware::requireRole('hr_admin');

$id = (int) ($_GET['id'] ?? 0);
$employee = Employee::findById($id);
if (!$employee) abort(404, 'Employee not found.');

$pageTitle   = 'Edit Employee';
$departments = Employee::getDepartments();
$errors      = [];
$data        = $employee;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Middleware::verifyCsrf();
    $data = [
        'employee_id'       => sanitize($_POST['employee_id'] ?? ''),
        'first_name'        => sanitize($_POST['first_name'] ?? ''),
        'last_name'         => sanitize($_POST['last_name'] ?? ''),
        'middle_name'       => sanitize($_POST['middle_name'] ?? ''),
        'date_of_birth'     => sanitize($_POST['date_of_birth'] ?? ''),
        'date_of_employment'=> sanitize($_POST['date_of_employment'] ?? ''),
        'position'          => sanitize($_POST['position'] ?? ''),
        'department_id'     => (int) ($_POST['department_id'] ?? 0),
        'employment_status' => sanitize($_POST['employment_status'] ?? 'active'),
    ];

    $errors = EmployeeValidator::validate($data, $id);

    if (empty($errors)) {
        Employee::update($id, $data);
        flash('success', 'Employee record updated successfully.');
        redirect(APP_URL . '/employees/view.php?id=' . $id);
    }
}

ob_start();
?>
<div class="page-header d-flex justify-content-between align-items-center">
    <h1><i class="bi bi-pencil me-2 text-primary"></i>Edit Employee</h1>
    <a href="<?= APP_URL ?>/employees/view.php?id=<?= $id ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Back to Profile
    </a>
</div>

<div class="card" style="max-width: 800px;">
    <div class="card-body">
        <form method="POST" action="" class="needs-validation" novalidate>
            <?= csrf_field() ?>

            <div class="row g-3">
                <div class="col-md-4">
                    <label for="employee_id" class="form-label fw-semibold">Employee ID <span class="text-danger">*</span></label>
                    <input type="text" class="form-control <?= isset($errors['employee_id']) ? 'is-invalid' : '' ?>"
                           id="employee_id" name="employee_id" value="<?= e($data['employee_id']) ?>" required>
                    <?php if (isset($errors['employee_id'])): ?><div class="invalid-feedback"><?= e($errors['employee_id']) ?></div><?php endif; ?>
                </div>
                <div class="col-md-4">
                    <label for="first_name" class="form-label fw-semibold">First Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control <?= isset($errors['first_name']) ? 'is-invalid' : '' ?>"
                           id="first_name" name="first_name" value="<?= e($data['first_name']) ?>" required>
                    <?php if (isset($errors['first_name'])): ?><div class="invalid-feedback"><?= e($errors['first_name']) ?></div><?php endif; ?>
                </div>
                <div class="col-md-4">
                    <label for="last_name" class="form-label fw-semibold">Last Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control <?= isset($errors['last_name']) ? 'is-invalid' : '' ?>"
                           id="last_name" name="last_name" value="<?= e($data['last_name']) ?>" required>
                    <?php if (isset($errors['last_name'])): ?><div class="invalid-feedback"><?= e($errors['last_name']) ?></div><?php endif; ?>
                </div>
                <div class="col-md-4">
                    <label for="middle_name" class="form-label fw-semibold">Middle Name</label>
                    <input type="text" class="form-control" id="middle_name" name="middle_name" value="<?= e($data['middle_name'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label for="date_of_birth" class="form-label fw-semibold">Date of Birth <span class="text-danger">*</span></label>
                    <input type="date" class="form-control <?= isset($errors['date_of_birth']) ? 'is-invalid' : '' ?>"
                           id="date_of_birth" name="date_of_birth" value="<?= e($data['date_of_birth']) ?>" required>
                    <?php if (isset($errors['date_of_birth'])): ?><div class="invalid-feedback"><?= e($errors['date_of_birth']) ?></div><?php endif; ?>
                </div>
                <div class="col-md-4">
                    <label for="date_of_employment" class="form-label fw-semibold">Date of Employment <span class="text-danger">*</span></label>
                    <input type="date" class="form-control <?= isset($errors['date_of_employment']) ? 'is-invalid' : '' ?>"
                           id="date_of_employment" name="date_of_employment" value="<?= e($data['date_of_employment']) ?>" required>
                    <?php if (isset($errors['date_of_employment'])): ?><div class="invalid-feedback"><?= e($errors['date_of_employment']) ?></div><?php endif; ?>
                </div>
                <div class="col-md-6">
                    <label for="position" class="form-label fw-semibold">Position <span class="text-danger">*</span></label>
                    <input type="text" class="form-control <?= isset($errors['position']) ? 'is-invalid' : '' ?>"
                           id="position" name="position" value="<?= e($data['position']) ?>" required>
                    <?php if (isset($errors['position'])): ?><div class="invalid-feedback"><?= e($errors['position']) ?></div><?php endif; ?>
                </div>
                <div class="col-md-3">
                    <label for="department_id" class="form-label fw-semibold">Department <span class="text-danger">*</span></label>
                    <select class="form-select <?= isset($errors['department_id']) ? 'is-invalid' : '' ?>"
                            id="department_id" name="department_id" required>
                        <option value="">Select…</option>
                        <?php foreach ($departments as $dept): ?>
                        <option value="<?= $dept['id'] ?>" <?= (int)$data['department_id'] === (int)$dept['id'] ? 'selected' : '' ?>>
                            <?= e($dept['name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['department_id'])): ?><div class="invalid-feedback"><?= e($errors['department_id']) ?></div><?php endif; ?>
                </div>
                <div class="col-md-3">
                    <label for="employment_status" class="form-label fw-semibold">Status <span class="text-danger">*</span></label>
                    <select class="form-select" id="employment_status" name="employment_status" required>
                        <option value="active"    <?= $data['employment_status'] === 'active'    ? 'selected' : '' ?>>Active</option>
                        <option value="retired"   <?= $data['employment_status'] === 'retired'   ? 'selected' : '' ?>>Retired</option>
                        <option value="separated" <?= $data['employment_status'] === 'separated' ? 'selected' : '' ?>>Separated</option>
                    </select>
                </div>
            </div>

            <hr class="my-4">
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Save Changes</button>
                <a href="<?= APP_URL ?>/employees/view.php?id=<?= $id ?>" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>
<?php
$content = ob_get_clean();
require_once APP_ROOT . '/resources/views/layouts/main.php';
