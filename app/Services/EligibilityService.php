<?php
/**
 * EligibilityService — RA 8291 retirement eligibility computation
 */
class EligibilityService
{
    /**
     * Compute eligibility for a single employee and upsert the result.
     */
    public static function computeForEmployee(int $employeeId): array
    {
        $emp = Database::fetchOne(
            'SELECT id, date_of_birth, date_of_employment, employment_status FROM employees WHERE id = ?',
            [$employeeId]
        );

        if (!$emp || $emp['employment_status'] !== 'active') {
            return ['type' => 'none', 'eligible_date' => null];
        }

        $age          = compute_age($emp['date_of_birth']);
        $yearsService = compute_years_service($emp['date_of_employment']);
        $result       = self::applyRules($emp['date_of_birth'], $emp['date_of_employment'], $age, $yearsService);

        // Upsert: delete old record for this employee, insert new
        Database::execute('DELETE FROM retirement_eligibilities WHERE employee_id = ?', [$employeeId]);
        Database::execute(
            'INSERT INTO retirement_eligibilities
             (employee_id, eligibility_type, computed_age, computed_years_service, eligible_date, computed_at)
             VALUES (?, ?, ?, ?, ?, NOW())',
            [
                $employeeId,
                $result['type'],
                $age,
                $yearsService,
                $result['eligible_date'],
            ]
        );

        return $result;
    }

    /**
     * Compute eligibility for all active employees.
     * Returns count of processed records.
     */
    public static function computeAll(): int
    {
        $employees = Database::fetchAll(
            'SELECT id FROM employees WHERE employment_status = ?',
            ['active']
        );
        $count = 0;
        foreach ($employees as $emp) {
            self::computeForEmployee((int) $emp['id']);
            $count++;
        }
        return $count;
    }

    /**
     * Get employees who:
     *   (a) are already eligible and still active, OR
     *   (b) will reach mandatory/optional eligibility within $months from today.
     * Sorted by eligible_date ascending.
     */
    public static function getUpcoming(int $months = 12): array
    {
        self::autoComputeIfEmpty();
        $cutoff = (new DateTime())->modify("+{$months} months")->format('Y-m-d');

        // Part A: already have an eligibility record with eligible_date <= cutoff
        $partA = Database::fetchAll(
            "SELECT e.id, e.employee_id, e.first_name, e.last_name,
                    d.name AS department_name,
                    re.eligibility_type, re.computed_age, re.computed_years_service,
                    re.eligible_date,
                    DATEDIFF(re.eligible_date, CURDATE()) AS days_remaining
             FROM retirement_eligibilities re
             JOIN employees e ON e.id = re.employee_id
             LEFT JOIN departments d ON d.id = e.department_id
             WHERE e.employment_status = 'active'
               AND re.eligibility_type != 'none'
               AND re.eligible_date <= ?",
            [$cutoff]
        );

        // Part B: currently 'none' but will hit a threshold within $months
        $partB = Database::fetchAll(
            "SELECT e.id, e.employee_id, e.first_name, e.last_name,
                    d.name AS department_name,
                    CASE
                        WHEN DATE_ADD(e.date_of_birth, INTERVAL 65 YEAR) <= ?
                             THEN 'mandatory'
                        ELSE 'optional'
                    END AS eligibility_type,
                    TIMESTAMPDIFF(YEAR, e.date_of_birth, CURDATE()) AS computed_age,
                    ROUND(DATEDIFF(CURDATE(), e.date_of_employment) / 365.25, 2) AS computed_years_service,
                    LEAST(
                        DATE_ADD(e.date_of_birth, INTERVAL 65 YEAR),
                        DATE_ADD(e.date_of_birth, INTERVAL 60 YEAR),
                        DATE_ADD(e.date_of_employment, INTERVAL 15 YEAR)
                    ) AS eligible_date,
                    DATEDIFF(
                        LEAST(
                            DATE_ADD(e.date_of_birth, INTERVAL 65 YEAR),
                            DATE_ADD(e.date_of_birth, INTERVAL 60 YEAR),
                            DATE_ADD(e.date_of_employment, INTERVAL 15 YEAR)
                        ),
                        CURDATE()
                    ) AS days_remaining
             FROM employees e
             LEFT JOIN departments d ON d.id = e.department_id
             LEFT JOIN retirement_eligibilities re ON re.employee_id = e.id
             WHERE e.employment_status = 'active'
               AND (re.eligibility_type = 'none' OR re.id IS NULL)
               AND (
                   DATE_ADD(e.date_of_birth, INTERVAL 65 YEAR) BETWEEN CURDATE() AND ?
                   OR DATE_ADD(e.date_of_birth, INTERVAL 60 YEAR) BETWEEN CURDATE() AND ?
                   OR DATE_ADD(e.date_of_employment, INTERVAL 15 YEAR) BETWEEN CURDATE() AND ?
               )",
            [$cutoff, $cutoff, $cutoff, $cutoff]
        );

        // Merge, deduplicate by employee id, sort by eligible_date
        $merged = [];
        foreach (array_merge($partA, $partB) as $row) {
            $merged[$row['id']] = $row;
        }
        usort($merged, fn($a, $b) => strcmp($a['eligible_date'] ?? '', $b['eligible_date'] ?? ''));

        return array_values($merged);
    }

