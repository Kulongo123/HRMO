<?php
require_once dirname(dirname(__DIR__)) . '/app/bootstrap.php';
Middleware::requireAuth();

$pageTitle = 'Document List';
$page      = current_page();
$filters   = [
    'employee_id'   => (int) ($_GET['employee_id'] ?? 0) ?: null,
    'document_type' => sanitize($_GET['document_type'] ?? ''),
    'status'        => sanitize($_GET['status'] ?? ''),
];
$filters = array_filter($filters);

$result       = DocumentService::listAll($filters, $page);
$docs         = $result['data'];
$totalRecords = $result['total'];
$totalPages   = total_pages($totalRecords);
$employees    = Employee::getAllActive();

$queryParams = array_filter([
    'employee_id'   => $filters['employee_id'] ?? '',
    'document_type' => $filters['document_type'] ?? '',
    'status'        => $filters['status'] ?? '',
]);

ob_start();
?>
<div class="page-header d-flex justify-content-between align-items-center">
    <h1><i class="bi bi-folder2-open me-2 text-primary"></i>Document List</h1>
    <a href="<?= APP_URL ?>/documents/upload.php" class="btn btn-primary btn-sm">
        <i class="bi bi-upload me-1"></i>Upload Document
    </a>
</div>

<!-- Filters -->
<div class="card mb-3">
    <div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label for="employee_id" class="form-label small fw-semibold">Employee</label>
                <select class="form-select form-select-sm" id="employee_id" name="employee_id">
                    <option value="">All Employees</option>
                    <?php foreach ($employees as $emp): ?>
                    <option value="<?= $emp['id'] ?>" <?= ($filters['employee_id'] ?? 0) == $emp['id'] ? 'selected' : '' ?>>
                        <?= e($emp['last_name'] . ', ' . $emp['first_name']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label for="document_type" class="form-label small fw-semibold">Document Type</label>
                <select class="form-select form-select-sm" id="document_type" name="document_type">
                    <option value="">All Types</option>
                    <?php foreach (DOCUMENT_TYPE_LABELS as $key => $label): ?>
                    <option value="<?= $key ?>" <?= ($filters['document_type'] ?? '') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label for="status" class="form-label small fw-semibold">Status</label>
                <select class="form-select form-select-sm" id="status" name="status">
                    <option value="">All Statuses</option>
                    <option value="pending"  <?= ($filters['status'] ?? '') === 'pending'  ? 'selected' : '' ?>>Pending</option>
                    <option value="approved" <?= ($filters['status'] ?? '') === 'approved' ? 'selected' : '' ?>>Approved</option>
                    <option value="rejected" <?= ($filters['status'] ?? '') === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                </select>
            </div>
            <div class="col-auto d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm">Filter</button>
                <a href="<?= APP_URL ?>/documents/list.php" class="btn btn-outline-secondary btn-sm">Clear</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header fw-semibold">
        <?= number_format($totalRecords) ?> document<?= $totalRecords !== 1 ? 's' : '' ?> found
    </div>
    <div class="card-body p-0">
        <?php if (empty($docs)): ?>
            <p class="text-muted text-center py-5">No documents found.</p>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Employee</th><th>Document Type</th><th>Filename</th>
                        <th>Uploaded</th><th>Status</th><th>Reviewed By</th><th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($docs as $doc): ?>
                    <tr>
                        <td>
                            <a href="<?= APP_URL ?>/employees/view.php?id=<?= $doc['employee_id'] ?>">
                                <?= e($doc['last_name'] . ', ' . $doc['first_name']) ?>
                            </a>
                            <br><small class="text-muted"><?= e($doc['emp_code']) ?></small>
                        </td>
                        <td><?= e(doc_type_label($doc['document_type'])) ?></td>
                        <td>
                            <a href="<?= APP_URL ?>/documents/view.php?id=<?= $doc['id'] ?>" target="_blank">
                                <i class="bi bi-file-earmark me-1"></i><?= e($doc['file_name']) ?>
                            </a>
                            <br><small class="text-muted"><?= number_format($doc['file_size'] / 1024, 1) ?> KB</small>
                        </td>
                        <td>
                            <small><?= format_date($doc['created_at'], 'M d, Y') ?></small>
                            <br><small class="text-muted"><?= e($doc['uploader_name'] ?? '—') ?></small>
                        </td>
                        <td>
                            <span class="badge <?= status_badge($doc['status']) ?>">
                                <?= e(ucfirst($doc['status'])) ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($doc['reviewed_by']): ?>
                                <small><?= e($doc['reviewer_name']) ?></small>
                                <br><small class="text-muted"><?= format_date($doc['reviewed_at'], 'M d, Y') ?></small>
                            <?php else: ?>
                                <small class="text-muted">—</small>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <a href="<?= APP_URL ?>/documents/view.php?id=<?= $doc['id'] ?>"
                               class="btn btn-sm btn-outline-primary" target="_blank" title="View">
                                <i class="bi bi-eye"></i>
                            </a>
                            <?php if (Auth::isAdmin() && $doc['status'] === 'pending'): ?>
                            <a href="<?= APP_URL ?>/documents/review.php?id=<?= $doc['id'] ?>"
                               class="btn btn-sm btn-outline-success" title="Review">
                                <i class="bi bi-check2-square"></i>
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

<?php
$content      = ob_get_clean();
$currentPage  = $page;
ob_start();
require_once APP_ROOT . '/resources/views/components/pagination.php';
$content .= ob_get_clean();
require_once APP_ROOT . '/resources/views/layouts/main.php';
