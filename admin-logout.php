<?php
require_once __DIR__ . '/admin-auth.php';
admin_auth_start();
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST'); http_response_code(405); exit('الخروج يتطلب طلب POST.');
}
if (!admin_auth_csrf_valid()) { http_response_code(403); exit('طلب غير صالح.'); }
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => $params['path'],
        'domain' => $params['domain'], 'secure' => $params['secure'], 'httponly' => true, 'samesite' => 'Lax']);
}
session_destroy();
header('Location: admin-login.php', true, 303);
exit;
