<?php
require_once dirname(dirname(__DIR__)) . '/app/bootstrap.php';
Middleware::requireAuth();

$horizon = (int) ($_GET['horizon'] ?? 12);
$horizon = in_array($horizon, [3, 6, 12, 24]) ? $horizon : 12;
$rows    = EligibilityService::getUpcoming($horizon);

$pageTitle = 'Upcoming Retirees';
ob_start();
?>
<div class="page-header d-flex justify-content-between align-items-center">
    <h1><i class="bi bi-clock me-2 text-info"></i>Upcoming Retirees</h1>
</div>

<div class="card mb-3">
    <div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label for="horizon" class="form-label small fw-semibold">Forecast Horizon</label>
                <select class="form-select form-select-sm" id="horizon" name="horizon" onchange="this.form.submit()">
                    <option value="3"  <?= $horizon === 3  ? 'selected' : '' ?>>Next 3 months</option>
                    <option value="6"  <?= $horizon === 6  ? 'selected' : '' ?>>Next 6 months</option>
                    <option value="12" <?= $horizon === 12 ? 'selected' : '' ?>>Next 12 months</option>
                    <option value="24" <?= $horizon === 24 ? 'selected' : '' ?>>Next 24 months</option>
                </select>
            </div>
        </form>
    </div>
</div>

<!-- Legend -->
<div class="d-flex gap-3 mb-3 small">
    <span><span class="badge bg-danger">Red</span> &lt; 30 days</span>
    <span><span class="badge bg-warning text-dark">Orange</span> 30–90 days</span>
    <span><span class="badge bg-success">Green</span> &gt; 90 days</span>
</div>

<div class="alert alert-info">
    <i class="bi bi-clock me-2"></i>
    <strong><?= count($rows) ?> employee<?= count($rows) !== 1 ? 's' : '' ?></strong>
    are eligible or will reach retirement eligibility within the next <?= $horizon ?> months.
    <span class="text-muted small">(Includes already-eligible employees still on active status.)</span>
</div>

<div class="card">
    <div class="card-body p-0">
        <?php if (empty($rows)): ?>
            <p class="text-muted text-center py-4">No employees reaching eligibility within this period.</p>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle datatable mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Employee ID</th><th>Name</th><th>Department</th>
                        <th>Type</th><th>Age</th><th>Yrs Service</th>
                        <th>Eligible Date</th><th>Days Remaining</th><th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row):
                        $days = (int) $row['days_remaining'];
                        // Already eligible (past date) = red, < 90 days = orange, else green
                        $rowClass = $days <= 0 ? 'row-danger' : ($days < 90 ? 'row-warning' : 'row-success');
                    ?>
                    <tr class="<?= $rowClass ?>">
                        <td><code><?= e($row['employee_id']) ?></code></td>
                        <td><a href="<?= APP_URL ?>/employees/view.php?id=<?= $row['id'] ?>"><?= e($row['last_name'] . ', ' . $row['first_name']) ?></a></td>
                        <td><?= e($row['department_name'] ?? '—') ?></td>
                        <td><span class="badge <?= eligibility_badge($row['eligibility_type']) ?>"><?= e(ucfirst($row['eligibility_type'])) ?></span></td>
                        <td><?= e($row['computed_age']) ?></td>
                        <td><?= number_format($row['computed_years_service'], 1) ?></td>
                        <td><?= format_date($row['eligible_date']) ?></td>
                        <td>
                            <span class="fw-bold <?= $days <= 0 ? 'text-danger' : ($days < 90 ? 'text-warning' : 'text-success') ?>">
                                <?= $days <= 0 ? 'Already eligible (' . abs($days) . ' days ago)' : number_format($days) . ' days' ?>
                            </span>
                        </td>
                        <td>
                            <a href="<?= APP_URL ?>/employees/view.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>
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
