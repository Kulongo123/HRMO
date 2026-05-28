# Scheduled Jobs — Windows Task Scheduler Setup

## Job 1: Daily Eligibility Computation

Runs every day at midnight to recompute retirement eligibility for all active employees.

### Steps:
1. Open **Task Scheduler** (search in Start menu)
2. Click **Create Basic Task**
3. Name: `HRMO Daily Eligibility`
4. Trigger: **Daily** at **12:00 AM**
5. Action: **Start a program**
   - Program: `C:\xampp\php\php.exe`
   - Arguments: `C:\xampp\htdocs\HRMO\jobs\run_eligibility.php`
   - Start in: `C:\xampp\htdocs\HRMO`
6. Finish

Logs are written to: `storage/logs/eligibility_YYYY-MM-DD.log`

---

## Job 2: Weekly Forecast Refresh

Runs every Monday to refresh the ML-based retirement forecasts.

### Steps:
1. Open **Task Scheduler**
2. Click **Create Basic Task**
3. Name: `HRMO Weekly Forecast`
4. Trigger: **Weekly** on **Monday** at **1:00 AM**
5. Action: **Start a program**
   - Program: `C:\xampp\php\php.exe`
   - Arguments: `C:\xampp\htdocs\HRMO\jobs\run_forecast.php`
   - Start in: `C:\xampp\htdocs\HRMO`
6. Finish

Logs are written to: `storage/logs/forecast_YYYY-MM-DD.log`

---

## Manual Execution

You can also run jobs manually from the command line:

```cmd
cd C:\xampp\htdocs\HRMO
C:\xampp\php\php.exe jobs\run_eligibility.php
C:\xampp\php\php.exe jobs\run_forecast.php
```

Or trigger eligibility recomputation from the web UI:
**Eligibility → Overview → "Recompute Now"** button (hr_admin only)
