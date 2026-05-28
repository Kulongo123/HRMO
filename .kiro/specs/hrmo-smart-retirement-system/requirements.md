# Requirements Document

## Introduction

The HRMO Smart Retirement Management System is a web-based application that centralizes employee records, automates retirement eligibility detection under RA 8291 (GSIS Law), digitizes document processing, and provides predictive analytics to support HR decision-making. The system replaces fragmented manual workflows with a unified platform accessible to authorized HRMO personnel.

---

## Requirements

### 1. Employee Records Management

#### 1.1
**User Story:** As an HR admin, I want to create, view, update, and deactivate employee profiles so that all employee data is stored in one centralized location.

**Acceptance Criteria:**
- Given a valid employee form submission, when the HR admin saves the record, then the employee is stored in the database with a unique employee ID.
- Given an existing employee record, when the HR admin updates any field, then the changes are saved and the previous values are preserved in an audit log.
- Given an employee who has separated or retired, when the HR admin deactivates the record, then the employee's status is updated and they no longer appear in active eligibility computations.
- Given an invalid or incomplete form (missing required fields), when the HR admin attempts to save, then the system displays field-level validation errors and does not save the record.

#### 1.2
**User Story:** As an HR staff member, I want to search and filter employee records by name, department, employment status, or employee ID so that I can quickly locate specific employees.

**Acceptance Criteria:**
- Given a search query, when the HR staff submits it, then results are returned within 2 seconds and match the query against employee ID, first name, last name, and department.
- Given filter criteria (e.g., department, status), when applied, then only matching records are displayed.
- Given no matching results, when a search is performed, then a clear "no results found" message is shown.

#### 1.3
**User Story:** As an HR admin, I want employee records to include date of birth, date of employment, years of service, position, and department so that eligibility computations have accurate input data.

**Acceptance Criteria:**
- Given an employee record, when viewed, then it displays: employee ID, full name, date of birth, date of employment, computed years of service, position, department, and employment status.
- Given a date of employment, when the record is saved, then years of service is automatically computed from that date to the current date.
- Given a date of birth that would make the employee younger than 18, when saving, then the system rejects the record with a validation error.

---

### 2. Retirement Eligibility Detection

#### 2.1
**User Story:** As an HR staff member, I want the system to automatically identify employees eligible for mandatory retirement so that I do not have to manually check each record.

**Acceptance Criteria:**
- Given an active employee whose age is 65 or older, when eligibility is computed, then the system classifies them as mandatory retirement eligible.
- Given an active employee whose age is under 65, when eligibility is computed, then the system does not classify them as mandatory retirement eligible.
- Given a list of all active employees, when the eligibility report is generated, then all employees aged 65 or older appear in the mandatory retirement list.

#### 2.2
**User Story:** As an HR staff member, I want the system to automatically identify employees eligible for optional retirement so that I can proactively notify them of their options.

**Acceptance Criteria:**
- Given an active employee aged 60 or older (but under 65), when eligibility is computed, then the system classifies them as optional retirement eligible.
- Given an active employee with 15 or more years of service (regardless of age, provided age < 65), when eligibility is computed, then the system classifies them as optional retirement eligible.
- Given an active employee who meets both optional criteria, when eligibility is computed, then the system shows the earliest eligible date.

#### 2.3
**User Story:** As an HR admin, I want the eligibility computation to run automatically on a daily schedule so that the eligibility lists are always current without manual intervention.

**Acceptance Criteria:**
- Given the daily scheduled job, when it runs, then all active employee records are evaluated and the retirement_eligibilities table is updated.
- Given an employee whose eligibility status changed since the last run, when the job completes, then their new status is reflected in the dashboard.
- Given a failed scheduled run, when it occurs, then an error is logged and the previous eligibility data remains intact.

#### 2.4
**User Story:** As an HR staff member, I want to view employees who will reach retirement eligibility within the next 12 months so that I can plan ahead.

**Acceptance Criteria:**
- Given the upcoming retirees view, when loaded, then it displays all active employees who will reach mandatory or optional eligibility within 12 months.
- Given the list, when displayed, then each entry shows the employee name, retirement type, eligible date, and days remaining.
- Given the list, when sorted, then it is ordered by days remaining in ascending order (soonest first).

---

### 3. Digital Document Management

