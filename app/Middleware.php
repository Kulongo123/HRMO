<?php
/**
 * Middleware — authentication and authorization guards
 */
class Middleware
{
    /**
     * Require an authenticated session.
     * Redirects to login if not authenticated or session expired.
     */
    public static function requireAuth(): void
    {
        if (!Auth::check()) {
            flash('error', 'Please log in to continue.', 'warning');
            redirect(APP_URL . '/login.php');
        }
        self::refreshActivity();
    }

    /**
     * Require a specific role.
     * Returns 403 and logs the attempt if the user lacks the role.
     */
    public static function requireRole(string $role): void
    {
        self::requireAuth();
        if (!Auth::hasRole($role)) {
            // Log unauthorized access attempt
            $user = Auth::user();
            Database::execute(
                'INSERT INTO audit_logs (user_id, action, table_name, ip_address) VALUES (?, ?, ?, ?)',
                [
                    $user['id'] ?? null,
                    'unauthorized_access',
                    $_SERVER['REQUEST_URI'] ?? '',
                    $_SERVER['REMOTE_ADDR'] ?? '',
                ]
            );
            abort(403, 'You do not have permission to access this page.');
        }
    }

    /**
     * Refresh the last activity timestamp.
     */
    public static function refreshActivity(): void
    {
        $_SESSION['last_activity'] = time();
    }

    /**
     * Verify CSRF token on POST requests.
     * Aborts with 403 if invalid.
     */
    public static function verifyCsrf(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_verify()) {
            $user = Auth::user();
            Database::execute(
                'INSERT INTO audit_logs (user_id, action, table_name, ip_address) VALUES (?, ?, ?, ?)',
                [
                    $user['id'] ?? null,
                    'csrf_failure',
                    $_SERVER['REQUEST_URI'] ?? '',
                    $_SERVER['REMOTE_ADDR'] ?? '',
                ]
            );
            abort(403, 'Invalid security token. Please refresh the page and try again.');
        }
    }
}
