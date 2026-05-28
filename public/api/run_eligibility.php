<?php
require_once dirname(dirname(__DIR__)) . '/app/bootstrap.php';
Middleware::requireRole('hr_admin');
Middleware::verifyCsrf();

$start   = microtime(true);
$count   = EligibilityService::computeAll();
$elapsed = round(microtime(true) - $start, 2);

flash('success', "Eligibility recomputed for {$count} employees in {$elapsed}s.");
redirect(APP_URL . '/eligibility/index.php');
