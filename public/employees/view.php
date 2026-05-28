<?php
require_once dirname(dirname(__DIR__)) . '/app/bootstrap.php';
Middleware::requireAuth();

$id       = (int) ($_GET['id'] ?? 0);
$employee = Employee::getWithEligibility($id);
if (!$employee) abort(404, 'Employee not found.');

$pageTitle = e($employee['last_name'] . ', ' . $employee['first_name']);
$docs      = DocumentService::listByEmployee($id);
$eligType  = $employee['eligibility_type'] ?? 'none';
$completeness = null;
if ($eligType !== 'none') {
    $completeness = DocumentService::getCompleteness($id, $eligType);
}

ob_start();
?>
<div class="page-header d-flex justify-content-between align-items-center">
    <h1><i class="bi bi-person-badge me-2 text-primary"></i><?= e($employee['last_name'] . ', ' . $employee['first_name']) ?></h1>
    <div class="d-flex gap-2">
        <?php if (Auth::isAdmin()): ?>
        <a href="<?= APP_URL ?>/employees/edit.php?id=<?= $id ?>" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-pencil me-1"></i>Edit
        </a>
        <?php endif; ?>
        <a href="<?= APP_URL ?>/documents/upload.php?employee_id=<?= $id ?>" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-upload me-1"></i>Upload Document
        </a>
        <a href="<?= APP_URL ?>/employees/index.php" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Back
        </a>
    </div>
</div>

