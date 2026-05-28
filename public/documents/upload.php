<?php
require_once dirname(dirname(__DIR__)) . '/app/bootstrap.php';
Middleware::requireAuth();

$pageTitle   = 'Upload Document';
$departments = Employee::getDepartments();
$errors      = [];
$preselected = (int) ($_GET['employee_id'] ?? 0);
$preEmployee = $preselected ? Employee::findById($preselected) : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Middleware::verifyCsrf();

    $employeeId   = (int) ($_POST['employee_id'] ?? 0);
    $documentType = sanitize($_POST['document_type'] ?? '');
    $file         = $_FILES['document_file'] ?? null;

    if (!$employeeId) $errors['employee_id']   = 'Please select an employee.';
    if (!$documentType) $errors['document_type'] = 'Please select a document type.';
    if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) $errors['document_file'] = 'Please select a file to upload.';
    elseif ($file['error'] !== UPLOAD_ERR_OK) $errors['document_file'] = 'Upload error. Please try again.';

    if (empty($errors)) {
        try {
            $docId = DocumentService::upload($file, $employeeId, $documentType, Auth::id());
            flash('success', 'Document uploaded successfully and is pending review.');
            redirect(APP_URL . '/documents/list.php?employee_id=' . $employeeId);
        } catch (InvalidArgumentException $e) {
            $errors['document_file'] = $e->getMessage();
        } catch (RuntimeException $e) {
            $errors['document_file'] = 'Storage error: ' . $e->getMessage();
        }
    }
}

ob_start();
?>
<div class="page-header">
    <h1><i class="bi bi-upload me-2 text-primary"></i>Upload Document</h1>
</div>

<div class="card" style="max-width: 600px;">
    <div class="card-body">
        <form method="POST" action="" enctype="multipart/form-data" class="needs-validation" novalidate>
            <?= csrf_field() ?>

            <!-- Employee Search -->
            <div class="mb-3">
                <label for="employee_id" class="form-label fw-semibold">Employee <span class="text-danger">*</span></label>
                <?php if ($preEmployee): ?>
                    <input type="hidden" name="employee_id" value="<?= $preEmployee['id'] ?>">
                    <div class="form-control bg-light">
                        <?= e($preEmployee['last_name'] . ', ' . $preEmployee['first_name']) ?>
                        <small class="text-muted ms-2"><?= e($preEmployee['employee_id']) ?></small>
                    </div>
                <?php else: ?>
                    <select class="form-select <?= isset($errors['employee_id']) ? 'is-invalid' : '' ?>"
                            id="employee_id" name="employee_id" required>
                        <option value="">Select employee…</option>
                        <?php
                        $allEmployees = Employee::getAllActive();
                        foreach ($allEmployees as $emp):
                        ?>
                        <option value="<?= $emp['id'] ?>" <?= (int)($_POST['employee_id'] ?? 0) === (int)$emp['id'] ? 'selected' : '' ?>>
                            <?= e($emp['last_name'] . ', ' . $emp['first_name'] . ' (' . $emp['employee_id'] . ')') ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['employee_id'])): ?>
                        <div class="invalid-feedback"><?= e($errors['employee_id']) ?></div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <!-- Document Type -->
            <div class="mb-3">
                <label for="document_type" class="form-label fw-semibold">Document Type <span class="text-danger">*</span></label>
                <select class="form-select <?= isset($errors['document_type']) ? 'is-invalid' : '' ?>"
                        id="document_type" name="document_type" required>
                    <option value="">Select type…</option>
                    <?php foreach (DOCUMENT_TYPE_LABELS as $key => $label): ?>
                    <option value="<?= $key ?>" <?= ($_POST['document_type'] ?? '') === $key ? 'selected' : '' ?>>
                        <?= e($label) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['document_type'])): ?>
                    <div class="invalid-feedback"><?= e($errors['document_type']) ?></div>
                <?php endif; ?>
            </div>

            <!-- File Input -->
            <div class="mb-4">
                <label for="document_file" class="form-label fw-semibold">File <span class="text-danger">*</span></label>
                <input type="file" class="form-control <?= isset($errors['document_file']) ? 'is-invalid' : '' ?>"
                       id="document_file" name="document_file"
                       accept=".pdf,.jpg,.jpeg,.png" required>
                <div class="form-text">Accepted: PDF, JPG, PNG. Maximum size: 10 MB.</div>
                <div id="file-feedback" class="text-danger small mt-1"></div>
                <?php if (isset($errors['document_file'])): ?>
                    <div class="invalid-feedback"><?= e($errors['document_file']) ?></div>
                <?php endif; ?>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-upload me-1"></i>Upload Document
                </button>
                <a href="<?= APP_URL ?>/documents/list.php" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>
<?php
$content = ob_get_clean();
require_once APP_ROOT . '/resources/views/layouts/main.php';
