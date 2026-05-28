<?php
require_once dirname(dirname(__DIR__)) . '/app/bootstrap.php';
Middleware::requireAuth();

$pageTitle = 'Retirement Forecast';
$horizon   = (int) ($_GET['horizon'] ?? 12);
$horizon   = in_array($horizon, [3, 6, 12, 24]) ? $horizon : 12;

$result    = AnalyticsService::getForecast($horizon);
$forecasts = $result['forecasts'];
$isStale   = $result['stale'] ?? false;
$genAt     = $result['generated_at'] ?? null;

ob_start();
?>
<div class="page-header d-flex justify-content-between align-items-center">
    <h1><i class="bi bi-graph-up-arrow me-2 text-primary"></i>Retirement Forecast</h1>
</div>

<?php if ($isStale): ?>
<div class="alert alert-warning">
    <i class="bi bi-exclamation-triangle me-2"></i>
    <strong>Showing cached forecast data.</strong>
    The analytics service is currently unavailable. Data was last generated on
    <?= $genAt ? format_date($genAt, 'M d, Y H:i') : 'an unknown date' ?>.
    Start the Python microservice and refresh to get live predictions.
</div>
<?php endif; ?>

<!-- Horizon Selector -->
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
            <?php if (!$isStale && $genAt): ?>
            <div class="col-auto">
                <small class="text-muted">Generated: <?= format_date($genAt, 'M d, Y H:i') ?></small>
            </div>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- Results -->
<div class="card">
    <div class="card-header fw-semibold">
        <i class="bi bi-table me-2"></i>
        <?= count($forecasts) ?> employee<?= count($forecasts) !== 1 ? 's' : '' ?> forecast for next <?= $horizon ?> months
    </div>
    <div class="card-body p-0">
        <?php if (empty($forecasts)): ?>
            <p class="text-muted text-center py-5">
                <i class="bi bi-graph-up display-6 d-block mb-2"></i>
                No forecast data available. Ensure the Python analytics service is running.
            </p>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle datatable mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Employee</th>
                        <th>Department</th>
                        <th>Type</th>
                        <th>Predicted Date</th>
                        <th style="min-width:180px;">Probability</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    usort($forecasts, fn($a, $b) => $b['probability_score'] <=> $a['probability_score']);
                    foreach ($forecasts as $f):
                        $pct = round($f['probability_score'] * 100);
                        $barColor = $pct >= 75 ? 'bg-danger' : ($pct >= 50 ? 'bg-warning' : 'bg-info');
                    ?>
                    <tr>
                        <td>
                            <a href="<?= APP_URL ?>/employees/view.php?id=<?= $f['employee_id'] ?>">
                                <?= e(($f['last_name'] ?? '') . ', ' . ($f['first_name'] ?? '')) ?>
                            </a>
                        </td>
                        <td><?= e($f['department_name'] ?? '—') ?></td>
                        <td>
                            <span class="badge <?= eligibility_badge($f['retirement_type']) ?>">
                                <?= e(ucfirst($f['retirement_type'])) ?>
                            </span>
                        </td>
                        <td><?= format_date($f['forecast_date'] ?? $f['predicted_retirement_date'] ?? null) ?></td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="progress flex-grow-1 prob-bar" role="progressbar"
                                     aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100"
                                     aria-label="Probability <?= $pct ?>%">
                                    <div class="progress-bar <?= $barColor ?>" style="width:<?= $pct ?>%"></div>
                                </div>
                                <span class="small fw-semibold" style="min-width:35px;"><?= $pct ?>%</span>
                            </div>
                        </td>
                        <td>
                            <a href="<?= APP_URL ?>/employees/view.php?id=<?= $f['employee_id'] ?>"
                               class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>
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
