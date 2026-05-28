<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
Middleware::requireAuth();

$pageTitle = 'Dashboard';
$summary   = AnalyticsService::getDashboardSummary();
$deptBreak = AnalyticsService::getDepartmentBreakdown();
$upcoming  = EligibilityService::getUpcoming(12);

// Recent audit logs (admin only)
$recentActivity = [];
if (Auth::isAdmin()) {
    $recentActivity = Database::fetchAll(
        'SELECT al.*, u.full_name AS user_name
         FROM audit_logs al
         LEFT JOIN users u ON u.id = al.user_id
         ORDER BY al.created_at DESC
         LIMIT 10'
    );
}

// Chart data
$deptLabels   = array_column($deptBreak, 'department');
$deptUpcoming = array_column($deptBreak, 'upcoming');

ob_start();
?>
<!-- Page Header -->
<div class="page-header d-flex justify-content-between align-items-center">
    <h1><i class="bi bi-speedometer2 me-2 text-primary"></i>Dashboard</h1>
    <span class="text-muted small">Last updated: <?= date('M d, Y H:i') ?></span>
</div>

<!-- Summary Cards -->
<div class="row g-3 mb-4 row-cols-1 row-cols-sm-2 row-cols-xl-5">
    <div class="col">
        <a href="<?= APP_URL ?>/employees/index.php" class="text-decoration-none">
            <div class="card stat-card bg-primary text-white h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon"><i class="bi bi-people-fill"></i></div>
                    <div>
                        <div class="stat-value"><?= number_format($summary['total_active']) ?></div>
                        <div class="stat-label">Active Employees</div>
                    </div>
                </div>
            </div>
        </a>
    </div>
    <div class="col">
        <a href="<?= APP_URL ?>/eligibility/mandatory.php" class="text-decoration-none">
            <div class="card stat-card bg-danger text-white h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon"><i class="bi bi-exclamation-circle-fill"></i></div>
                    <div>
                        <div class="stat-value"><?= number_format($summary['mandatory_count']) ?></div>
                        <div class="stat-label">Mandatory Eligible</div>
                    </div>
                </div>
            </div>
        </a>
    </div>
    <div class="col">
        <a href="<?= APP_URL ?>/eligibility/optional.php" class="text-decoration-none">
            <div class="card stat-card bg-warning text-dark h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon"><i class="bi bi-info-circle-fill"></i></div>
                    <div>
                        <div class="stat-value"><?= number_format($summary['optional_count']) ?></div>
                        <div class="stat-label">Optional Eligible</div>
                    </div>
                </div>
            </div>
        </a>
    </div>
    <div class="col">
        <a href="<?= APP_URL ?>/eligibility/upcoming.php" class="text-decoration-none">
            <div class="card stat-card bg-info text-dark h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon"><i class="bi bi-clock-fill"></i></div>
                    <div>
                        <div class="stat-value"><?= number_format($summary['upcoming_12mo']) ?></div>
                        <div class="stat-label">Upcoming (12 mo)</div>
                    </div>
                </div>
            </div>
        </a>
    </div>
    <div class="col">
        <a href="<?= APP_URL ?>/documents/list.php?status=pending" class="text-decoration-none">
            <div class="card stat-card bg-secondary text-white h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon"><i class="bi bi-file-earmark-text-fill"></i></div>
                    <div>
                        <div class="stat-value"><?= number_format($summary['pending_documents']) ?></div>
                        <div class="stat-label">Pending Documents</div>
                    </div>
                </div>
            </div>
        </a>
    </div>
</div>

