# Implementation Plan: HRMO Smart Retirement Management System

## Overview

This implementation plan covers the full development of the HRMO Smart Retirement Management System — a PHP/MySQL web application with a Python analytics microservice. Tasks are ordered by dependency: infrastructure first, then core modules, then analytics and UI polish. Each task maps to specific requirements and produces working, testable code.

## Tasks

- [ ] 1. Project Setup and Database Foundation
  - Create the project directory structure under `c:\xampp\htdocs\HRMO` with folders: `app/`, `config/`, `public/`, `resources/views/`, `routes/`, `database/`, `storage/uploads/`, `analytics/`
  - Create `config/database.php` with MySQL PDO connection settings (host, dbname, username, password) and a singleton connection helper
  - Create `database/schema.sql` with all table definitions: `users`, `departments`, `employees`, `retirement_eligibilities`, `document_submissions`, `retirement_forecasts`, `audit_logs` — with proper data types, ENUMs, foreign keys, and ON DELETE constraints
  - Add database indexes on `employees.date_of_birth`, `employees.date_of_employment`, `employees.employment_status`, `employees.department_id`, `retirement_eligibilities.eligibility_type`, `document_submissions.status`
  - Create `database/seed.sql` with 2 user accounts (1 hr_admin, 1 hr_staff with bcrypt-hashed passwords), 5 departments, and 50 sample employees covering all eligibility scenarios (mandatory, optional by age, optional by service, not yet eligible)
  - Create `config/app.php` with application constants: APP_NAME, APP_URL, SESSION_LIFETIME (1800), UPLOAD_MAX_SIZE (10485760), ALLOWED_MIME_TYPES, UPLOAD_PATH, PAGINATION_LIMIT (25)
  - Create `app/Database.php` — PDO singleton class with `getConnection()`, `query($sql, $params)`, `fetchAll()`, `fetchOne()`, `execute()` methods and error handling that throws application exceptions
  - Create `app/helpers.php` with utility functions: `csrf_token()`, `csrf_verify()`, `redirect($url)`, `flash($key, $message)`, `get_flash($key)`, `sanitize($input)`, `e($string)` (htmlspecialchars wrapper), `format_date($date)`, `compute_age($dob)`, `compute_years_service($doe)`
  - _Requirements: 1.1, 1.3, 7.2_

- [ ] 2. Authentication and Role-Based Access Control
  - Create `app/Auth.php` with `login($username, $password)` using `password_verify()`, setting `$_SESSION['user_id']`, `$_SESSION['role']`, `$_SESSION['last_activity']`; `logout()` destroying session; `check()` validating session and timeout; `user()` returning current user; `hasRole($role)` checking permissions
  - Create `app/Middleware.php` with `requireAuth()` redirecting to login if unauthenticated or session expired; `requireRole($role)` returning HTTP 403 and logging unauthorized attempts; `refreshActivity()` updating last_activity on each request
  - Create `public/login.php` — Bootstrap 5 login form with username/password fields, CSRF token, POST handler calling `Auth::login()`, redirect to dashboard on success, generic error message on failure (no field-specific hints)
  - Create `public/logout.php` — calls `Auth::logout()` and redirects to login
  - Create `resources/views/layouts/main.php` — base HTML layout with Bootstrap 5 navbar showing current user name and role, sidebar navigation, main content area, and footer; navbar links conditionally shown by role
  - _Requirements: 6.1, 6.2_

