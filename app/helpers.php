<?php
/**
 * Global helper functions
 */

// ─── Session bootstrap ────────────────────────────────────────────────────────
if (session_status() === PHP_SESSION_NONE && !defined('CLI_MODE')) {
    session_start();
}

// ─── Output escaping ──────────────────────────────────────────────────────────

/**
 * Escape a string for safe HTML output.
 */
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Sanitize a string (trim + strip tags).
 */
function sanitize(string $value): string
{
    return trim(strip_tags($value));
}

// ─── CSRF ─────────────────────────────────────────────────────────────────────

/**
 * Generate (or retrieve) a CSRF token for the current session.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify the submitted CSRF token against the session token.
 */
function csrf_verify(): bool
{
    $submitted = $_POST['_csrf'] ?? '';
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $submitted);
}

/**
 * Output a hidden CSRF input field.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

// ─── Redirects & Flash ────────────────────────────────────────────────────────

/**
 * Redirect to a URL and exit.
 */
function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

/**
 * Store a flash message in the session.
 */
function flash(string $key, string $message, string $type = 'success'): void
{
    $_SESSION['flash'][$key] = ['message' => $message, 'type' => $type];
}

/**
 * Retrieve and clear a flash message.
 */
function get_flash(string $key): ?array
{
    if (isset($_SESSION['flash'][$key])) {
        $msg = $_SESSION['flash'][$key];
        unset($_SESSION['flash'][$key]);
        return $msg;
    }
    return null;
}

// ─── Date & Age helpers ───────────────────────────────────────────────────────

/**
 * Format a date string to a human-readable format.
 */
function format_date(?string $date, string $format = 'M d, Y'): string
{
    if (empty($date)) return '—';
    try {
        return (new DateTime($date))->format($format);
    } catch (Exception) {
        return '—';
    }
}

/**
 * Compute age in whole years from a date of birth string.
 */
function compute_age(string $dob): int
{
    try {
        $birth = new DateTime($dob);
        $today = new DateTime();
        return (int) $birth->diff($today)->y;
    } catch (Exception) {
        return 0;
    }
}

/**
 * Compute years of service as a decimal from a date of employment string.
 */
function compute_years_service(string $doe): float
{
    try {
        $start = new DateTime($doe);
        $today = new DateTime();
        $diff  = $start->diff($today);
        return round($diff->y + ($diff->m / 12) + ($diff->d / 365), 2);
    } catch (Exception) {
        return 0.0;
    }
}

/**
 * Return the number of days between today and a future date.
 * Returns negative if the date is in the past.
 */
function days_until(string $date): int
{
    try {
        $target = new DateTime($date);
        $today  = new DateTime('today');
        $diff   = $today->diff($target);
        return $diff->invert ? -$diff->days : $diff->days;
    } catch (Exception) {
        return 0;
    }
}

// ─── Pagination ───────────────────────────────────────────────────────────────

/**
 * Return the current page number from GET params (min 1).
 */
function current_page(): int
{
    return max(1, (int) ($_GET['page'] ?? 1));
}

/**
 * Return the SQL OFFSET for the current page.
 */
function page_offset(int $page, int $limit = PAGINATION_LIMIT): int
{
    return ($page - 1) * $limit;
}

/**
 * Return total number of pages.
 */
function total_pages(int $total, int $limit = PAGINATION_LIMIT): int
{
    return (int) ceil($total / max(1, $limit));
}

// ─── Misc ─────────────────────────────────────────────────────────────────────

/**
 * Generate a UUID v4.
 */
function uuid4(): string
{
    $data = random_bytes(16);
    $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
    $data[8] = chr(ord($data[8]) & 0x3f | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

/**
 * Return a Bootstrap badge class for an eligibility type.
 */
function eligibility_badge(string $type): string
{
    return match ($type) {
        'mandatory' => 'badge bg-danger',
        'optional'  => 'badge bg-warning text-dark',
        'none'      => 'badge bg-secondary',
        default     => 'badge bg-secondary',
    };
}

/**
 * Return a Bootstrap badge class for a document status.
 */
function status_badge(string $status): string
{
    return match ($status) {
        'approved' => 'badge bg-success',
        'rejected' => 'badge bg-danger',
        'pending'  => 'badge bg-warning text-dark',
        default    => 'badge bg-secondary',
    };
}

/**
 * Return the label for a document type key.
 */
function doc_type_label(string $key): string
{
    return DOCUMENT_TYPE_LABELS[$key] ?? ucwords(str_replace('_', ' ', $key));
}

/**
 * Abort with an HTTP status code and message.
 */
function abort(int $code, string $message = ''): never
{
    http_response_code($code);
    $titles = [403 => 'Forbidden', 404 => 'Not Found', 500 => 'Server Error'];
    $title  = $titles[$code] ?? 'Error';
    echo "<!DOCTYPE html><html><head><title>{$code} {$title}</title></head><body>";
    echo "<h1>{$code} {$title}</h1>";
    if ($message) echo "<p>" . e($message) . "</p>";
    echo "</body></html>";
    exit;
}
