<?php
require_once dirname(dirname(__DIR__)) . '/app/bootstrap.php';
Middleware::requireRole('hr_admin');

$pageTitle   = 'Add Employee';
$departments = Employee::getDepartments();
$errors      = [];
$data        = [
    'employee_id' => '', 'first_name' => '', 'last_name' => '', 'middle_name' => '',
    'date_of_birth' => '', 'date_of_employment' => '', 'position' => '',
    'department_id' => '', 'employment_status' => 'active',
];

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

    $errors = EmployeeValidator::validate($data);

    if (empty($errors)) {
        $id = Employee::create($data);
        flash('success', 'Employee ' . $data['first_name'] . ' ' . $data['last_name'] . ' has been added successfully.');
        redirect(APP_URL . '/employees/view.php?id=' . $id);
    }
}

ob_start();
?>
<div class="page-header">
    <h1><i class="bi bi-person-plus me-2 text-primary"></i>Add Employee</h1>
</div>

<div class="card" style="max-width: 800px;">
    <div class="card-body">
        <form method="POST" action="" class="needs-validation" novalidate>
            <?= csrf_field() ?>

            <div class="row g-3">
                <!-- Employee ID -->
                <div class="col-md-4">
                    <label for="employee_id" class="form-label fw-semibold">Employee ID <span class="text-danger">*</span></label>
                    <input type="text" class="form-control <?= isset($errors['employee_id']) ? 'is-invalid' : '' ?>"
                           id="employee_id" name="employee_id" value="<?= e($data['employee_id']) ?>" required>
                    <?php if (isset($errors['employee_id'])): ?>
                        <div class="invalid-feedback"><?= e($errors['employee_id']) ?></div>
                    <?php endif; ?>
                </div>

                <!-- First Name -->
                <div class="col-md-4">
                    <label for="first_name" class="form-label fw-semibold">First Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control <?= isset($errors['first_name']) ? 'is-invalid' : '' ?>"
                           id="first_name" name="first_name" value="<?= e($data['first_name']) ?>" required>
                    <?php if (isset($errors['first_name'])): ?>
                        <div class="invalid-feedback"><?= e($errors['first_name']) ?></div>
                    <?php endif; ?>
                </div>

                <!-- Last Name -->
                <div class="col-md-4">
                    <label for="last_name" class="form-label fw-semibold">Last Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control <?= isset($errors['last_name']) ? 'is-invalid' : '' ?>"
                           id="last_name" name="last_name" value="<?= e($data['last_name']) ?>" required>
                    <?php if (isset($errors['last_name'])): ?>
                        <div class="invalid-feedback"><?= e($errors['last_name']) ?></div>
                    <?php endif; ?>
                </div>

                <!-- Middle Name -->
                <div class="col-md-4">
                    <label for="middle_name" class="form-label fw-semibold">Middle Name</label>
                    <input type="text" class="form-control" id="middle_name" name="middle_name"
                           value="<?= e($data['middle_name']) ?>">
                </div>

                <!-- Date of Birth -->
                <div class="col-md-4">
                    <label for="date_of_birth" class="form-label fw-semibold">Date of Birth <span class="text-danger">*</span></label>
                    <input type="date" class="form-control <?= isset($errors['date_of_birth']) ? 'is-invalid' : '' ?>"
                           id="date_of_birth" name="date_of_birth" value="<?= e($data['date_of_birth']) ?>" required>
                    <?php if (isset($errors['date_of_birth'])): ?>
                        <div class="invalid-feedback"><?= e($errors['date_of_birth']) ?></div>
                    <?php endif; ?>
                </div>

                <!-- Date of Employment -->
                <div class="col-md-4">
                    <label for="date_of_employment" class="form-label fw-semibold">Date of Employment <span class="text-danger">*</span></label>
                    <input type="date" class="form-control <?= isset($errors['date_of_employment']) ? 'is-invalid' : '' ?>"
                           id="date_of_employment" name="date_of_employment" value="<?= e($data['date_of_employment']) ?>" required>
                    <?php if (isset($errors['date_of_employment'])): ?>
                        <div class="invalid-feedback"><?= e($errors['date_of_employment']) ?></div>
                    <?php endif; ?>
                </div>

                <!-- Position -->
                <div class="col-md-6">
                    <label for="position" class="form-label fw-semibold">Position <span class="text-danger">*</span></label>
                    <input type="text" class="form-control <?= isset($errors['position']) ? 'is-invalid' : '' ?>"
                           id="position" name="position" value="<?= e($data['position']) ?>" required>
                    <?php if (isset($errors['position'])): ?>
                        <div class="invalid-feedback"><?= e($errors['position']) ?></div>
                    <?php endif; ?>
                </div>

                <!-- Department -->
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
                    <?php if (isset($errors['department_id'])): ?>
                        <div class="invalid-feedback"><?= e($errors['department_id']) ?></div>
                    <?php endif; ?>
                </div>

                <!-- Employment Status -->
                <div class="col-md-3">
                    <label for="employment_status" class="form-label fw-semibold">Status <span class="text-danger">*</span></label>
                    <select class="form-select <?= isset($errors['employment_status']) ? 'is-invalid' : '' ?>"
                            id="employment_status" name="employment_status" required>
                        <option value="active"    <?= $data['employment_status'] === 'active'    ? 'selected' : '' ?>>Active</option>
                        <option value="retired"   <?= $data['employment_status'] === 'retired'   ? 'selected' : '' ?>>Retired</option>
                        <option value="separated" <?= $data['employment_status'] === 'separated' ? 'selected' : '' ?>>Separated</option>
                    </select>
                    <?php if (isset($errors['employment_status'])): ?>
                        <div class="invalid-feedback"><?= e($errors['employment_status']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <hr class="my-4">
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-lg me-1"></i>Save Employee
                </button>
                <a href="<?= APP_URL ?>/employees/index.php" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php
$content = ob_get_clean();
require_once APP_ROOT . '/resources/views/layouts/main.php';
