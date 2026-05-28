<?php
/**
 * Application Configuration
 * APP_ROOT is defined in bootstrap.php before this file is loaded.
 * For CLI scripts (jobs/bootstrap.php), APP_ROOT is also pre-defined.
 */

define('APP_NAME', 'HRMO Smart Retirement Management System');
define('APP_URL',  'http://localhost/HRMO/public');

// Session
define('SESSION_LIFETIME', 1800); // 30 minutes in seconds

// File Upload
define('UPLOAD_MAX_SIZE',   10485760); // 10 MB in bytes
define('ALLOWED_MIME_TYPES', ['application/pdf', 'image/jpeg', 'image/png']);
define('UPLOAD_PATH',        APP_ROOT . '/storage/uploads');

// Pagination
define('PAGINATION_LIMIT', 25);

// Required documents per retirement type
define('REQUIRED_DOCS_MANDATORY', [
    'birth_certificate',
    'service_record',
    'clearance',
    'application_form',
    'medical_certificate',
]);

define('REQUIRED_DOCS_OPTIONAL', [
    'birth_certificate',
    'service_record',
    'application_form',
]);

// Document type labels
define('DOCUMENT_TYPE_LABELS', [
    'birth_certificate'   => 'Birth Certificate',
    'service_record'      => 'Service Record',
    'clearance'           => 'Clearance',
    'application_form'    => 'Application Form',
    'medical_certificate' => 'Medical Certificate',
]);

// Analytics microservice
define('ANALYTICS_URL',           'http://localhost:5000');
define('ANALYTICS_MODEL_VERSION', '1.0.0');