- [ ] 3. Employee Records Module
  - Create `app/Models/Employee.php` with `create($data)`, `update($id, $data)`, `deactivate($id)`, `findById($id)`, `findByEmployeeId($empId)`, `search($query, $filters, $page)` returning paginated results, `getAll($filters)`, `countByStatus()`, `getWithEligibility($id)` joining employee with latest eligibility record
  - Create `app/Validators/EmployeeValidator.php` with `validate($data)` checking: employee_id unique and non-empty, first/last name non-empty, date_of_birth valid past date with age >= 18, date_of_employment after date_of_birth, position and department_id non-empty, employment_status valid enum; returns array of field-level error messages
  - Create `public/employees/index.php` — employee list with search bar, department/status filter dropdowns, paginated table (25/page) showing ID, full name, department, position, status, age, years of service, and action buttons (View, Edit)
  - Create `public/employees/create.php` — add employee form with all required fields, department dropdown from DB, client-side validation, CSRF token, POST handler calling `EmployeeValidator::validate()` then `Employee::create()`
  - Create `public/employees/edit.php` — edit form pre-populated with existing data, same validation as create, POST handler calling `Employee::update()`, logs changes to `audit_logs` with old and new values as JSON
  - Create `public/employees/view.php` — employee profile page showing all fields, current eligibility status, document checklist summary, and links to edit, upload document, and view documents
  - Add audit logging to `Employee::create()` and `Employee::update()` inserting records into `audit_logs` with action, table_name, record_id, old_values, new_values, user_id, and IP address
  - _Requirements: 1.1, 1.2, 1.3, 7.1, 7.2_

- [ ] 4. Retirement Eligibility Engine
  - Create `app/Services/EligibilityService.php` with `computeForEmployee($employeeId)` applying RA 8291 rules (mandatory: age >= 65; optional: age >= 60 OR years_service >= 15), computing eligible_date, upserting into `retirement_eligibilities`, returning result array
  - Implement eligible_date calculation: mandatory = date_of_birth + 65 years; optional by age = date_of_birth + 60 years; optional by service = date_of_employment + 15 years; when both optional criteria apply, use the earlier date
  - Add `computeAll()` iterating all active employees and calling `computeForEmployee()` for each; `getUpcoming($months = 12)` returning active employees whose eligible_date falls within N months, sorted by days_remaining ascending; `getMandatoryList()` and `getOptionalList()` returning current eligible employees
  - Create `public/eligibility/index.php` — overview page with three tabs: Mandatory, Optional, Upcoming; each tab shows a table with employee name, ID, department, age, years of service, eligible date, days remaining
  - Create `public/eligibility/mandatory.php` — mandatory list with department filter, count summary, and CSV export button
  - Create `public/eligibility/optional.php` — optional list with department filter, count summary, and CSV export button
  - Create `public/eligibility/upcoming.php` — upcoming retirees with horizon dropdown (3, 6, 12, 24 months), sorted by days remaining, color-coded rows (red < 30 days, orange 30–90 days, green > 90 days)
  - Create `app/Exports/CsvExporter.php` with `export($data, $headers, $filename)` outputting CSV and triggering browser download
  - _Requirements: 2.1, 2.2, 2.3, 2.4, 7.1_

- [ ] 5. Digital Document Management Module
  - Create `app/Services/DocumentService.php` with `upload($file, $employeeId, $documentType, $uploadedBy)` validating MIME type and size, generating UUID filename, storing to `storage/uploads/{employee_id}/`, inserting document_submissions record with status 'pending'
  - Add `approve($documentId, $reviewerId)` updating status to 'approved' with reviewer and timestamp; `reject($documentId, $reviewerId, $reason)` updating status to 'rejected' with reviewer, timestamp, and reason; enforce that approved/rejected documents cannot revert to pending
  - Add `listByEmployee($employeeId)` returning all documents for an employee; `getCompleteness($employeeId, $retirementType)` returning checklist array with required doc types and their current status
  - Define required documents in `config/app.php`: mandatory requires ['birth_certificate', 'service_record', 'clearance', 'application_form', 'medical_certificate']; optional requires ['birth_certificate', 'service_record', 'application_form']
  - Create `public/documents/upload.php` — upload form with employee search/select, document type dropdown, file input with client-side size/type validation, CSRF token, POST handler calling `DocumentService::upload()`
  - Create `public/documents/list.php` — document list filterable by employee, type, and status; table with employee name, doc type, filename, upload date, status badge, and action buttons (View, Approve, Reject — hr_admin only)
  - Create `public/documents/view.php` — secure file server: verifies session and role, retrieves file path from DB by document ID, streams file with correct Content-Type; never exposes real file path in URL
  - Create `public/documents/review.php` — hr_admin only: shows document preview (iframe for PDF, img for images), employee info, approve/reject buttons with required rejection reason textarea
  - Create `public/documents/checklist.php` — completeness checklist for an employee: shows retirement type, lists required docs with status icons, overall completion percentage and Complete/Incomplete badge
  - _Requirements: 3.1, 3.2, 3.3, 6.3, 7.1_

