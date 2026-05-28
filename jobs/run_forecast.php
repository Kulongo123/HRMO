<?php
/**
 * Weekly Forecast Refresh Job
 * Usage: php jobs/run_forecast.php
 * Schedule: Weekly via Windows Task Scheduler
 */
require_once __DIR__ . '/bootstrap.php';

$logFile = APP_ROOT . '/storage/logs/forecast_' . date('Y-m-d') . '.log';

job_log('=== Forecast refresh started ===', $logFile);
$start = microtime(true);

try {
    $result  = AnalyticsService::getForecast(12);
    $elapsed = round(microtime(true) - $start, 2);
    $count   = count($result['forecasts']);
    $stale   = $result['stale'] ? ' (CACHED — analytics service unavailable)' : '';
    job_log("Generated {$count} forecasts in {$elapsed}s{$stale}.", $logFile);
    job_log('=== Forecast refresh completed ===', $logFile);
    exit(0);
} catch (Exception $e) {
    job_log('ERROR: ' . $e->getMessage(), $logFile);
    job_log('=== Forecast refresh FAILED ===', $logFile);
    exit(1);
}