#### 3.1
**User Story:** As an HR staff member, I want to upload retirement-related documents for an employee so that all required paperwork is stored digitally and tracked in one place.

**Acceptance Criteria:**
- Given a valid file (PDF, JPG, or PNG, max 10 MB), when uploaded with a valid employee ID and document type, then the file is stored and a document record is created with status "pending".
- Given an invalid file type or a file exceeding 10 MB, when an upload is attempted, then the system rejects it with a descriptive error message and stores nothing.
- Given a successful upload, when the document list is viewed, then the new document appears with its filename, type, upload date, and "pending" status.

#### 3.2
**User Story:** As an HR admin, I want to approve or reject submitted documents so that I can verify completeness and accuracy of retirement paperwork.

**Acceptance Criteria:**
- Given a document with "pending" status, when the HR admin approves it, then the status changes to "approved" and the reviewer's name and timestamp are recorded.
- Given a document with "pending" status, when the HR admin rejects it, then the status changes to "rejected", a rejection reason is required and stored, and the reviewer's name and timestamp are recorded.
- Given a document already approved or rejected, when any user attempts to change its status back to "pending", then the system prevents the action.

#### 3.3
**User Story:** As an HR staff member, I want to see a document completeness checklist per employee so that I know which required documents are still missing.

**Acceptance Criteria:**
- Given an employee with a retirement type determined, when the document checklist is viewed, then it shows all required document types for that retirement type.
- Given the checklist, when displayed, then each item is marked as "submitted & approved", "submitted (pending)", "submitted (rejected)", or "missing".
- Given all required documents are approved, when the checklist is viewed, then the employee is marked as "document complete".

---

### 4. Predictive Analytics

#### 4.1
**User Story:** As an HR admin, I want the system to forecast which employees are likely to retire within a configurable time horizon so that I can plan for staffing needs.

**Acceptance Criteria:**
- Given a forecast horizon (1–120 months), when the forecast is requested, then the system returns a list of employees with their predicted retirement date and probability score.
- Given a probability score, when displayed, then it is a value between 0.0 and 1.0 inclusive.
- Given the Python analytics microservice is unavailable, when a forecast is requested, then the system returns the most recent cached forecast with a visible staleness warning.

#### 4.2
**User Story:** As an HR admin, I want to view retirement trend reports over the past 5 years so that I can understand historical retirement patterns.

**Acceptance Criteria:**
- Given the trend report view, when loaded, then it displays a year-by-year count of retirements (mandatory and optional) for the past 5 years.
- Given the trend data, when rendered, then it is displayed as a line or bar chart using Chart.js.
- Given no historical data for a year, when the chart is rendered, then that year shows a value of zero rather than being omitted.

#### 4.3
**User Story:** As an HR admin, I want to see a department-level breakdown of retirement eligibility so that I can identify which departments will be most affected.

**Acceptance Criteria:**
- Given the department breakdown view, when loaded, then it shows each department with counts of mandatory eligible, optional eligible, and upcoming (within 12 months) employees.
- Given the breakdown, when rendered, then it is displayed as a chart and a sortable table.

---

### 5. Dashboard and Reporting

#### 5.1
**User Story:** As an HR staff member, I want a summary dashboard that shows key retirement metrics at a glance so that I can quickly assess the current state of the workforce.

**Acceptance Criteria:**
- Given the dashboard, when loaded, then it displays: total active employees, count of mandatory eligible, count of optional eligible, count upcoming within 12 months, and count of pending documents.
- Given the dashboard, when loaded, then all summary counts are current as of the last eligibility computation run.
- Given the dashboard, when loaded, then it renders within 3 seconds for up to 10,000 employee records.

#### 5.2
**User Story:** As an HR admin, I want to generate and export summary reports so that I can share retirement data with management.

**Acceptance Criteria:**
- Given the reports section, when an HR admin selects a report type and date range, then the system generates the report and displays it on screen.
- Given a generated report, when the HR admin clicks export, then the report is downloaded as a PDF or CSV file.
- Given a report, when generated, then it includes a header with the HRMO name, report title, date generated, and the data table or chart.

---

### 6. Security and Access Control

#### 6.1
**User Story:** As a system administrator, I want all users to authenticate with a username and password before accessing the system so that unauthorized access is prevented.

