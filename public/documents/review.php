<?php
require_once dirname(dirname(__DIR__)) . '/app/bootstrap.php';
Middleware::requireRole('hr_admin');

$id  = (int) ($_GET['id'] ?? 0);
$doc = DocumentService::findById($id);
if (!$doc) abort(404, 'Document not found.');
if ($doc['status'] !== 'pending') {
    flash('warning', 'This document has already been reviewed.');
    redirect(APP_URL . '/documents/list.php');
}

$pageTitle = 'Review Document';
$errors    = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Middleware::verifyCsrf();
    $action = sanitize($_POST['action'] ?? '');

    try {
        if ($action === 'approve') {
            DocumentService::approve($id, Auth::id());
            flash('success', 'Document approved successfully.');
            redirect(APP_URL . '/documents/list.php?employee_id=' . $doc['employee_id']);
        } elseif ($action === 'reject') {
            $reason = sanitize($_POST['rejection_reason'] ?? '');
            DocumentService::reject($id, Auth::id(), $reason);
            flash('success', 'Document rejected.');
            redirect(APP_URL . '/documents/list.php?employee_id=' . $doc['employee_id']);
        }
    } catch (InvalidArgumentException $e) {
        $errors['rejection_reason'] = $e->getMessage();
    } catch (LogicException $e) {
        flash('error', $e->getMessage(), 'error');
        redirect(APP_URL . '/documents/list.php');
    }
}

ob_start();
?>
<div class="page-header d-flex justify-content-between align-items-center">
    <h1><i class="bi bi-check2-square me-2 text-primary"></i>Review Document</h1>
    <a href="<?= APP_URL ?>/documents/list.php?status=pending" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Back to List
    </a>
</div>

<div class="row g-3">
    <!-- Document Preview -->
    <div class="col-md-7">
        <div class="card h-100">
            <div class="card-header fw-semibold">
                <i class="bi bi-file-earmark me-2"></i>Document Preview
            </div>
            <div class="card-body p-0" style="min-height: 500px;">
                <?php if ($doc['mime_type'] === 'application/pdf'): ?>
                    <iframe src="<?= APP_URL ?>/documents/view.php?id=<?= $id ?>"
                            width="100%" height="500" style="border:none;"
                            title="Document preview"></iframe>
                <?php else: ?>
                    <div class="text-center p-3">
                        <img src="<?= APP_URL ?>/documents/view.php?id=<?= $id ?>"
                             alt="Document: <?= e($doc['file_name']) ?>"
                             class="img-fluid" style="max-height: 500px;">
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Review Panel -->
    <div class="col-md-5">
        <!-- Document Info -->
        <div class="card mb-3">
            <div class="card-header fw-semibold"><i class="bi bi-info-circle me-2"></i>Document Info</div>
            <div class="card-body">
                <dl class="row mb-0 small">
                    <dt class="col-sm-5">Employee</dt>
                    <dd class="col-sm-7">
                        <a href="<?= APP_URL ?>/employees/view.php?id=<?= $doc['employee_id'] ?>">
                            <?= e($doc['last_name'] . ', ' . $doc['first_name']) ?>
                        </a>
                    </dd>
                    <dt class="col-sm-5">Document Type</dt>
                    <dd class="col-sm-7"><?= e(doc_type_label($doc['document_type'])) ?></dd>
                    <dt class="col-sm-5">Filename</dt>
                    <dd class="col-sm-7"><?= e($doc['file_name']) ?></dd>
                    <dt class="col-sm-5">File Size</dt>
                    <dd class="col-sm-7"><?= number_format($doc['file_size'] / 1024, 1) ?> KB</dd>
                    <dt class="col-sm-5">Uploaded By</dt>
                    <dd class="col-sm-7"><?= e($doc['uploader_name'] ?? '—') ?></dd>
                    <dt class="col-sm-5">Upload Date</dt>
                    <dd class="col-sm-7"><?= format_date($doc['created_at'], 'M d, Y H:i') ?></dd>
                    <dt class="col-sm-5">Status</dt>
                    <dd class="col-sm-7"><span class="badge <?= status_badge($doc['status']) ?>"><?= e(ucfirst($doc['status'])) ?></span></dd>
                </dl>
            </div>
        </div>

        <!-- Review Actions -->
        <div class="card">
            <div class="card-header fw-semibold"><i class="bi bi-pencil-square me-2"></i>Review Decision</div>
            <div class="card-body">
                <form method="POST" action="">
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label for="rejection_reason" class="form-label fw-semibold">
                            Rejection Reason <span class="text-muted small">(required if rejecting)</span>
                        </label>
                        <textarea class="form-control <?= isset($errors['rejection_reason']) ? 'is-invalid' : '' ?>"
                                  id="rejection_reason" name="rejection_reason" rows="4"
                                  placeholder="Explain why this document is being rejected…"></textarea>
                        <?php if (isset($errors['rejection_reason'])): ?>
                            <div class="invalid-feedback"><?= e($errors['rejection_reason']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" name="action" value="approve"
                                class="btn btn-success"
                                data-confirm="Approve this document?">
                            <i class="bi bi-check-lg me-1"></i>Approve Document
                        </button>
                        <button type="submit" name="action" value="reject"
                                class="btn btn-danger"
                                data-confirm="Reject this document? A reason is required.">
                            <i class="bi bi-x-lg me-1"></i>Reject Document
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php
$content = ob_get_clean();
require_once APP_ROOT . '/resources/views/layouts/main.php';
