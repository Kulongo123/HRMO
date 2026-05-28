<?php
$currentPath = $_SERVER['PHP_SELF'] ?? '';
function isActive(string $path): string {
    global $currentPath;
    return str_contains($currentPath, $path) ? 'active' : '';
}
$isAdmin = Auth::isAdmin();
?>
<nav class="sidebar bg-dark text-white d-flex flex-column" id="sidebar">
    <div class="sidebar-header p-3 border-bottom border-secondary">
        <span class="text-white-50 small text-uppercase fw-bold">Navigation</span>
    </div>
    <ul class="nav flex-column p-2">

        <!-- Dashboard -->
        <li class="nav-item">
            <a class="nav-link text-white <?= isActive('dashboard') ?>" href="<?= APP_URL ?>/dashboard.php">
                <i class="bi bi-speedometer2 me-2"></i>Dashboard
            </a>
        </li>

        <!-- Employees -->
        <li class="nav-item mt-2">
            <span class="nav-link text-white-50 small text-uppercase fw-bold px-2">Employees</span>
        </li>
        <li class="nav-item">
            <a class="nav-link text-white <?= isActive('/employees/index') ?>" href="<?= APP_URL ?>/employees/index.php">
                <i class="bi bi-people me-2"></i>Employee List
            </a>
        </li>
        <?php if ($isAdmin): ?>
        <li class="nav-item">
            <a class="nav-link text-white <?= isActive('/employees/create') ?>" href="<?= APP_URL ?>/employees/create.php">
                <i class="bi bi-person-plus me-2"></i>Add Employee
            </a>
        </li>
        <?php endif; ?>

        <!-- Eligibility -->
        <li class="nav-item mt-2">
            <span class="nav-link text-white-50 small text-uppercase fw-bold px-2">Eligibility</span>
        </li>
        <li class="nav-item">
            <a class="nav-link text-white <?= isActive('/eligibility/index') ?>" href="<?= APP_URL ?>/eligibility/index.php">
                <i class="bi bi-clipboard-check me-2"></i>Overview
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link text-white <?= isActive('/eligibility/mandatory') ?>" href="<?= APP_URL ?>/eligibility/mandatory.php">
                <i class="bi bi-exclamation-circle me-2 text-danger"></i>Mandatory
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link text-white <?= isActive('/eligibility/optional') ?>" href="<?= APP_URL ?>/eligibility/optional.php">
                <i class="bi bi-info-circle me-2 text-warning"></i>Optional
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link text-white <?= isActive('/eligibility/upcoming') ?>" href="<?= APP_URL ?>/eligibility/upcoming.php">
                <i class="bi bi-clock me-2 text-info"></i>Upcoming
            </a>
        </li>

        <!-- Documents -->
        <li class="nav-item mt-2">
            <span class="nav-link text-white-50 small text-uppercase fw-bold px-2">Documents</span>
        </li>
        <li class="nav-item">
            <a class="nav-link text-white <?= isActive('/documents/upload') ?>" href="<?= APP_URL ?>/documents/upload.php">
                <i class="bi bi-upload me-2"></i>Upload Document
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link text-white <?= isActive('/documents/list') ?>" href="<?= APP_URL ?>/documents/list.php">
                <i class="bi bi-folder2-open me-2"></i>Document List
            </a>
        </li>
        <?php if ($isAdmin): ?>
        <li class="nav-item">
            <a class="nav-link text-white <?= isActive('/documents/review') ?>" href="<?= APP_URL ?>/documents/list.php?status=pending">
                <i class="bi bi-check2-square me-2"></i>Review Pending
            </a>
        </li>
        <?php endif; ?>

        <!-- Analytics -->
        <li class="nav-item mt-2">
            <span class="nav-link text-white-50 small text-uppercase fw-bold px-2">Analytics</span>
        </li>
        <li class="nav-item">
            <a class="nav-link text-white <?= isActive('/analytics/forecast') ?>" href="<?= APP_URL ?>/analytics/forecast.php">
                <i class="bi bi-graph-up-arrow me-2"></i>Forecast
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link text-white <?= isActive('/analytics/trends') ?>" href="<?= APP_URL ?>/analytics/trends.php">
                <i class="bi bi-bar-chart-line me-2"></i>Trends
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link text-white <?= isActive('/analytics/departments') ?>" href="<?= APP_URL ?>/analytics/departments.php">
                <i class="bi bi-diagram-3 me-2"></i>Departments
            </a>
        </li>

        <!-- Reports -->
        <?php if ($isAdmin): ?>
        <li class="nav-item mt-2">
            <span class="nav-link text-white-50 small text-uppercase fw-bold px-2">Reports</span>
        </li>
        <li class="nav-item">
            <a class="nav-link text-white <?= isActive('/reports/') ?>" href="<?= APP_URL ?>/reports/index.php">
                <i class="bi bi-file-earmark-bar-graph me-2"></i>Generate Reports
            </a>
        </li>
        <!-- Users -->
        <li class="nav-item mt-2">
            <span class="nav-link text-white-50 small text-uppercase fw-bold px-2">Administration</span>
        </li>
        <li class="nav-item">
            <a class="nav-link text-white <?= isActive('/users/') ?>" href="<?= APP_URL ?>/users/index.php">
                <i class="bi bi-person-gear me-2"></i>User Management
            </a>
        </li>
        <?php endif; ?>

    </ul>
    <div class="mt-auto p-3 border-top border-secondary">
        <small class="text-white-50"><?= e(APP_NAME) ?></small>
    </div>
</nav>