**Acceptance Criteria:**
- Given a valid username and password, when submitted, then the user is authenticated and redirected to the dashboard.
- Given an invalid username or password, when submitted, then the system displays a generic error message and does not reveal which field is incorrect.
- Given an authenticated session, when the user is idle for 30 minutes, then the session expires and the user is redirected to the login page.

#### 6.2
**User Story:** As a system administrator, I want role-based access control so that HR staff and HR admins have appropriate permissions.

**Acceptance Criteria:**
- Given a user with the "hr_staff" role, when they access the system, then they can view employee records, view eligibility lists, upload documents, and view the dashboard — but cannot approve/reject documents, manage users, or delete records.
- Given a user with the "hr_admin" role, when they access the system, then they have full access including document approval, user management, and report export.
- Given a user attempting to access a route outside their role permissions, when the request is made, then the system returns HTTP 403 and logs the attempt.

#### 6.3
**User Story:** As a system administrator, I want all file uploads to be stored outside the web root with randomized filenames so that uploaded files cannot be accessed via direct URL.

**Acceptance Criteria:**
- Given a successfully uploaded document, when a user attempts to access it via a guessed URL, then the server returns 404 or 403.
- Given a stored file, when its path is examined, then the filename is a UUID or hash — not the original filename.
- Given an authorized user requesting to view a document, when they click the view link, then the file is served through a controller that verifies their session and role before streaming the file.

---

### 7. Data Validation and Integrity

#### 7.1
**User Story:** As an HR admin, I want all employee data inputs to be validated before saving so that the database contains only accurate and consistent records.

**Acceptance Criteria:**
- Given a form submission, when any required field is empty, then the system highlights the field and shows a specific error message.
- Given a date of birth and date of employment, when the date of employment is before the date of birth, then the system rejects the record with a validation error.
- Given a years of service value, when it is negative or inconsistent with the date of employment, then the system rejects it.

#### 7.2
**User Story:** As a developer, I want the database to enforce referential integrity so that orphaned records cannot exist.

**Acceptance Criteria:**
- Given a document submission record, when the associated employee is deleted, then the document records are either cascaded or the deletion is blocked.
- Given a retirement eligibility record, when the associated employee is deleted, then the eligibility record is cascaded or the deletion is blocked.
- Given a foreign key constraint violation, when it occurs, then the system returns a user-friendly error rather than a raw database error.

---

### 8. Performance

#### 8.1
**User Story:** As an HR staff member, I want the system to respond quickly even with large employee datasets so that my work is not slowed down.

**Acceptance Criteria:**
- Given up to 10,000 active employee records, when the dashboard loads, then it renders within 3 seconds.
- Given a search query, when submitted, then results are returned within 2 seconds.
- Given a paginated employee list (25 per page), when navigating pages, then each page loads within 1 second.

#### 8.2
**User Story:** As a developer, I want the eligibility computation to be efficient so that the daily scheduled job completes in a reasonable time.

**Acceptance Criteria:**
- Given 10,000 active employee records, when the daily eligibility job runs, then it completes within 5 minutes.
- Given the job running, when it is in progress, then it does not block user-facing requests.

---

## Glossary

| Term | Definition |
|---|---|
| RA 8291 | Republic Act 8291, the GSIS Act of 1997, which governs retirement benefits for government employees in the Philippines |
| GSIS | Government Service Insurance System — the Philippine government agency managing retirement and insurance for public sector employees |
| Mandatory Retirement | Compulsory retirement upon reaching age 65, per RA 8291 Section 13 |
| Optional Retirement | Voluntary retirement available to employees aged 60 or older, or with at least 15 years of government service, per RA 8291 Section 12 |
| HRMO | Human Resource Management Office — the office responsible for managing employee records and HR processes |
| Eligibility Computation | The automated process of evaluating each employee's age and years of service against RA 8291 thresholds |
| Predictive Analytics | Machine learning-based forecasting that estimates the probability of an employee reaching retirement eligibility within a given time horizon |
| Document Completeness | A state where all required retirement documents for an employee have been submitted and approved |
| hr_staff | A system role with read and upload permissions but no approval or administrative capabilities |
| hr_admin | A system role with full system access including document approval, user management, and report export |
| RBAC | Role-Based Access Control — a security model where system permissions are assigned based on user roles |
| PDO | PHP Data Objects — a PHP extension for database access using prepared statements |
| CSRF | Cross-Site Request Forgery — a web security attack that CSRF tokens are designed to prevent |
