<?php
require_once __DIR__ . '/admin-auth.php';
admin_auth_start();
$next = admin_auth_destination($_POST['next'] ?? $_GET['next'] ?? 'admin.php');
if (admin_auth_logged_in()) { header('Location: ' . $next, true, 303); exit; }
$error = '';
$username = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';
$credentials = admin_auth_credentials();
if ($credentials === null) {
    http_response_code(503);
    $error = 'بيانات دخول الإدارة غير مهيأة أو غير صالحة. يرجى إعدادها من أداة التشغيل الخاصة بالمسؤول.';
} elseif (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!admin_auth_csrf_valid()) {
        http_response_code(403);
        $error = 'انتهت صلاحية الصفحة، أعد تحميلها ثم حاول مجدداً.';
    } else {
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $validUsername = strlen($username) <= 200 && password_verify($username, $credentials['username_hash']);
        $validPassword = strlen($password) <= 1024 && password_verify($password, $credentials['password_hash']);
        if ($validUsername && $validPassword) {
            session_regenerate_id(true);
            $_SESSION = ['admin_auth_version' => hash('sha256', $credentials['username_hash'] . $credentials['password_hash']),
                'admin_csrf' => bin2hex(random_bytes(24))];
            header('Location: ' . $next, true, 303);
            exit;
        }
        http_response_code(401);
        $error = 'اسم المستخدم أو كلمة المرور غير صحيحة.';
    }
}
function login_escape($value) { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
?>
<!doctype html>
<html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>دخول الإدارة | منصة الأنشطة</title><link rel="stylesheet" href="assets/admin-login.css"></head>
<body><main class="login-card"><div class="login-mark" aria-hidden="true">⌂</div><h1>دخول الإدارة</h1><p class="intro">أهلاً بك في منصة الأنشطة. سجّل دخولك لإدارة موقعك.</p>
<?php if ($error): ?><p class="login-error" role="alert"><?= login_escape($error) ?></p><?php endif; ?>
<form method="post" action="admin-login.php">
<input type="hidden" name="csrf" value="<?= login_escape($_SESSION['admin_csrf']) ?>"><input type="hidden" name="next" value="<?= login_escape($next) ?>">
<label for="username">اسم المستخدم</label><input id="username" name="username" autocomplete="username" maxlength="200" value="<?= login_escape($username) ?>" required autofocus>
<label for="password">كلمة المرور</label><input id="password" type="password" name="password" autocomplete="current-password" maxlength="1024" required>
<button type="submit"<?= $credentials === null ? ' disabled' : '' ?>>تسجيل الدخول</button></form><a class="back-link" href="index.php">العودة إلى الموقع</a></main></body></html>
