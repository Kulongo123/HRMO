<?php
require_once dirname(dirname(__DIR__)) . '/app/bootstrap.php';
Middleware::requireAuth();

$pageTitle   = 'Employee List';
$query       = sanitize($_GET['q'] ?? '');
$filterStatus = sanitize($_GET['status'] ?? '');
$filterDept  = (int) ($_GET['department_id'] ?? 0);
$page        = current_page();

$filters = [];
if ($filterStatus) $filters['status']        = $filterStatus;
if ($filterDept)   $filters['department_id'] = $filterDept;

$result      = Employee::search($query, $filters, $page);
$employees   = $result['data'];
$totalRecords= $result['total'];
$totalPages  = total_pages($totalRecords);
$departments = Employee::getDepartments();

$queryParams = array_filter(['q' => $query, 'status' => $filterStatus, 'department_id' => $filterDept ?: '']);

ob_start();
?>
<div class="page-header d-flex justify-content-between align-items-center">
    <h1><i class="bi bi-people me-2 text-primary"></i>Employee List</h1>
    <?php if (Auth::isAdmin()): ?>
    <a href="<?= APP_URL ?>/employees/create.php" class="btn btn-primary">
        <i class="bi bi-person-plus me-1"></i>Add Employee
    </a>
    <?php endif; ?>
</div>

<!-- Search & Filters -->
<div class="card mb-3">
    <div class="card-body">
        <form method="GET" action="" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label for="q" class="form-label small fw-semibold">Search</label>
                <input type="text" class="form-control" id="q" name="q"
                       value="<?= e($query) ?>" placeholder="Name, ID, or department…">
            </div>
            <div class="col-md-3">
                <label for="status" class="form-label small fw-semibold">Status</label>
                <select class="form-select" id="status" name="status">
                    <option value="">All Statuses</option>
                    <option value="active"    <?= $filterStatus === 'active'    ? 'selected' : '' ?>>Active</option>
                    <option value="retired"   <?= $filterStatus === 'retired'   ? 'selected' : '' ?>>Retired</option>
                    <option value="separated" <?= $filterStatus === 'separated' ? 'selected' : '' ?>>Separated</option>
                </select>
            </div>
            <div class="col-md-3">
                <label for="department_id" class="form-label small fw-semibold">Department</label>
                <select class="form-select" id="department_id" name="department_id">
                    <option value="">All Departments</option>
                    <?php foreach ($departments as $dept): ?>
                    <option value="<?= $dept['id'] ?>" <?= $filterDept === (int)$dept['id'] ? 'selected' : '' ?>>
                        <?= e($dept['name']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1">
                    <i class="bi bi-search me-1"></i>Search
                </button>
                <a href="<?= APP_URL ?>/employees/index.php" class="btn btn-outline-secondary">
                    <i class="bi bi-x"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Results -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span class="fw-semibold">
            <?= number_format($totalRecords) ?> employee<?= $totalRecords !== 1 ? 's' : '' ?> found
        </span>
    </div>
    <div class="card-body p-0">
        <?php if (empty($employees)): ?>
            <p class="text-muted text-center py-5">
                <i class="bi bi-search display-6 d-block mb-2"></i>
                No employees found matching your criteria.
            </p>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Employee ID</th>
                        <th>Name</th>
                        <th>Department</th>
                        <th>Position</th>
                        <th>Status</th>
                        <th>Age</th>
                        <th>Yrs Service</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($employees as $emp): ?>
                    <tr>
                        <td><code><?= e($emp['employee_id']) ?></code></td>
                        <td>
                            <a href="<?= APP_URL ?>/employees/view.php?id=<?= $emp['id'] ?>" class="fw-semibold text-decoration-none">
                                <?= e($emp['last_name'] . ', ' . $emp['first_name']) ?>
                                <?php if ($emp['middle_name']): ?>
                                    <span class="text-muted"><?= e(substr($emp['middle_name'], 0, 1)) ?>.</span>
                                <?php endif; ?>
                            </a>
                        </td>
                        <td><?= e($emp['department_name'] ?? '—') ?></td>
                        <td><?= e($emp['position']) ?></td>
                        <td>
                            <?php
                            $statusClass = match($emp['employment_status']) {
                                'active'    => 'bg-success',
                                'retired'   => 'bg-secondary',
                                'separated' => 'bg-dark',
                                default     => 'bg-secondary',
                            };
                            ?>
                            <span class="badge <?= $statusClass ?>">
                                <?= e(ucfirst($emp['employment_status'])) ?>
                            </span>
                        </td>
                        <td><?= compute_age($emp['date_of_birth']) ?></td>
                        <td><?= number_format(compute_years_service($emp['date_of_employment']), 1) ?></td>
                        <td class="text-end">
                            <a href="<?= APP_URL ?>/employees/view.php?id=<?= $emp['id'] ?>"
                               class="btn btn-sm btn-outline-primary" title="View">
                                <i class="bi bi-eye"></i>
                            </a>
                            <?php if (Auth::isAdmin()): ?>
                            <a href="<?= APP_URL ?>/employees/edit.php?id=<?= $emp['id'] ?>"
                               class="btn btn-sm btn-outline-secondary" title="Edit">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Pagination -->
<?php
$content      = ob_get_clean();
$currentPage  = $page;
ob_start();
require_once APP_ROOT . '/resources/views/components/pagination.php';
$content .= ob_get_clean();
require_once APP_ROOT . '/resources/views/layouts/main.php';