<!-- Charts Row -->
<div class="row g-3 mb-4">
    <!-- Eligibility Doughnut -->
    <div class="col-md-5">
        <div class="card h-100">
            <div class="card-header fw-semibold">
                <i class="bi bi-pie-chart me-2"></i>Eligibility Distribution
            </div>
            <div class="card-body d-flex align-items-center justify-content-center">
                <div class="chart-container" style="height:260px; width:100%;">
                    <canvas id="eligibilityChart" aria-label="Eligibility distribution chart" role="img"></canvas>
                </div>
            </div>
        </div>
    </div>
    <!-- Department Bar -->
    <div class="col-md-7">
        <div class="card h-100">
            <div class="card-header fw-semibold">
                <i class="bi bi-bar-chart me-2"></i>Upcoming Retirees by Department
            </div>
            <div class="card-body">
                <div class="chart-container" style="height:260px;">
                    <canvas id="deptChart" aria-label="Department breakdown chart" role="img"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Upcoming Retirees Table -->
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center fw-semibold">
        <span><i class="bi bi-clock me-2"></i>Eligible &amp; Upcoming Retirees (Next 12 Months)</span>
        <a href="<?= APP_URL ?>/eligibility/upcoming.php" class="btn btn-sm btn-outline-primary">View All</a>
    </div>
    <div class="card-body p-0">
        <?php if (empty($upcoming)): ?>
            <p class="text-muted text-center py-4">No employees retiring within the next 12 months.</p>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Employee</th>
                        <th>Department</th>
                        <th>Type</th>
                        <th>Eligible Date</th>
                        <th>Days Remaining</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (array_slice($upcoming, 0, 10) as $row): ?>
                    <tr class="<?= (int)$row['days_remaining'] <= 0 ? 'row-danger' : ((int)$row['days_remaining'] < 90 ? 'row-warning' : 'row-success') ?>">
                        <td>
                            <a href="<?= APP_URL ?>/employees/view.php?id=<?= $row['id'] ?>">
                                <?= e($row['last_name'] . ', ' . $row['first_name']) ?>
                            </a>
                            <br><small class="text-muted"><?= e($row['employee_id']) ?></small>
                        </td>
                        <td><?= e($row['department_name'] ?? '—') ?></td>
                        <td>
                            <span class="badge <?= eligibility_badge($row['eligibility_type']) ?>">
                                <?= e(ucfirst($row['eligibility_type'])) ?>
                            </span>
                        </td>
                        <td><?= format_date($row['eligible_date']) ?></td>
                        <td>
                            <?php $days = (int)$row['days_remaining']; ?>
                            <span class="fw-bold <?= $days <= 0 ? 'text-danger' : ($days < 90 ? 'text-warning' : 'text-success') ?>">
                                <?= $days <= 0 ? 'Already eligible' : number_format($days) . ' days' ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Recent Activity (admin only) -->
<?php if (Auth::isAdmin() && !empty($recentActivity)): ?>
<div class="card mb-4">
    <div class="card-header fw-semibold">
        <i class="bi bi-activity me-2"></i>Recent Activity
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm mb-0">
                <thead class="table-light">
                    <tr><th>Action</th><th>Table</th><th>User</th><th>Time</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($recentActivity as $log): ?>
                    <tr>
                        <td><span class="badge bg-secondary"><?= e($log['action']) ?></span></td>
                        <td><?= e($log['table_name']) ?></td>
                        <td><?= e($log['user_name'] ?? 'System') ?></td>
                        <td><small class="text-muted"><?= format_date($log['created_at'], 'M d, Y H:i') ?></small></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<?php
$content = ob_get_clean();

$scripts = '<script>
const eligData = {
    mandatory: ' . $summary['mandatory_count'] . ',
    optional:  ' . $summary['optional_count'] . ',
    upcoming:  ' . $summary['upcoming_12mo'] . ',
    none:      ' . $summary['not_eligible'] . '
};
const deptLabels   = ' . json_encode($deptLabels) . ';
const deptUpcoming = ' . json_encode($deptUpcoming) . ';

// Doughnut chart
new Chart(document.getElementById("eligibilityChart"), {
    type: "doughnut",
    data: {
        labels: ["Mandatory", "Optional", "Upcoming (12mo)", "Not Yet Eligible"],
        datasets: [{
            data: [eligData.mandatory, eligData.optional, eligData.upcoming, eligData.none],
            backgroundColor: ["#dc3545","#fd7e14","#0dcaf0","#6c757d"],
            borderWidth: 2
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { position: "bottom" } }
    }
});

// Department bar chart
new Chart(document.getElementById("deptChart"), {
    type: "bar",
    data: {
        labels: deptLabels,
        datasets: [{
            label: "Upcoming Retirees",
            data: deptUpcoming,
            backgroundColor: "#0d6efd",
            borderRadius: 4
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
    }
});
</script>';

require_once dirname(__DIR__) . '/resources/views/layouts/main.php';
