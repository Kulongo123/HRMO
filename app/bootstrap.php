<?php
/**
 * Application Bootstrap
 * Include this at the top of every public PHP file.
 */

define('APP_ROOT', dirname(__DIR__));

require_once APP_ROOT . '/config/app.php';
require_once APP_ROOT . '/config/database.php';
require_once APP_ROOT . '/app/Database.php';
require_once APP_ROOT . '/app/helpers.php';
require_once APP_ROOT . '/app/Auth.php';
require_once APP_ROOT . '/app/Middleware.php';
require_once APP_ROOT . '/app/Models/Employee.php';
require_once APP_ROOT . '/app/Validators/EmployeeValidator.php';
require_once APP_ROOT . '/app/Services/EligibilityService.php';
require_once APP_ROOT . '/app/Services/DocumentService.php';
require_once APP_ROOT . '/app/Services/AnalyticsService.php';
require_once APP_ROOT . '/app/Exports/CsvExporter.php';
