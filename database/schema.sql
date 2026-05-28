-- ============================================================
-- HRMO Smart Retirement Management System — Database Schema
-- MySQL 8.0+  |  Character set: utf8mb4
-- ============================================================

CREATE DATABASE IF NOT EXISTS hrmo_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE hrmo_db;

-- ─── Users ───────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS users (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username   VARCHAR(100) NOT NULL UNIQUE,
    password   VARCHAR(255) NOT NULL,
    full_name  VARCHAR(200) NOT NULL,
    role       ENUM('hr_staff','hr_admin') NOT NULL DEFAULT 'hr_staff',
    is_active  TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── Departments ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS departments (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(200) NOT NULL,
    code       VARCHAR(20)  NOT NULL UNIQUE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── Employees ───────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS employees (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    employee_id       VARCHAR(50)  NOT NULL UNIQUE,
    first_name        VARCHAR(100) NOT NULL,
    last_name         VARCHAR(100) NOT NULL,
    middle_name       VARCHAR(100) DEFAULT NULL,
    date_of_birth     DATE         NOT NULL,
    date_of_employment DATE        NOT NULL,
    position          VARCHAR(200) NOT NULL,
    department_id     INT UNSIGNED NOT NULL,
    employment_status ENUM('active','retired','separated') NOT NULL DEFAULT 'active',
    created_by        INT UNSIGNED DEFAULT NULL,
    created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_emp_dept   FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE RESTRICT,
    CONSTRAINT fk_emp_user   FOREIGN KEY (created_by)    REFERENCES users(id)       ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX idx_emp_dob    ON employees (date_of_birth);
CREATE INDEX idx_emp_doe    ON employees (date_of_employment);
CREATE INDEX idx_emp_status ON employees (employment_status);
CREATE INDEX idx_emp_dept   ON employees (department_id);
CREATE INDEX idx_emp_name   ON employees (last_name, first_name);

-- ─── Retirement Eligibilities ────────────────────────────────
CREATE TABLE IF NOT EXISTS retirement_eligibilities (
    id                     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    employee_id            INT UNSIGNED NOT NULL,
    eligibility_type       ENUM('mandatory','optional','none') NOT NULL,
    computed_age           INT UNSIGNED NOT NULL,
    computed_years_service DECIMAL(5,2) NOT NULL,
    eligible_date          DATE         DEFAULT NULL,
    computed_at            DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    notes                  TEXT         DEFAULT NULL,
    CONSTRAINT fk_elig_emp FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX idx_elig_emp    ON retirement_eligibilities (employee_id);
CREATE INDEX idx_elig_type   ON retirement_eligibilities (eligibility_type);
CREATE INDEX idx_elig_date   ON retirement_eligibilities (eligible_date);

-- ─── Document Submissions ────────────────────────────────────
CREATE TABLE IF NOT EXISTS document_submissions (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    employee_id      INT UNSIGNED NOT NULL,
    document_type    ENUM('birth_certificate','service_record','clearance','application_form','medical_certificate') NOT NULL,
    file_path        VARCHAR(500) NOT NULL,
    file_name        VARCHAR(255) NOT NULL,
    file_size        INT UNSIGNED NOT NULL,
    mime_type        VARCHAR(100) NOT NULL,
    status           ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    reviewed_by      INT UNSIGNED DEFAULT NULL,
    reviewed_at      DATETIME     DEFAULT NULL,
    rejection_reason TEXT         DEFAULT NULL,
    uploaded_by      INT UNSIGNED NOT NULL,
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_doc_emp      FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
    CONSTRAINT fk_doc_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id)     ON DELETE SET NULL,
    CONSTRAINT fk_doc_uploader FOREIGN KEY (uploaded_by) REFERENCES users(id)     ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX idx_doc_emp    ON document_submissions (employee_id);
CREATE INDEX idx_doc_status ON document_submissions (status);
CREATE INDEX idx_doc_type   ON document_submissions (document_type);

-- ─── Retirement Forecasts ────────────────────────────────────
CREATE TABLE IF NOT EXISTS retirement_forecasts (
    id                   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    employee_id          INT UNSIGNED    NOT NULL,
    forecast_date        DATE            NOT NULL,
    probability_score    DECIMAL(5,4)    NOT NULL,
    retirement_type      ENUM('mandatory','optional') NOT NULL,
    horizon_months       INT UNSIGNED    NOT NULL,
    model_version        VARCHAR(50)     NOT NULL DEFAULT '1.0.0',
    generated_at         DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_forecast_emp FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX idx_forecast_emp  ON retirement_forecasts (employee_id);
CREATE INDEX idx_forecast_date ON retirement_forecasts (forecast_date);

-- ─── Audit Logs ──────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS audit_logs (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED DEFAULT NULL,
    action     VARCHAR(100) NOT NULL,
    table_name VARCHAR(100) NOT NULL,
    record_id  INT UNSIGNED DEFAULT NULL,
    old_values JSON         DEFAULT NULL,
    new_values JSON         DEFAULT NULL,
    ip_address VARCHAR(45)  DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX idx_audit_user   ON audit_logs (user_id);
CREATE INDEX idx_audit_table  ON audit_logs (table_name, record_id);
CREATE INDEX idx_audit_action ON audit_logs (action);
