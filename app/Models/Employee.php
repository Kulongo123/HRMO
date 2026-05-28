<?php
/**
 * Employee Model
 */
class Employee
{
    /**
     * Create a new employee record.
     */
    public static function create(array $data): int
    {
        Database::execute(
            'INSERT INTO employees
             (employee_id, first_name, last_name, middle_name, date_of_birth,
              date_of_employment, position, department_id, employment_status, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $data['employee_id'],
                $data['first_name'],
                $data['last_name'],
                $data['middle_name'] ?? null,
                $data['date_of_birth'],
                $data['date_of_employment'],
                $data['position'],
                $data['department_id'],
                $data['employment_status'] ?? 'active',
                $data['created_by'] ?? Auth::id(),
            ]
        );
        $id = (int) Database::lastInsertId();
        self::auditLog('create', $id, null, $data);
        return $id;
    }

    /**
     * Update an existing employee record.
     */
    public static function update(int $id, array $data): void
    {
        $old = self::findById($id);
        Database::execute(
            'UPDATE employees SET
             employee_id=?, first_name=?, last_name=?, middle_name=?,
             date_of_birth=?, date_of_employment=?, position=?,
             department_id=?, employment_status=?
             WHERE id=?',
            [
                $data['employee_id'],
                $data['first_name'],
                $data['last_name'],
                $data['middle_name'] ?? null,
                $data['date_of_birth'],
                $data['date_of_employment'],
                $data['position'],
                $data['department_id'],
                $data['employment_status'],
                $id,
            ]
        );
        self::auditLog('update', $id, $old, $data);
    }

    /**
     * Deactivate (soft-delete) an employee by setting status to 'separated'.
     */
    public static function deactivate(int $id, string $status = 'separated'): void
    {
        $old = self::findById($id);
        Database::execute(
            'UPDATE employees SET employment_status = ? WHERE id = ?',
            [$status, $id]
        );
        self::auditLog('deactivate', $id, $old, ['employment_status' => $status]);
    }

    /**
     * Find an employee by primary key.
     */
    public static function findById(int $id): ?array
    {
        return Database::fetchOne(
            'SELECT e.*, d.name AS department_name
             FROM employees e
             LEFT JOIN departments d ON d.id = e.department_id
             WHERE e.id = ?',
            [$id]
        );
    }

    /**
     * Find an employee by their government employee_id string.
     */
    public static function findByEmployeeId(string $empId): ?array
    {
        return Database::fetchOne(
            'SELECT e.*, d.name AS department_name
             FROM employees e
             LEFT JOIN departments d ON d.id = e.department_id
             WHERE e.employee_id = ?',
            [$empId]
        );
    }

    /**
     * Search and filter employees with pagination.
     * Returns ['data' => [...], 'total' => int]
     */
    public static function search(string $query = '', array $filters = [], int $page = 1): array
    {
        $where  = ['1=1'];
        $params = [];

        if ($query !== '') {
            $like = '%' . $query . '%';
            $where[]  = '(e.employee_id LIKE ? OR e.first_name LIKE ? OR e.last_name LIKE ? OR d.name LIKE ?)';
            $params   = array_merge($params, [$like, $like, $like, $like]);
        }

        if (!empty($filters['status'])) {
            $where[]  = 'e.employment_status = ?';
            $params[] = $filters['status'];
        }

        if (!empty($filters['department_id'])) {
            $where[]  = 'e.department_id = ?';
            $params[] = (int) $filters['department_id'];
        }

        $whereStr = implode(' AND ', $where);
        $total    = (int) Database::fetchOne(
            "SELECT COUNT(*) AS cnt FROM employees e LEFT JOIN departments d ON d.id = e.department_id WHERE {$whereStr}",
            $params
        )['cnt'];

        $offset = page_offset($page);
        $data   = Database::fetchAll(
            "SELECT e.*, d.name AS department_name
             FROM employees e
             LEFT JOIN departments d ON d.id = e.department_id
             WHERE {$whereStr}
             ORDER BY e.last_name ASC, e.first_name ASC
             LIMIT " . PAGINATION_LIMIT . " OFFSET {$offset}",
            $params
        );

        return ['data' => $data, 'total' => $total];
    }

    /**
     * Get all active employees (no pagination).
     */
    public static function getAllActive(): array
    {
        return Database::fetchAll(
            'SELECT e.*, d.name AS department_name
             FROM employees e
             LEFT JOIN departments d ON d.id = e.department_id
             WHERE e.employment_status = ?
             ORDER BY e.last_name ASC, e.first_name ASC',
            ['active']
        );
    }

    /**
     * Count employees grouped by employment_status.
     */
    public static function countByStatus(): array
    {
        $rows = Database::fetchAll(
            'SELECT employment_status, COUNT(*) AS cnt FROM employees GROUP BY employment_status'
        );
        $result = ['active' => 0, 'retired' => 0, 'separated' => 0];
        foreach ($rows as $row) {
            $result[$row['employment_status']] = (int) $row['cnt'];
        }
        return $result;
    }

    /**
     * Get an employee with their latest eligibility record.
     */
    public static function getWithEligibility(int $id): ?array
    {
        return Database::fetchOne(
            'SELECT e.*, d.name AS department_name,
                    re.eligibility_type, re.computed_age, re.computed_years_service,
                    re.eligible_date, re.computed_at
             FROM employees e
             LEFT JOIN departments d ON d.id = e.department_id
             LEFT JOIN retirement_eligibilities re ON re.employee_id = e.id
             WHERE e.id = ?
             ORDER BY re.computed_at DESC
             LIMIT 1',
            [$id]
        );
    }

    /**
     * Get all departments for dropdowns.
     */
    public static function getDepartments(): array
    {
        return Database::fetchAll('SELECT id, name, code FROM departments ORDER BY name ASC');
    }

    // ─── Private helpers ──────────────────────────────────────

    private static function auditLog(string $action, int $recordId, ?array $old, array $new): void
    {
        Database::execute(
            'INSERT INTO audit_logs (user_id, action, table_name, record_id, old_values, new_values, ip_address)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [
                Auth::id(),
                $action,
                'employees',
                $recordId,
                $old ? json_encode($old) : null,
                json_encode($new),
                $_SERVER['REMOTE_ADDR'] ?? null,
            ]
        );
    }
}
