<?php
/**
 * db_connect.php
 * Central MySQLi connection for the Mastercard Phishing Simulation System.
 * WAMP defaults: host localhost, user root, empty password.
 */

$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'phishing_db';

// Report mysqli problems as exceptions we handle ourselves (no warnings leaking to the page).
mysqli_report(MYSQLI_REPORT_OFF);

$conn = mysqli_connect($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);

if (!$conn) {
    http_response_code(500);
    echo '<div style="font-family:Poppins,Arial,sans-serif;max-width:640px;margin:80px auto;padding:28px;'
        . 'border:1px solid #f3c6cc;border-left:5px solid #EB001B;border-radius:12px;background:#fff5f6;color:#111a2b">'
        . '<h2 style="margin:0 0 10px;color:#EB001B">Database connection failed</h2>'
        . '<p style="margin:0 0 8px">' . htmlspecialchars(mysqli_connect_error(), ENT_QUOTES, 'UTF-8') . '</p>'
        . '<p style="margin:0;font-size:14px;color:#5b6b82">1. Start <strong>Apache</strong> and <strong>MySQL</strong> in WAMP.<br>'
        . '2. Import <strong>database.sql</strong> in phpMyAdmin so the <strong>phishing_db</strong> database exists.</p>'
        . '</div>';
    exit;
}

mysqli_set_charset($conn, 'utf8mb4');

/**
 * Escape a value for safe use inside a mysqli query.
 */
function db_escape($value)
{
    global $conn;
    return mysqli_real_escape_string($conn, (string) $value);
}

/**
 * Fetch a single scalar value (used for COUNT() queries).
 */
function db_scalar($sql, $default = 0)
{
    global $conn;
    $result = mysqli_query($conn, $sql);
    if (!$result) {
        return $default;
    }
    $row = mysqli_fetch_row($result);
    mysqli_free_result($result);
    return ($row && $row[0] !== null) ? $row[0] : $default;
}

/**
 * Two letter initials for avatars, e.g. "Ayesha Khan" -> "AK".
 */
function mc_initials($name)
{
    $parts = preg_split('/\s+/', trim((string) $name));
    $first = isset($parts[0]) && $parts[0] !== '' ? substr($parts[0], 0, 1) : 'A';
    $last  = count($parts) > 1 ? substr(end($parts), 0, 1) : '';
    return strtoupper($first . $last);
}

/**
 * CSS class for a status badge.
 */
function status_class($status)
{
    switch ($status) {
        case 'Phished':
            return 'st-phished';
        case 'Clicked':
            return 'st-clicked';
        case 'Reported':
            return 'st-reported';
        case 'Sent':
            return 'st-sent';
        case 'Opened':
            return 'st-opened';
        default:
            return 'st-notsent';
    }
}

/**
 * Format a MySQL datetime for display.
 */
function fmt_date($value, $format = 'd M Y, H:i')
{
    if (empty($value)) {
        return '&mdash;';
    }
    $ts = strtotime($value);
    return $ts ? date($format, $ts) : '&mdash;';
}
