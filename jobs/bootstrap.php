<?php
/**
 * CLI Bootstrap — shared by all scheduled job scripts
 */
define('CLI_MODE', true);
define('APP_ROOT', dirname(__DIR__));

require_once APP_ROOT . '/config/app.php';
require_once APP_ROOT . '/config/database.php';
require_once APP_ROOT . '/app/Database.php';
require_once APP_ROOT . '/app/helpers.php';
require_once APP_ROOT . '/app/Auth.php';
require_once APP_ROOT . '/app/Models/Employee.php';
require_once APP_ROOT . '/app/Services/EligibilityService.php';
require_once APP_ROOT . '/app/Services/DocumentService.php';
require_once APP_ROOT . '/app/Services/AnalyticsService.php';
require_once APP_ROOT . '/app/Exports/CsvExporter.php';

// Ensure log directory exists
$logDir = APP_ROOT . '/storage/logs';
if (!is_dir($logDir)) {
    mkdir($logDir, 0755, true);
}

function job_log(string $message, string $logFile): void {
    $line = '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL;
    file_put_contents($logFile, $line, FILE_APPEND);
    echo $line;
}
