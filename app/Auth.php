<?php
/**
 * Auth — session-based authentication
 */
class Auth
{
    /**
     * Attempt to log in a user.
     * Returns true on success, false on failure.
     */
    public static function login(string $username, string $password): bool
    {
        $user = Database::fetchOne(
            'SELECT id, username, password, full_name, role, is_active FROM users WHERE username = ? LIMIT 1',
            [sanitize($username)]
        );

        if (!$user || !$user['is_active'] || !password_verify($password, $user['password'])) {
            return false;
        }

        // Regenerate session ID to prevent fixation
        session_regenerate_id(true);

        $_SESSION['user_id']       = $user['id'];
        $_SESSION['username']      = $user['username'];
        $_SESSION['full_name']     = $user['full_name'];
        $_SESSION['role']          = $user['role'];
        $_SESSION['last_activity'] = time();

        return true;
    }

    /**
     * Destroy the current session (logout).
     */
    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(), '', time() - 42000,
                $params['path'], $params['domain'],
                $params['secure'], $params['httponly']
            );
        }
        session_destroy();
    }

    /**
     * Check if the current session is authenticated and not expired.
     */
    public static function check(): bool
    {
        if (empty($_SESSION['user_id'])) {
            return false;
        }
        // Session timeout
        if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > SESSION_LIFETIME) {
            self::logout();
            return false;
        }
        return true;
    }

    /**
     * Return the current authenticated user array, or null.
     */
    public static function user(): ?array
    {
        if (!self::check()) return null;
        return [
            'id'        => $_SESSION['user_id'],
            'username'  => $_SESSION['username'],
            'full_name' => $_SESSION['full_name'],
            'role'      => $_SESSION['role'],
        ];
    }

    /**
     * Check if the current user has the given role.
     */
    public static function hasRole(string $role): bool
    {
        return ($_SESSION['role'] ?? '') === $role;
    }

    /**
     * Check if the current user is an hr_admin.
     */
    public static function isAdmin(): bool
    {
        return self::hasRole('hr_admin');
    }

    /**
     * Return the current user's ID, or null.
     */
    public static function id(): ?int
    {
        return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
    }
}
