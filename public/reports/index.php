<?php
require_once dirname(dirname(__DIR__)) . '/app/bootstrap.php';
Middleware::requireRole('hr_admin');

$pageTitle = 'Reports';
ob_start();
?>
<div class="page-header">
    <h1><i class="bi bi-file-earmark-bar-graph me-2 text-primary"></i>Reports</h1>
</div>

<div class="row g-3">
    <?php
    $reports = [
        [
            'type'  => 'mandatory',
            'title' => 'Mandatory Retirement List',
            'desc'  => 'All active employees eligible for mandatory retirement (age 65+) under RA 8291 Section 13.',
            'icon'  => 'bi-exclamation-circle',
            'color' => 'danger',
        ],
        [
            'type'  => 'optional',
            'title' => 'Optional Retirement List',
            'desc'  => 'All active employees eligible for optional retirement (age 60+ or 15+ years service) under RA 8291 Section 12.',
            'icon'  => 'bi-info-circle',
            'color' => 'warning',
        ],
        [
            'type'  => 'upcoming',
            'title' => 'Upcoming Retirees',
            'desc'  => 'Employees who will reach retirement eligibility within the next 12 months.',
            'icon'  => 'bi-clock',
            'color' => 'info',
        ],
        [
            'type'  => 'documents',
            'title' => 'Document Status Summary',
            'desc'  => 'Summary of all submitted retirement documents grouped by status (pending, approved, rejected).',
            'icon'  => 'bi-folder2-open',
            'color' => 'secondary',
        ],
        [
            'type'  => 'departments',
            'title' => 'Department Breakdown',
            'desc'  => 'Retirement eligibility counts broken down by department.',
            'icon'  => 'bi-diagram-3',
            'color' => 'primary',
        ],
    ];
    foreach ($reports as $r):
    ?>
    <div class="col-md-6 col-xl-4">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex align-items-start gap-3 mb-3">
                    <div class="text-<?= $r['color'] ?>" style="font-size:2rem;">
                        <i class="bi <?= $r['icon'] ?>"></i>
                    </div>
                    <div>
                        <h5 class="card-title mb-1"><?= e($r['title']) ?></h5>
                        <p class="card-text text-muted small"><?= e($r['desc']) ?></p>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-transparent d-flex gap-2">
                <a href="<?= APP_URL ?>/reports/generate.php?type=<?= $r['type'] ?>"
                   class="btn btn-<?= $r['color'] ?> btn-sm flex-grow-1">
                    <i class="bi bi-eye me-1"></i>Generate
                </a>
                <a href="<?= APP_URL ?>/reports/export.php?type=<?= $r['type'] ?>&format=csv"
                   class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-filetype-csv"></i>
                </a>
                <a href="<?= APP_URL ?>/reports/export.php?type=<?= $r['type'] ?>&format=pdf"
                   class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-printer"></i>
                </a>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php
$content = ob_get_clean();
require_once APP_ROOT . '/resources/views/layouts/main.php';