- [ ] 6. Predictive Analytics Module
  - Create `analytics/requirements.txt` with pinned versions: `flask==3.0.3`, `pandas==2.2.2`, `numpy==1.26.4`, `scikit-learn==1.5.0`, `joblib==1.4.2`
  - Create `analytics/model.py` — generates synthetic training data based on RA 8291 rules (employees within N months of eligibility labeled 1, others 0), trains RandomForestClassifier, saves model to `analytics/model.pkl` using joblib; includes `predict(features)` loading saved model and returning probability scores
  - Create `analytics/app.py` — Flask REST API with `POST /predict` accepting `{ "employees": [...], "horizon_months": int }`, preprocessing features (age, years_of_service, age_to_mandatory, age_to_optional, service_to_optional), calling model.predict(), returning `{ "forecasts": [...], "model_accuracy": float, "model_version": string }`
  - Create `app/Services/AnalyticsService.php` with `getForecast($horizonMonths)` fetching active employees, POSTing to Python microservice at `http://localhost:5000/predict`, on success upserting into `retirement_forecasts`; on failure returning latest cached forecasts with `stale: true` flag
  - Add `getDashboardSummary()` returning counts: total_active, mandatory_count, optional_count, upcoming_12mo, pending_documents; `getRetirementTrends($years = 5)` querying year-by-year counts; `getDepartmentBreakdown()` grouping eligibility counts by department
  - Create `public/api/forecast.php` — JSON API endpoint (requires auth) calling `AnalyticsService::getForecast()` and returning JSON
  - Create `public/analytics/forecast.php` — forecast page with horizon selector, results table (employee name, department, retirement type, predicted date, probability score as progress bar), staleness warning banner when data is cached
  - Create `public/analytics/trends.php` — Chart.js line chart showing mandatory and optional retirement counts per year for past 5 years
  - Create `public/analytics/departments.php` — Chart.js bar chart and sortable table showing per-department counts of mandatory, optional, and upcoming retirees
  - _Requirements: 4.1, 4.2, 4.3_

- [ ] 7. Dashboard and Reporting Module
  - Create `public/dashboard.php` — main dashboard (requires auth) with 5 summary cards: Total Active Employees, Mandatory Eligible, Optional Eligible, Upcoming in 12 Months, Pending Documents; each card color-coded and linking to the relevant detail page
  - Add Chart.js doughnut chart to dashboard showing distribution of Mandatory, Optional, Upcoming, Not Yet Eligible; data from `AnalyticsService::getDashboardSummary()`
  - Add Chart.js bar chart to dashboard showing top 5 departments by upcoming retirees; data from `AnalyticsService::getDepartmentBreakdown()`
  - Add "Recent Activity" section to dashboard showing last 10 audit_log entries (action, table, user, timestamp) — visible to hr_admin only
  - Create `public/reports/index.php` — reports landing page listing: Mandatory Retirement List, Optional Retirement List, Upcoming Retirees, Document Status Summary, Department Breakdown; each with a Generate button
  - Create `public/reports/generate.php` — accepts report_type and optional date_range, queries appropriate data, renders HTML report with HRMO header, report title, generation date, and data table; includes Export PDF and Export CSV buttons
  - Create `public/reports/export.php` — hr_admin only: CSV export via `CsvExporter::export()`; PDF export via print-friendly HTML page with `window.print()`
  - _Requirements: 5.1, 5.2, 4.2, 4.3_

- [ ] 8. Scheduled Jobs and Background Processing
  - Create `jobs/bootstrap.php` — shared CLI bootstrap: defines CLI_MODE constant, loads config/app.php, config/database.php, app/Database.php, app/helpers.php, and all service classes
  - Create `jobs/run_eligibility.php` — CLI script bootstrapping the app, calling `EligibilityService::computeAll()`, logging start time, end time, records processed, and errors to `storage/logs/eligibility_YYYY-MM-DD.log`
  - Create `jobs/run_forecast.php` — CLI script bootstrapping the app, calling `AnalyticsService::getForecast(12)`, logging results and errors to `storage/logs/forecast_YYYY-MM-DD.log`
  - Create `storage/logs/.gitkeep` and `storage/uploads/.gitkeep` to ensure directories exist in version control
  - Create `README_JOBS.md` documenting how to set up Windows Task Scheduler to run `php jobs/run_eligibility.php` daily at midnight and `php jobs/run_forecast.php` weekly
  - _Requirements: 2.3, 4.1_

