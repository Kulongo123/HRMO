<?php
require_once dirname(dirname(__DIR__)) . '/app/bootstrap.php';
Middleware::requireAuth();

$deptId = (int) ($_GET['department_id'] ?? 0);
$export = isset($_GET['export']);

$rows        = EligibilityService::getOptionalList($deptId);
$departments = Employee::getDepartments();

if ($export) {
    CsvExporter::export($rows, [
        'employee_id'           => 'Employee ID',
        'last_name'             => 'Last Name',
        'first_name'            => 'First Name',
        'department_name'       => 'Department',
        'position'              => 'Position',
        'computed_age'          => 'Age',
        'computed_years_service'=> 'Years of Service',
        'eligible_date'         => 'Eligible Date',
    ], 'optional_retirement_' . date('Ymd'));
}

$pageTitle = 'Optional Retirement List';
ob_start();
?>
<div class="page-header d-flex justify-content-between align-items-center">
    <h1><i class="bi bi-info-circle me-2 text-warning"></i>Optional Retirement List</h1>
    <a href="?department_id=<?= $deptId ?>&export=1" class="btn btn-outline-warning btn-sm">
        <i class="bi bi-download me-1"></i>Export CSV
    </a>
</div>

<div class="card mb-3">
    <div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label for="department_id" class="form-label small fw-semibold">Filter by Department</label>
                <select class="form-select form-select-sm" id="department_id" name="department_id">
                    <option value="">All Departments</option>
                    <?php foreach ($departments as $d): ?>
                    <option value="<?= $d['id'] ?>" <?= $deptId === (int)$d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-primary btn-sm">Filter</button>
                <a href="<?= APP_URL ?>/eligibility/optional.php" class="btn btn-outline-secondary btn-sm">Clear</a>
            </div>
        </form>
    </div>
</div>

<div class="alert alert-warning">
    <i class="bi bi-info-circle me-2"></i>
    <strong><?= count($rows) ?> employee<?= count($rows) !== 1 ? 's' : '' ?></strong> are eligible for optional retirement (age 60+ or 15+ years of service) under RA 8291 Section 12.
</div>

<div class="card">
    <div class="card-body p-0">
        <?php if (empty($rows)): ?>
            <p class="text-muted text-center py-4">No employees eligible for optional retirement.</p>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle datatable mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Employee ID</th><th>Name</th><th>Department</th>
                        <th>Position</th><th>Age</th><th>Yrs Service</th><th>Eligible Date</th><th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><code><?= e($row['employee_id']) ?></code></td>
                        <td><a href="<?= APP_URL ?>/employees/view.php?id=<?= $row['id'] ?>"><?= e($row['last_name'] . ', ' . $row['first_name']) ?></a></td>
                        <td><?= e($row['department_name'] ?? '—') ?></td>
                        <td><?= e($row['position']) ?></td>
                        <td><?= e($row['computed_age']) ?></td>
                        <td><?= number_format($row['computed_years_service'], 1) ?></td>
                        <td><?= format_date($row['eligible_date']) ?></td>
                        <td>
                            <a href="<?= APP_URL ?>/employees/view.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>
                            <a href="<?= APP_URL ?>/documents/checklist.php?employee_id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-list-check"></i></a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php
$content = ob_get_clean();
require_once APP_ROOT . '/resources/views/layouts/main.php';
