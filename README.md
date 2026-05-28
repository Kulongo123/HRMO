# HRMO Smart Retirement Management System

A web-based HR system for managing employee retirement eligibility, digital documents, and predictive analytics — built with PHP, MySQL, Bootstrap 5, and Python (Flask + Scikit-learn).

---

## Quick Start (XAMPP)

### 1. Place the project
Copy this folder to `C:\xampp\htdocs\HRMO`

### 2. Create the database
1. Open **phpMyAdmin** → `http://localhost/phpmyadmin`
2. Run `database/schema.sql` (creates `hrmo_db` and all tables)
3. Run `database/seed.sql` (inserts departments, sample employees)
4. Run the password fixer:
   ```
   php database/generate_passwords.php
   ```
   Copy the two `UPDATE` statements it outputs and run them in phpMyAdmin.

### 3. Configure database connection
Edit `config/database.php` if your MySQL credentials differ from the defaults (`root` / no password).

### 4. Open the app
Visit: `http://localhost/HRMO/public/login.php`

**Default credentials:**
| Username | Password | Role     |
|----------|----------|----------|
| admin    | admin123 | hr_admin |
| staff    | staff123 | hr_staff |

> Change these passwords immediately after first login.

---

## Python Analytics Microservice (Optional)

The forecast module works without Python — it falls back to cached data. To enable live ML predictions:

```bash
cd analytics
pip install -r requirements.txt
python model.py        # train the model (run once)
python app.py          # start the API on http://localhost:5000
```

---

## Scheduled Jobs

Run these via **Windows Task Scheduler** or manually from the command line:

```bash
# Daily eligibility recomputation (run at midnight)
php C:\xampp\htdocs\HRMO\jobs\run_eligibility.php

# Weekly forecast refresh
php C:\xampp\htdocs\HRMO\jobs\run_forecast.php
```

See `README_JOBS.md` for Task Scheduler setup instructions.

---

## Project Structure

```
HRMO/
├── analytics/          Python Flask microservice
│   ├── app.py          REST API (POST /predict)
│   ├── model.py        ML model training & prediction
│   └── requirements.txt
├── app/
│   ├── Auth.php        Session authentication
│   ├── bootstrap.php   App bootstrapper
│   ├── Database.php    PDO singleton
│   ├── helpers.php     Utility functions
│   ├── Middleware.php  Auth & CSRF guards
│   ├── Exports/        CSV exporter
│   ├── Models/         Employee model
│   ├── Services/       Eligibility, Document, Analytics
│   └── Validators/     Input validation
├── config/
│   ├── app.php         App constants
│   └── database.php    DB credentials
├── database/
│   ├── schema.sql      Table definitions
│   └── seed.sql        Sample data
├── jobs/               CLI scheduled scripts
├── public/             Web root
│   ├── assets/         CSS & JS
│   ├── analytics/      Forecast, trends, departments
│   ├── documents/      Upload, list, review, checklist
│   ├── eligibility/    Mandatory, optional, upcoming
│   ├── employees/      CRUD pages
│   ├── reports/        Generate & export
│   ├── api/            JSON endpoints
│   ├── dashboard.php
│   ├── login.php
│   └── logout.php
├── resources/views/    Layout & component templates
└── storage/            Uploads & logs (not web-accessible)
```

---

## Technology Stack

| Layer     | Technology                        |
|-----------|-----------------------------------|
| Frontend  | HTML, CSS, Bootstrap 5, Chart.js 4, DataTables |
| Backend   | PHP 8.1+, PDO                     |
| Database  | MySQL 8.0+                        |
| Analytics | Python 3.10+, Flask, Scikit-learn |
| Dev Tools | XAMPP, VS Code, phpMyAdmin        |

---

## Security Notes

- All passwords hashed with `bcrypt` (cost 12)
- All DB queries use PDO prepared statements
- CSRF tokens on every POST form
- Uploaded files stored outside web root with UUID filenames
- Role-based access: `hr_staff` (read + upload) / `hr_admin` (full access)
- Session timeout: 30 minutes of inactivity
