<?php
// One-click sign-in from the Mntsher panel. The token works once, for one minute, and only the linked panel can ask for one.
require_once __DIR__.'/admin-auth.php';
require_once __DIR__.'/site-panel-auth.php';

header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: no-referrer');
admin_auth_start();

$credentials = admin_auth_credentials();
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && $credentials !== null && panel_login_consume($_GET['t'] ?? null)) {
    session_regenerate_id(true);
    $_SESSION = ['admin_auth_version' => hash('sha256', $credentials['username_hash'].$credentials['password_hash']),
        'admin_csrf' => bin2hex(random_bytes(24))];
    header('Location: admin.php', true, 303);
    exit;
}

header('Location: admin-login.php', true, 303);
