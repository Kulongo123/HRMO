<?php
require_once dirname(dirname(__DIR__)) . '/app/bootstrap.php';
Middleware::requireRole('hr_admin');

$type   = sanitize($_GET['type'] ?? '');
$format = sanitize($_GET['format'] ?? 'csv');
$validTypes = ['mandatory', 'optional', 'upcoming', 'documents', 'departments'];
if (!in_array($type, $validTypes, true)) abort(400, 'Invalid report type.');

// Fetch data
$rows    = [];
$headers = [];
$filename = $type . '_report_' . date('Ymd');

switch ($type) {
    case 'mandatory':
        $rows    = EligibilityService::getMandatoryList();
        $headers = ['employee_id' => 'Employee ID', 'last_name' => 'Last Name', 'first_name' => 'First Name',
                    'department_name' => 'Department', 'position' => 'Position',
                    'computed_age' => 'Age', 'computed_years_service' => 'Years of Service', 'eligible_date' => 'Eligible Date'];
        break;
    case 'optional':
        $rows    = EligibilityService::getOptionalList();
        $headers = ['employee_id' => 'Employee ID', 'last_name' => 'Last Name', 'first_name' => 'First Name',
                    'department_name' => 'Department', 'position' => 'Position',
                    'computed_age' => 'Age', 'computed_years_service' => 'Years of Service', 'eligible_date' => 'Eligible Date'];
        break;
    case 'upcoming':
        $rows    = EligibilityService::getUpcoming(12);
        $headers = ['employee_id' => 'Employee ID', 'last_name' => 'Last Name', 'first_name' => 'First Name',
                    'department_name' => 'Department', 'eligibility_type' => 'Type',
                    'eligible_date' => 'Eligible Date', 'days_remaining' => 'Days Remaining'];
        break;
    case 'documents':
        $rows    = DocumentService::listAllForExport();
        $headers = ['emp_code' => 'Employee ID', 'last_name' => 'Last Name', 'first_name' => 'First Name',
                    'document_type' => 'Document Type', 'file_name' => 'Filename',
                    'status' => 'Status', 'created_at' => 'Upload Date'];
        break;
    case 'departments':
        $rows    = AnalyticsService::getDepartmentBreakdown();
        $headers = ['department' => 'Department', 'mandatory' => 'Mandatory',
                    'optional' => 'Optional', 'upcoming' => 'Upcoming (12mo)'];
        break;
}

if ($format === 'csv') {
    CsvExporter::export($rows, $headers, $filename);
}

// PDF: redirect to generate page with print trigger
redirect(APP_URL . '/reports/generate.php?type=' . $type . '&print=1');