    /**
     * Get all active employees currently classified as mandatory.
     * Auto-computes if the eligibility table is empty.
     */
    public static function getMandatoryList(int $departmentId = 0): array
    {
        self::autoComputeIfEmpty();
        $params = ['active', 'mandatory'];
        $extra  = '';
        if ($departmentId > 0) {
            $extra    = ' AND e.department_id = ?';
            $params[] = $departmentId;
        }
        return Database::fetchAll(
            "SELECT e.id, e.employee_id, e.first_name, e.last_name,
                    d.name AS department_name, e.position,
                    re.computed_age, re.computed_years_service, re.eligible_date
             FROM retirement_eligibilities re
             JOIN employees e ON e.id = re.employee_id
             LEFT JOIN departments d ON d.id = e.department_id
             WHERE e.employment_status = ? AND re.eligibility_type = ?{$extra}
             ORDER BY re.eligible_date ASC",
            $params
        );
    }

    /**
     * Get all active employees currently classified as optional.
     * Auto-computes if the eligibility table is empty.
     */
    public static function getOptionalList(int $departmentId = 0): array
    {
        self::autoComputeIfEmpty();
        $params = ['active', 'optional'];
        $extra  = '';
        if ($departmentId > 0) {
            $extra    = ' AND e.department_id = ?';
            $params[] = $departmentId;
        }
        return Database::fetchAll(
            "SELECT e.id, e.employee_id, e.first_name, e.last_name,
                    d.name AS department_name, e.position,
                    re.computed_age, re.computed_years_service, re.eligible_date
             FROM retirement_eligibilities re
             JOIN employees e ON e.id = re.employee_id
             LEFT JOIN departments d ON d.id = e.department_id
             WHERE e.employment_status = ? AND re.eligibility_type = ?{$extra}
             ORDER BY re.eligible_date ASC",
            $params
        );
    }

    // ─── Private helpers ──────────────────────────────────────

    /**
     * Auto-compute eligibility for all active employees if the table is empty.
     * Prevents showing zeros on a fresh install before the first scheduled job runs.
     */
    private static function autoComputeIfEmpty(): void
    {
        $count = (int) (Database::fetchOne(
            'SELECT COUNT(*) AS cnt FROM retirement_eligibilities'
        )['cnt'] ?? 0);

        if ($count === 0) {
            self::computeAll();
        }
    }

    /**
     * Apply RA 8291 rules and return ['type', 'eligible_date'].
     */
    private static function applyRules(
        string $dob,
        string $doe,
        int    $age,
        float  $yearsService
    ): array {
        // Mandatory: age >= 65 (RA 8291 Section 13)
        if ($age >= 65) {
            $eligibleDate = self::addYears($dob, 65);
            return ['type' => 'mandatory', 'eligible_date' => $eligibleDate];
        }

        // Optional: age >= 60 OR years_service >= 15 (RA 8291 Section 12)
        $dates = [];
        if ($age >= 60) {
            $dates[] = self::addYears($dob, 60);
        }
        if ($yearsService >= 15) {
            $dates[] = self::addYears($doe, 15);
        }

        if (!empty($dates)) {
            sort($dates); // earliest first
            return ['type' => 'optional', 'eligible_date' => $dates[0]];
        }

        return ['type' => 'none', 'eligible_date' => null];
    }

    /**
     * Add N years to a date string and return Y-m-d.
     */
    private static function addYears(string $date, int $years): string
    {
        return (new DateTime($date))->modify("+{$years} years")->format('Y-m-d');
    }
}
