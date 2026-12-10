<?php
require_once __DIR__.'/site-private-paths.php';
function admin_auth_start() {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_set_cookie_params(['httponly' => true, 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'samesite' => 'Lax', 'path' => '/']);
        session_start();
    }
    if (!headers_sent()) header('Cache-Control: no-store, private');
    if (empty($_SESSION['admin_csrf'])) $_SESSION['admin_csrf'] = bin2hex(random_bytes(24));
}

function admin_credentials_path() {
    return getenv('KHA_ADMIN_CREDENTIALS') ?: site_private_find_file('admin-credentials.json',__DIR__);
}

function admin_auth_credentials() {
    $path = realpath(admin_credentials_path());
    $public = realpath(__DIR__);
    if (!$path || !$public) return null;
    $normalized = strtolower(str_replace('\\', '/', $path));
    $root = strtolower(str_replace('\\', '/', $public));
    if (strpos($normalized, $root . '/') === 0) return null;
    $data = json_decode((string) @file_get_contents($path), true);
    if (!is_array($data)) return null;
    foreach (['username_hash', 'password_hash'] as $key) {
        if (!is_string($data[$key] ?? null) || empty(password_get_info($data[$key])['algo'])) return null;
    }
    return $data;
}

function admin_auth_logged_in() {
    $credentials = admin_auth_credentials();
    return $credentials !== null && isset($_SESSION['admin_auth_version'])
        && hash_equals(hash('sha256', $credentials['username_hash'] . $credentials['password_hash']), $_SESSION['admin_auth_version']);
}

function admin_auth_destination($value) {
    // Only fixed local entry points, including installations in a subdirectory.
    return is_string($value) && in_array($value, ['admin.php','admin-panel.php','admin-short-links.php','admin-sitemap.php','combined_report.php','view_clicks.php','visits.php','daily_clicks.php','daily_visits.php','visit_details.php','select_date_visits.php','analytics-report.php','clicks_chart.php'], true) ? $value : 'admin.php';
}

function admin_require_login() {
    admin_auth_start();
    if (!admin_auth_logged_in()) {
        $destination = basename($_SERVER['SCRIPT_NAME'] ?? 'admin.php');
        header('Location: admin-login.php?next=' . rawurlencode(admin_auth_destination($destination)), true, 303);
        exit;
    }
}

function admin_auth_csrf_valid() {
    return is_string($_POST['csrf'] ?? null) && hash_equals($_SESSION['admin_csrf'], $_POST['csrf']);
}