<div class="row g-3">
    <!-- Profile Card -->
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header fw-semibold"><i class="bi bi-person me-2"></i>Personal Information</div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-5">Employee ID</dt>
                    <dd class="col-sm-7"><code><?= e($employee['employee_id']) ?></code></dd>

                    <dt class="col-sm-5">Full Name</dt>
                    <dd class="col-sm-7"><?= e($employee['first_name'] . ' ' . ($employee['middle_name'] ? $employee['middle_name'] . ' ' : '') . $employee['last_name']) ?></dd>

                    <dt class="col-sm-5">Date of Birth</dt>
                    <dd class="col-sm-7"><?= format_date($employee['date_of_birth']) ?> (Age: <?= compute_age($employee['date_of_birth']) ?>)</dd>

                    <dt class="col-sm-5">Date of Employment</dt>
                    <dd class="col-sm-7"><?= format_date($employee['date_of_employment']) ?></dd>

                    <dt class="col-sm-5">Years of Service</dt>
                    <dd class="col-sm-7"><?= number_format(compute_years_service($employee['date_of_employment']), 2) ?> years</dd>

                    <dt class="col-sm-5">Position</dt>
                    <dd class="col-sm-7"><?= e($employee['position']) ?></dd>

                    <dt class="col-sm-5">Department</dt>
                    <dd class="col-sm-7"><?= e($employee['department_name'] ?? '—') ?></dd>

                    <dt class="col-sm-5">Status</dt>
                    <dd class="col-sm-7">
                        <?php
                        $sc = match($employee['employment_status']) {
                            'active' => 'bg-success', 'retired' => 'bg-secondary', default => 'bg-dark'
                        };
                        ?>
                        <span class="badge <?= $sc ?>"><?= e(ucfirst($employee['employment_status'])) ?></span>
                    </dd>
                </dl>
            </div>
        </div>
    </div>

    <!-- Eligibility Card -->
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header fw-semibold"><i class="bi bi-clipboard-check me-2"></i>Retirement Eligibility</div>
            <div class="card-body">
                <?php if ($eligType === 'none' || !$employee['eligibility_type']): ?>
                    <div class="alert alert-secondary mb-0">
                        <i class="bi bi-dash-circle me-2"></i>Not yet eligible for retirement.
                    </div>
                <?php else: ?>
                    <div class="alert alert-<?= $eligType === 'mandatory' ? 'danger' : 'warning' ?> mb-3">
                        <strong><?= ucfirst($eligType) ?> Retirement Eligible</strong>
                        <?php if ($employee['eligible_date']): ?>
                        <br>Eligible since: <?= format_date($employee['eligible_date']) ?>
                        <?php endif; ?>
                    </div>
                    <dl class="row mb-0">
                        <dt class="col-sm-6">Computed Age</dt>
                        <dd class="col-sm-6"><?= e($employee['computed_age']) ?></dd>
                        <dt class="col-sm-6">Years of Service</dt>
                        <dd class="col-sm-6"><?= number_format($employee['computed_years_service'], 2) ?></dd>
                        <dt class="col-sm-6">Last Computed</dt>
                        <dd class="col-sm-6"><?= format_date($employee['computed_at'], 'M d, Y H:i') ?></dd>
                    </dl>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Document Checklist -->
    <?php if ($completeness): ?>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center fw-semibold">
                <span><i class="bi bi-list-check me-2"></i>Document Checklist</span>
                <span class="badge <?= $completeness['complete'] ? 'bg-success' : 'bg-warning text-dark' ?>">
                    <?= $completeness['complete'] ? 'Complete' : 'Incomplete' ?>
                </span>
            </div>
            <div class="card-body">
                <div class="progress mb-3" style="height: 8px;" role="progressbar"
                     aria-valuenow="<?= $completeness['percentage'] ?>" aria-valuemin="0" aria-valuemax="100">
                    <div class="progress-bar bg-success" style="width: <?= $completeness['percentage'] ?>%"></div>
                </div>
                <p class="text-muted small mb-3">
                    <?= $completeness['approved'] ?> of <?= $completeness['total'] ?> documents approved
                    (<?= $completeness['percentage'] ?>%)
                </p>
                <?php foreach ($completeness['checklist'] as $item): ?>
                <div class="checklist-item">
                    <span class="checklist-icon">
                        <?php if ($item['status'] === 'approved'): ?>
                            <i class="bi bi-check-circle-fill text-success"></i>
                        <?php elseif ($item['status'] === 'pending'): ?>
                            <i class="bi bi-hourglass-split text-warning"></i>
                        <?php elseif ($item['status'] === 'rejected'): ?>
                            <i class="bi bi-x-circle-fill text-danger"></i>
                        <?php else: ?>
                            <i class="bi bi-dash-circle text-secondary"></i>
                        <?php endif; ?>
                    </span>
                    <span class="ms-2 flex-grow-1"><?= e($item['label']) ?></span>
                    <span class="badge <?= status_badge($item['status'] === 'missing' ? 'pending' : $item['status']) ?>">
                        <?= e(ucfirst($item['status'])) ?>
                    </span>
                </div>
                <?php endforeach; ?>
                <div class="mt-3">
                    <a href="<?= APP_URL ?>/documents/checklist.php?employee_id=<?= $id ?>" class="btn btn-sm btn-outline-primary">
                        Full Checklist
                    </a>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Recent Documents -->
    <div class="col-md-<?= $completeness ? '6' : '12' ?>">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center fw-semibold">
                <span><i class="bi bi-folder2-open me-2"></i>Documents</span>
                <a href="<?= APP_URL ?>/documents/list.php?employee_id=<?= $id ?>" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($docs)): ?>
                    <p class="text-muted text-center py-3">No documents uploaded yet.</p>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead class="table-light">
                            <tr><th>Type</th><th>Filename</th><th>Status</th><th>Date</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach (array_slice($docs, 0, 5) as $doc): ?>
                            <tr>
                                <td><?= e(doc_type_label($doc['document_type'])) ?></td>
                                <td>
                                    <a href="<?= APP_URL ?>/documents/view.php?id=<?= $doc['id'] ?>" target="_blank">
                                        <?= e($doc['file_name']) ?>
                                    </a>
                                </td>
                                <td><span class="badge <?= status_badge($doc['status']) ?>"><?= e(ucfirst($doc['status'])) ?></span></td>
                                <td><small><?= format_date($doc['created_at'], 'M d, Y') ?></small></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php
$content = ob_get_clean();
require_once APP_ROOT . '/resources/views/layouts/main.php';
