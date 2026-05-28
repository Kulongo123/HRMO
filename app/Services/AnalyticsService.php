<?php
/**
 * AnalyticsService — dashboard summaries, forecasts, and trend reports
 */
class AnalyticsService
{
    /**
     * Get dashboard summary counts.
     * Auto-triggers eligibility computation if table is empty.
     */
    public static function getDashboardSummary(): array
    {
        // Ensure eligibility data exists
        $eligCount = (int) (Database::fetchOne(
            'SELECT COUNT(*) AS cnt FROM retirement_eligibilities'
        )['cnt'] ?? 0);
        if ($eligCount === 0) {
            EligibilityService::computeAll();
        }
        $totalActive = (int) (Database::fetchOne(
            "SELECT COUNT(*) AS cnt FROM employees WHERE employment_status = 'active'"
        )['cnt'] ?? 0);

        $mandatory = (int) (Database::fetchOne(
            "SELECT COUNT(*) AS cnt
             FROM retirement_eligibilities re
             JOIN employees e ON e.id = re.employee_id
             WHERE e.employment_status = 'active' AND re.eligibility_type = 'mandatory'"
        )['cnt'] ?? 0);

        $optional = (int) (Database::fetchOne(
            "SELECT COUNT(*) AS cnt
             FROM retirement_eligibilities re
             JOIN employees e ON e.id = re.employee_id
             WHERE e.employment_status = 'active' AND re.eligibility_type = 'optional'"
        )['cnt'] ?? 0);

        // Upcoming: already eligible (active) + will hit threshold within 12 months
        // Part A: already have eligibility record with eligible_date <= cutoff
        $cutoff = (new DateTime())->modify('+12 months')->format('Y-m-d');
        $upcomingA = (int) (Database::fetchOne(
            "SELECT COUNT(*) AS cnt
             FROM retirement_eligibilities re
             JOIN employees e ON e.id = re.employee_id
             WHERE e.employment_status = 'active'
               AND re.eligibility_type != 'none'
               AND re.eligible_date <= ?",
            [$cutoff]
        )['cnt'] ?? 0);

        // Part B: currently 'none' but will hit a threshold within 12 months
        $upcomingB = (int) (Database::fetchOne(
            "SELECT COUNT(*) AS cnt
             FROM employees e
             LEFT JOIN retirement_eligibilities re ON re.employee_id = e.id
             WHERE e.employment_status = 'active'
               AND (re.eligibility_type = 'none' OR re.id IS NULL)
               AND (
                   DATE_ADD(e.date_of_birth, INTERVAL 65 YEAR) BETWEEN CURDATE() AND ?
                   OR DATE_ADD(e.date_of_birth, INTERVAL 60 YEAR) BETWEEN CURDATE() AND ?
                   OR DATE_ADD(e.date_of_employment, INTERVAL 15 YEAR) BETWEEN CURDATE() AND ?
               )",
            [$cutoff, $cutoff, $cutoff]
        )['cnt'] ?? 0);

        $upcoming = $upcomingA + $upcomingB;

        $pendingDocs = (int) (Database::fetchOne(
            "SELECT COUNT(*) AS cnt FROM document_submissions WHERE status = 'pending'"
        )['cnt'] ?? 0);

        $notEligible = $totalActive - $mandatory - $optional;

        return [
            'total_active'    => $totalActive,
            'mandatory_count' => $mandatory,
            'optional_count'  => $optional,
            'upcoming_12mo'   => $upcoming,
            'pending_documents' => $pendingDocs,
            'not_eligible'    => max(0, $notEligible),
        ];
    }

    /**
     * Get retirement trends for the past N years.
     */
    public static function getRetirementTrends(int $years = 5): array
    {
        $currentYear = (int) date('Y');
        $startYear   = $currentYear - $years + 1;

        $rows = Database::fetchAll(
            "SELECT YEAR(eligible_date) AS yr,
                    eligibility_type,
                    COUNT(*) AS cnt
             FROM retirement_eligibilities re
             JOIN employees e ON e.id = re.employee_id
             WHERE eligibility_type != 'none'
               AND YEAR(eligible_date) BETWEEN ? AND ?
             GROUP BY YEAR(eligible_date), eligibility_type
             ORDER BY yr ASC",
            [$startYear, $currentYear]
        );

        // Build year-indexed structure
        $result = [];
        for ($y = $startYear; $y <= $currentYear; $y++) {
            $result[$y] = ['year' => $y, 'mandatory' => 0, 'optional' => 0];
        }
        foreach ($rows as $row) {
            if (isset($result[$row['yr']])) {
                $result[$row['yr']][$row['eligibility_type']] = (int) $row['cnt'];
            }
        }

        return array_values($result);
    }

