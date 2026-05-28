<?php
require_once dirname(dirname(__DIR__)) . '/app/bootstrap.php';
Middleware::requireAuth();

$employeeId = (int) ($_GET['employee_id'] ?? 0);
$employee   = Employee::getWithEligibility($employeeId);
if (!$employee) abort(404, 'Employee not found.');

$eligType     = $employee['eligibility_type'] ?? 'none';
$completeness = null;
if ($eligType !== 'none') {
    $completeness = DocumentService::getCompleteness($employeeId, $eligType);
}

$pageTitle = 'Document Checklist — ' . $employee['last_name'] . ', ' . $employee['first_name'];
ob_start();
?>
<div class="page-header d-flex justify-content-between align-items-center">
    <h1><i class="bi bi-list-check me-2 text-primary"></i>Document Checklist</h1>
    <div class="d-flex gap-2">
        <a href="<?= APP_URL ?>/employees/view.php?id=<?= $employeeId ?>" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Back to Profile
        </a>
        <a href="<?= APP_URL ?>/documents/upload.php?employee_id=<?= $employeeId ?>" class="btn btn-primary btn-sm">
            <i class="bi bi-upload me-1"></i>Upload Document
        </a>
    </div>
</div>

<!-- Employee Info -->
<div class="card mb-3">
    <div class="card-body py-2">
        <div class="row align-items-center">
            <div class="col-md-6">
                <strong><?= e($employee['last_name'] . ', ' . $employee['first_name']) ?></strong>
                <span class="text-muted ms-2"><code><?= e($employee['employee_id']) ?></code></span>
                <span class="ms-2 text-muted small"><?= e($employee['department_name'] ?? '') ?></span>
            </div>
            <div class="col-md-6 text-md-end">
                <span class="me-2">Retirement Type:</span>
                <?php if ($eligType === 'none'): ?>
                    <span class="badge bg-secondary">Not Yet Eligible</span>
                <?php else: ?>
                    <span class="badge <?= eligibility_badge($eligType) ?>"><?= e(ucfirst($eligType)) ?></span>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if ($eligType === 'none'): ?>
    <div class="alert alert-secondary">
        <i class="bi bi-info-circle me-2"></i>
        This employee is not yet eligible for retirement. Document checklist is not applicable.
    </div>
<?php else: ?>

<!-- Completion Summary -->
<div class="card mb-3">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="fw-semibold">Overall Completion</span>
            <span class="badge fs-6 <?= $completeness['complete'] ? 'bg-success' : 'bg-warning text-dark' ?>">
                <?= $completeness['complete'] ? '✓ Complete' : '⚠ Incomplete' ?>
            </span>
        </div>
        <div class="progress mb-2" style="height: 12px;" role="progressbar"
             aria-valuenow="<?= $completeness['percentage'] ?>" aria-valuemin="0" aria-valuemax="100"
             aria-label="Document completion <?= $completeness['percentage'] ?>%">
            <div class="progress-bar bg-success" style="width: <?= $completeness['percentage'] ?>%"></div>
        </div>
        <p class="text-muted small mb-0">
            <?= $completeness['approved'] ?> of <?= $completeness['total'] ?> required documents approved
            (<?= $completeness['percentage'] ?>%)
        </p>
    </div>
</div>

<!-- Checklist -->
<div class="card">
    <div class="card-header fw-semibold">
        <i class="bi bi-file-earmark-check me-2"></i>
        Required Documents for <?= e(ucfirst($eligType)) ?> Retirement
    </div>
    <div class="card-body p-0">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width:40px;"></th>
                    <th>Document</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($completeness['checklist'] as $item): ?>
                <tr>
                    <td class="text-center">
                        <?php if ($item['status'] === 'approved'): ?>
                            <i class="bi bi-check-circle-fill text-success fs-5" aria-label="Approved"></i>
                        <?php elseif ($item['status'] === 'pending'): ?>
                            <i class="bi bi-hourglass-split text-warning fs-5" aria-label="Pending review"></i>
                        <?php elseif ($item['status'] === 'rejected'): ?>
                            <i class="bi bi-x-circle-fill text-danger fs-5" aria-label="Rejected"></i>
                        <?php else: ?>
                            <i class="bi bi-dash-circle text-secondary fs-5" aria-label="Missing"></i>
                        <?php endif; ?>
                    </td>
                    <td class="fw-semibold"><?= e($item['label']) ?></td>
                    <td>
                        <?php
                        $badgeMap = [
                            'approved' => 'bg-success',
                            'pending'  => 'bg-warning text-dark',
                            'rejected' => 'bg-danger',
                            'missing'  => 'bg-secondary',
                        ];
                        $badgeClass = $badgeMap[$item['status']] ?? 'bg-secondary';
                        $statusLabel = match($item['status']) {
                            'approved' => 'Submitted & Approved',
                            'pending'  => 'Submitted (Pending Review)',
                            'rejected' => 'Submitted (Rejected)',
                            default    => 'Missing',
                        };
                        ?>
                        <span class="badge <?= $badgeClass ?>"><?= e($statusLabel) ?></span>
                    </td>
                    <td>
                        <?php if ($item['status'] === 'missing' || $item['status'] === 'rejected'): ?>
                            <a href="<?= APP_URL ?>/documents/upload.php?employee_id=<?= $employeeId ?>"
                               class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-upload me-1"></i>Upload
                            </a>
                        <?php elseif ($item['status'] === 'pending' && Auth::isAdmin()): ?>
                            <a href="<?= APP_URL ?>/documents/list.php?employee_id=<?= $employeeId ?>&document_type=<?= $item['document_type'] ?>&status=pending"
                               class="btn btn-sm btn-outline-warning">
                                <i class="bi bi-check2-square me-1"></i>Review
                            </a>
                        <?php else: ?>
                            <a href="<?= APP_URL ?>/documents/list.php?employee_id=<?= $employeeId ?>&document_type=<?= $item['document_type'] ?>"
                               class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-eye me-1"></i>View
                            </a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php
$content = ob_get_clean();
require_once APP_ROOT . '/resources/views/layouts/main.php';
