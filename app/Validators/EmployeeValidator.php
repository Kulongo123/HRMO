<?php
/**
 * EmployeeValidator — validates employee form data
 */
class EmployeeValidator
{
    /**
     * Validate employee data.
     * Returns an array of field => error message pairs.
     * Empty array means valid.
     */
    public static function validate(array $data, ?int $excludeId = null): array
    {
        $errors = [];

        // employee_id
        if (empty(trim($data['employee_id'] ?? ''))) {
            $errors['employee_id'] = 'Employee ID is required.';
        } else {
            $existing = Database::fetchOne(
                'SELECT id FROM employees WHERE employee_id = ?' . ($excludeId ? ' AND id != ?' : ''),
                $excludeId ? [$data['employee_id'], $excludeId] : [$data['employee_id']]
            );
            if ($existing) {
                $errors['employee_id'] = 'This Employee ID is already in use.';
            }
        }

        // first_name
        if (empty(trim($data['first_name'] ?? ''))) {
            $errors['first_name'] = 'First name is required.';
        }

        // last_name
        if (empty(trim($data['last_name'] ?? ''))) {
            $errors['last_name'] = 'Last name is required.';
        }

        // date_of_birth
        if (empty($data['date_of_birth'])) {
            $errors['date_of_birth'] = 'Date of birth is required.';
        } else {
            try {
                $dob   = new DateTime($data['date_of_birth']);
                $today = new DateTime();
                if ($dob >= $today) {
                    $errors['date_of_birth'] = 'Date of birth must be in the past.';
                } elseif ($dob->diff($today)->y < 18) {
                    $errors['date_of_birth'] = 'Employee must be at least 18 years old.';
                }
            } catch (Exception) {
                $errors['date_of_birth'] = 'Invalid date of birth.';
            }
        }

        // date_of_employment
        if (empty($data['date_of_employment'])) {
            $errors['date_of_employment'] = 'Date of employment is required.';
        } elseif (empty($errors['date_of_birth'])) {
            try {
                $doe = new DateTime($data['date_of_employment']);
                $dob = new DateTime($data['date_of_birth']);
                if ($doe <= $dob) {
                    $errors['date_of_employment'] = 'Date of employment must be after date of birth.';
                }
            } catch (Exception) {
                $errors['date_of_employment'] = 'Invalid date of employment.';
            }
        }

        // position
        if (empty(trim($data['position'] ?? ''))) {
            $errors['position'] = 'Position is required.';
        }

        // department_id
        if (empty($data['department_id'])) {
            $errors['department_id'] = 'Department is required.';
        } else {
            $dept = Database::fetchOne('SELECT id FROM departments WHERE id = ?', [(int) $data['department_id']]);
            if (!$dept) {
                $errors['department_id'] = 'Invalid department selected.';
            }
        }

        // employment_status
        $validStatuses = ['active', 'retired', 'separated'];
        if (!in_array($data['employment_status'] ?? '', $validStatuses, true)) {
            $errors['employment_status'] = 'Invalid employment status.';
        }

        return $errors;
    }
}
