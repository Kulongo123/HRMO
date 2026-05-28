<?php
require_once dirname(dirname(__DIR__)) . '/app/bootstrap.php';
Middleware::requireAuth();

$pageTitle = 'Retirement Trends';
$trends    = AnalyticsService::getRetirementTrends(5);

$years     = array_column($trends, 'year');
$mandatory = array_column($trends, 'mandatory');
$optional  = array_column($trends, 'optional');

ob_start();
?>
<div class="page-header">
    <h1><i class="bi bi-bar-chart-line me-2 text-primary"></i>Retirement Trends</h1>
</div>

<div class="row g-3">
    <!-- Chart -->
    <div class="col-12">
        <div class="card">
            <div class="card-header fw-semibold">
                <i class="bi bi-graph-up me-2"></i>Retirement Eligibility by Year (Past 5 Years)
            </div>
            <div class="card-body">
                <div class="chart-container" style="height: 350px;">
                    <canvas id="trendsChart" aria-label="Retirement trends line chart" role="img"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Data Table -->
    <div class="col-12">
        <div class="card">
            <div class="card-header fw-semibold">
                <i class="bi bi-table me-2"></i>Year-by-Year Breakdown
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Year</th>
                                <th>Mandatory Eligible</th>
                                <th>Optional Eligible</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($trends as $row): ?>
                            <tr>
                                <td><strong><?= e($row['year']) ?></strong></td>
                                <td>
                                    <span class="badge bg-danger me-1"><?= $row['mandatory'] ?></span>
                                    <?= $row['mandatory'] ?>
                                </td>
                                <td>
                                    <span class="badge bg-warning text-dark me-1"><?= $row['optional'] ?></span>
                                    <?= $row['optional'] ?>
                                </td>
                                <td><strong><?= $row['mandatory'] + $row['optional'] ?></strong></td>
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
new Chart(document.getElementById("trendsChart"), {
    type: "line",
    data: {
        labels: ' . json_encode($years) . ',
        datasets: [
            {
                label: "Mandatory",
                data: ' . json_encode($mandatory) . ',
                borderColor: "#dc3545",
                backgroundColor: "rgba(220,53,69,0.1)",
                tension: 0.3,
                fill: true,
                pointRadius: 5
            },
            {
                label: "Optional",
                data: ' . json_encode($optional) . ',
                borderColor: "#fd7e14",
                backgroundColor: "rgba(253,126,20,0.1)",
                tension: 0.3,
                fill: true,
                pointRadius: 5
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { position: "top" } },
        scales: {
            y: { beginAtZero: true, ticks: { stepSize: 1 } }
        }
    }
});
</script>';
require_once APP_ROOT . '/resources/views/layouts/main.php';
