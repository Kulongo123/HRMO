<?php
require_once dirname(dirname(__DIR__)) . '/app/bootstrap.php';
Middleware::requireAuth();

$pageTitle  = 'Retirement Eligibility';
$mandatory  = EligibilityService::getMandatoryList();
$optional   = EligibilityService::getOptionalList();
$upcoming   = EligibilityService::getUpcoming(12);
$activeTab  = sanitize($_GET['tab'] ?? 'mandatory');

ob_start();
?>
<div class="page-header d-flex justify-content-between align-items-center">
    <h1><i class="bi bi-clipboard-check me-2 text-primary"></i>Retirement Eligibility</h1>
    <?php if (Auth::isAdmin()): ?>
    <form method="POST" action="<?= APP_URL ?>/api/run_eligibility.php">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-outline-primary btn-sm"
                data-confirm="Run eligibility computation for all active employees?">
            <i class="bi bi-arrow-clockwise me-1"></i>Recompute Now
        </button>
    </form>
    <?php endif; ?>
</div>

<!-- Summary badges -->
<div class="row g-2 mb-3">
    <div class="col-auto">
        <span class="badge bg-danger fs-6 px-3 py-2">
            <i class="bi bi-exclamation-circle me-1"></i>Mandatory: <?= count($mandatory) ?>
        </span>
    </div>
    <div class="col-auto">
        <span class="badge bg-warning text-dark fs-6 px-3 py-2">
            <i class="bi bi-info-circle me-1"></i>Optional: <?= count($optional) ?>
        </span>
    </div>
    <div class="col-auto">
        <span class="badge bg-info text-dark fs-6 px-3 py-2">
            <i class="bi bi-clock me-1"></i>Upcoming (12 mo): <?= count($upcoming) ?>
        </span>
    </div>
</div>

<!-- Tabs -->
<ul class="nav nav-tabs mb-3" role="tablist">
    <li class="nav-item">
        <a class="nav-link <?= $activeTab === 'mandatory' ? 'active' : '' ?>"
           href="?tab=mandatory">Mandatory <span class="badge bg-danger ms-1"><?= count($mandatory) ?></span></a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $activeTab === 'optional' ? 'active' : '' ?>"
           href="?tab=optional">Optional <span class="badge bg-warning text-dark ms-1"><?= count($optional) ?></span></a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $activeTab === 'upcoming' ? 'active' : '' ?>"
           href="?tab=upcoming">Upcoming <span class="badge bg-info text-dark ms-1"><?= count($upcoming) ?></span></a>
    </li>
</ul>

<?php
function eligibilityTable(array $rows, string $type): void {
    if (empty($rows)) {
        echo '<p class="text-muted text-center py-4">No employees in this category.</p>';
        return;
    }
    ?>
    <div class="table-responsive">
        <table class="table table-hover align-middle datatable">
            <thead class="table-light">
                <tr>
                    <th>Employee ID</th>
                    <th>Name</th>
                    <th>Department</th>
                    <th>Position</th>
                    <th>Age</th>
                    <th>Yrs Service</th>
                    <th>Eligible Date</th>
                    <?php if ($type === 'upcoming'): ?><th>Days Remaining</th><?php endif; ?>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row):
                    $days = isset($row['days_remaining']) ? (int)$row['days_remaining'] : null;
                    $rowClass = '';
                    if ($days !== null) {
                        $rowClass = $days <= 0 ? 'row-danger' : ($days < 90 ? 'row-warning' : 'row-success');
                    }
                ?>
                <tr class="<?= $rowClass ?>">
                    <td><code><?= e($row['employee_id']) ?></code></td>
                    <td>
                        <a href="<?= APP_URL ?>/employees/view.php?id=<?= $row['id'] ?>">
                            <?= e($row['last_name'] . ', ' . $row['first_name']) ?>
                        </a>
                    </td>
                    <td><?= e($row['department_name'] ?? '—') ?></td>
                    <td><?= e($row['position'] ?? '—') ?></td>
                    <td><?= e($row['computed_age']) ?></td>
                    <td><?= number_format($row['computed_years_service'], 1) ?></td>
                    <td><?= format_date($row['eligible_date']) ?></td>
                    <?php if ($type === 'upcoming'): ?>
                    <td>
                        <span class="fw-bold <?= $days <= 0 ? 'text-danger' : ($days < 90 ? 'text-warning' : 'text-success') ?>">
                            <?= $days <= 0 ? 'Already eligible' : number_format($days) . ' days' ?>
                        </span>
                    </td>
                    <?php endif; ?>
                    <td>
                        <a href="<?= APP_URL ?>/employees/view.php?id=<?= $row['id'] ?>"
                           class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>
                        <a href="<?= APP_URL ?>/documents/checklist.php?employee_id=<?= $row['id'] ?>"
                           class="btn btn-sm btn-outline-secondary"><i class="bi bi-list-check"></i></a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
}
?>

<div class="card">
    <div class="card-body">
        <?php if ($activeTab === 'mandatory'): ?>
            <div class="d-flex justify-content-end mb-2">
                <a href="<?= APP_URL ?>/eligibility/mandatory.php" class="btn btn-sm btn-outline-danger">
                    <i class="bi bi-download me-1"></i>Export CSV
                </a>
            </div>
            <?php eligibilityTable($mandatory, 'mandatory'); ?>
        <?php elseif ($activeTab === 'optional'): ?>
            <div class="d-flex justify-content-end mb-2">
                <a href="<?= APP_URL ?>/eligibility/optional.php" class="btn btn-sm btn-outline-warning">
                    <i class="bi bi-download me-1"></i>Export CSV
                </a>
            </div>
            <?php eligibilityTable($optional, 'optional'); ?>
        <?php else: ?>
            <?php eligibilityTable($upcoming, 'upcoming'); ?>
        <?php endif; ?>
    </div>
</div>
<?php
$content = ob_get_clean();
require_once APP_ROOT . '/resources/views/layouts/main.php';