- [ ] 9. Security Hardening and File Storage
  - Ensure all POST forms include CSRF token hidden fields generated by `csrf_token()` and verified by `csrf_verify()` at the top of every POST handler; return HTTP 403 and log if verification fails
  - Audit all Model and Service classes to ensure every database query uses PDO prepared statements with bound parameters — replace any string-interpolated queries
  - Ensure `storage/uploads/` is outside the `public/` web root or protected by `.htaccess` denying direct access; verify `public/documents/view.php` is the only file-serving path
  - Create `public/.htaccess` with: `Options -Indexes`, `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `X-XSS-Protection: 1; mode=block` headers
  - Verify all passwords use `password_hash($password, PASSWORD_BCRYPT)` in seed and user creation; verify with `password_verify()` in Auth::login(); confirm no plaintext passwords in DB
  - Apply `e($string)` (htmlspecialchars wrapper) to all user-supplied data rendered in HTML views to prevent XSS
  - Create `public/api/.htaccess` restricting API endpoints to authenticated sessions only
  - _Requirements: 6.1, 6.2, 6.3, 7.2_

- [ ] 10. Frontend UI and Chart Integration
  - Create `public/assets/css/app.css` — custom styles: sidebar layout, status badge colors (pending: yellow, approved: green, rejected: red, mandatory: red, optional: orange, upcoming: blue), dashboard card styles, print styles for reports
  - Create `public/assets/js/app.js` — shared JS: CSRF token injection for AJAX requests, client-side form validation helpers, DataTables initialization for sortable tables, confirmation dialogs for destructive actions
  - Integrate Bootstrap 5 (CDN), Chart.js 4 (CDN), and DataTables (CDN) in `resources/views/layouts/main.php`
  - Create `resources/views/layouts/sidebar.php` — sidebar navigation with links to all modules; active link highlighted by current page; hr_admin-only links hidden for hr_staff
  - Create `resources/views/components/alert.php` — reusable Bootstrap alert component rendering flash messages (success, error, warning, info) from session
  - Create `resources/views/components/pagination.php` — reusable Bootstrap pagination component given total records, current page, and page size
  - Implement all Chart.js charts: doughnut on dashboard, bar chart for department breakdown, line chart on trends page; all charts responsive with legends
  - Ensure all pages pass basic accessibility: form inputs have associated labels, images have alt attributes, status badges include text labels (not color only), page titles are descriptive and unique
  - _Requirements: 5.1, 5.2, 4.2, 4.3, 8.1_

## Task Dependency Graph

```json
{
  "waves": [
    { "wave": 1, "tasks": [1] },
    { "wave": 2, "tasks": [2] },
    { "wave": 3, "tasks": [3] },
    { "wave": 4, "tasks": [4] },
    { "wave": 5, "tasks": [5, 6, 7, 8] },
    { "wave": 6, "tasks": [9, 10] }
  ]
}
```

Tasks 1 and 2 must be completed first. Tasks 3–8 can be developed in parallel once 2 is done, though 4 depends on 3, and 6–7 depend on 4. Tasks 9 and 10 are ongoing and finalized last.

## Notes

- All PHP files use PDO prepared statements — no raw string interpolation in SQL queries.
- The Python microservice (`analytics/app.py`) must be running on `localhost:5000` for live forecasts; the PHP layer gracefully falls back to cached data if it is unavailable.
- File uploads are stored in `storage/uploads/` which must be outside or protected from the web root. On XAMPP, place `storage/` at the project root (not inside `public/`).
- The seed script (`database/seed.sql`) uses bcrypt-hashed passwords. Default credentials for development: admin/admin123 (hr_admin), staff/staff123 (hr_staff) — change before any real deployment.
- Windows Task Scheduler setup for scheduled jobs is documented in `README_JOBS.md`.
- All Chart.js and Bootstrap assets are loaded from CDN to keep the project lightweight for XAMPP development.
