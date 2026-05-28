<?php
require_once dirname(dirname(__DIR__)) . '/app/bootstrap.php';
Middleware::requireAuth();

$pageTitle = 'Department Breakdown';
$breakdown = AnalyticsService::getDepartmentBreakdown();

$deptNames = array_column($breakdown, 'department');
$mandatory = array_map('intval', array_column($breakdown, 'mandatory'));
$optional  = array_map('intval', array_column($breakdown, 'optional'));
$upcoming  = array_map('intval', array_column($breakdown, 'upcoming'));

ob_start();
?>
<div class="page-header">
    <h1><i class="bi bi-diagram-3 me-2 text-primary"></i>Department Breakdown</h1>
</div>

<div class="row g-3">
    <!-- Chart -->
    <div class="col-12">
        <div class="card">
            <div class="card-header fw-semibold">
                <i class="bi bi-bar-chart me-2"></i>Retirement Eligibility by Department
            </div>
            <div class="card-body">
                <div class="chart-container" style="height: 350px;">
                    <canvas id="deptChart" aria-label="Department breakdown bar chart" role="img"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Table -->
    <div class="col-12">
        <div class="card">
            <div class="card-header fw-semibold">
                <i class="bi bi-table me-2"></i>Department Summary
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle datatable mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Department</th>
                                <th>Mandatory</th>
                                <th>Optional</th>
                                <th>Upcoming (12 mo)</th>
                                <th>Total Eligible</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($breakdown as $row): ?>
                            <tr>
                                <td><strong><?= e($row['department']) ?></strong></td>
                                <td>
                                    <?php if ($row['mandatory'] > 0): ?>
                                        <span class="badge bg-danger"><?= $row['mandatory'] ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">0</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($row['optional'] > 0): ?>
                                        <span class="badge bg-warning text-dark"><?= $row['optional'] ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">0</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($row['upcoming'] > 0): ?>
                                        <span class="badge bg-info text-dark"><?= $row['upcoming'] ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">0</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong><?= (int)$row['mandatory'] + (int)$row['optional'] ?></strong>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
$scripts = '<script>
new Chart(document.getElementById("deptChart"), {
    type: "bar",
    data: {
        labels: ' . json_encode($deptNames) . ',
        datasets: [
            {
                label: "Mandatory",
                data: ' . json_encode($mandatory) . ',
                backgroundColor: "#dc3545",
                borderRadius: 4
            },
            {
                label: "Optional",
                data: ' . json_encode($optional) . ',
                backgroundColor: "#fd7e14",
                borderRadius: 4
            },
            {
                label: "Upcoming (12mo)",
                data: ' . json_encode($upcoming) . ',
                backgroundColor: "#0dcaf0",
                borderRadius: 4
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { position: "top" } },
        scales: {
            x: { stacked: false },
            y: { beginAtZero: true, ticks: { stepSize: 1 } }
        }
    }
});
</script>';
require_once APP_ROOT . '/resources/views/layouts/main.php';