    /**
     * Get department-level eligibility breakdown.
     */
    public static function getDepartmentBreakdown(): array
    {
        $cutoff = (new DateTime())->modify('+12 months')->format('Y-m-d');

        $rows = Database::fetchAll(
            "SELECT d.name AS department,
                    SUM(CASE WHEN re.eligibility_type = 'mandatory' THEN 1 ELSE 0 END) AS mandatory,
                    SUM(CASE WHEN re.eligibility_type = 'optional'  THEN 1 ELSE 0 END) AS optional,
                    SUM(CASE WHEN (
                        (re.eligibility_type != 'none' AND re.eligible_date <= ?)
                        OR (
                            (re.eligibility_type = 'none' OR re.id IS NULL)
                            AND (
                                DATE_ADD(e.date_of_birth, INTERVAL 65 YEAR) BETWEEN CURDATE() AND ?
                                OR DATE_ADD(e.date_of_birth, INTERVAL 60 YEAR) BETWEEN CURDATE() AND ?
                                OR DATE_ADD(e.date_of_employment, INTERVAL 15 YEAR) BETWEEN CURDATE() AND ?
                            )
                        )
                    ) THEN 1 ELSE 0 END) AS upcoming
             FROM departments d
             LEFT JOIN employees e ON e.department_id = d.id AND e.employment_status = 'active'
             LEFT JOIN retirement_eligibilities re ON re.employee_id = e.id
             GROUP BY d.id, d.name
             ORDER BY d.name ASC",
            [$cutoff, $cutoff, $cutoff, $cutoff]
        );

        return $rows;
    }

    /**
     * Get retirement forecast from Python microservice.
     * Falls back to cached data if the service is unavailable.
     */
    public static function getForecast(int $horizonMonths = 12): array
    {
        $employees = Database::fetchAll(
            "SELECT e.id AS employee_id, e.first_name, e.last_name,
                    e.date_of_birth, e.date_of_employment, e.department_id,
                    d.name AS department_name
             FROM employees e
             LEFT JOIN departments d ON d.id = e.department_id
             WHERE e.employment_status = 'active'",
        );

        if (empty($employees)) {
            return ['forecasts' => [], 'stale' => false, 'generated_at' => date('Y-m-d H:i:s')];
        }

        // Build feature payload
        $payload = array_map(function ($emp) {
            return [
                'employee_id'      => $emp['employee_id'],
                'age'              => compute_age($emp['date_of_birth']),
                'years_of_service' => compute_years_service($emp['date_of_employment']),
                'department_id'    => $emp['department_id'],
            ];
        }, $employees);

        // Try Python microservice
        try {
            $response = self::httpPost(ANALYTICS_URL . '/predict', [
                'employees'      => $payload,
                'horizon_months' => $horizonMonths,
            ]);

            if ($response && isset($response['forecasts'])) {
                // Upsert forecasts into DB
                foreach ($response['forecasts'] as $f) {
                    Database::execute(
                        'DELETE FROM retirement_forecasts WHERE employee_id = ?',
                        [$f['employee_id']]
                    );
                    Database::execute(
                        'INSERT INTO retirement_forecasts
                         (employee_id, forecast_date, probability_score, retirement_type, horizon_months, model_version)
                         VALUES (?, ?, ?, ?, ?, ?)',
                        [
                            $f['employee_id'],
                            $f['predicted_retirement_date'],
                            $f['probability_score'],
                            $f['retirement_type'],
                            $horizonMonths,
                            $response['model_version'] ?? ANALYTICS_MODEL_VERSION,
                        ]
                    );
                }

                // Merge with employee names
                $empMap = array_column($employees, null, 'employee_id');
                $forecasts = array_map(function ($f) use ($empMap) {
                    $emp = $empMap[$f['employee_id']] ?? [];
                    return array_merge($f, [
                        'first_name'      => $emp['first_name'] ?? '',
                        'last_name'       => $emp['last_name'] ?? '',
                        'department_name' => $emp['department_name'] ?? '',
                    ]);
                }, $response['forecasts']);

                return [
                    'forecasts'    => $forecasts,
                    'stale'        => false,
                    'generated_at' => date('Y-m-d H:i:s'),
                    'model_version'=> $response['model_version'] ?? ANALYTICS_MODEL_VERSION,
                ];
            }
        } catch (Exception) {
            // Fall through to cached data
        }

        // Fallback: return cached forecasts
        return self::getCachedForecasts($horizonMonths);
    }

    // ─── Private helpers ──────────────────────────────────────

    private static function getCachedForecasts(int $horizonMonths): array
    {
        $rows = Database::fetchAll(
            "SELECT rf.*, e.first_name, e.last_name, d.name AS department_name, rf.generated_at
             FROM retirement_forecasts rf
             JOIN employees e ON e.id = rf.employee_id
             LEFT JOIN departments d ON d.id = e.department_id
             WHERE rf.horizon_months = ?
             ORDER BY rf.probability_score DESC",
            [$horizonMonths]
        );

        $generatedAt = !empty($rows) ? $rows[0]['generated_at'] : null;

        return [
            'forecasts'    => $rows,
            'stale'        => true,
            'generated_at' => $generatedAt,
        ];
    }

    private static function httpPost(string $url, array $data): ?array
    {
        $json = json_encode($data);
        $ctx  = stream_context_create([
            'http' => [
                'method'  => 'POST',
                'header'  => "Content-Type: application/json\r\nContent-Length: " . strlen($json),
                'content' => $json,
                'timeout' => 10,
            ],
        ]);
        $result = @file_get_contents($url, false, $ctx);
        if ($result === false) return null;
        return json_decode($result, true);
    }
}
