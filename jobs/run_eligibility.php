<?php
/**
 * Daily Eligibility Computation Job
 * Usage: php jobs/run_eligibility.php
 * Schedule: Daily at midnight via Windows Task Scheduler
 */
require_once __DIR__ . '/bootstrap.php';

$logFile = APP_ROOT . '/storage/logs/eligibility_' . date('Y-m-d') . '.log';

job_log('=== Eligibility computation started ===', $logFile);
$start = microtime(true);

try {
    $count   = EligibilityService::computeAll();
    $elapsed = round(microtime(true) - $start, 2);
    job_log("Processed {$count} employees in {$elapsed}s.", $logFile);
    job_log('=== Eligibility computation completed successfully ===', $logFile);
    exit(0);
} catch (Exception $e) {
    job_log('ERROR: ' . $e->getMessage(), $logFile);
    job_log('=== Eligibility computation FAILED ===', $logFile);
    exit(1);
}
