<?php
require_once __DIR__.'/admin-auth.php';admin_require_login();
require_once __DIR__.'/site-settings.php';
$message='لم يتم تصفير العداد.';
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST') {
    if(!admin_auth_csrf_valid()){http_response_code(403);$message='انتهت صلاحية النموذج؛ أعد تحميل الصفحة.';}
    else try {
        require __DIR__.'/admin_user_pass.php';$db=new mysqli($servername,$username,$password,$dbname);
        $db->query("UPDATE general_setting SET value=0 WHERE Key_s='counter'");$db->close();$message='تم تصفير العداد القديم. سجلات النقرات والزيارات لم تتغير.';
    }catch(Throwable $error){http_response_code(503);$message='تعذر تحديث العداد حالياً.';}
}
?>
<!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>العداد القديم</title><link rel="stylesheet" href="assets/analytics.css"></head><body><main class="report-shell"><section class="report-panel"><h1>تصفير العداد القديم</h1><p role="status"><?=site_escape($message)?></p><p>هذا الإجراء يخص عداد general_setting فقط، ولا يمس سجلات التقارير.</p><form method="post"><input type="hidden" name="csrf" value="<?=site_escape($_SESSION['admin_csrf'])?>"><button type="submit">تصفير العداد القديم</button></form><p><a href="admin.php">لوحة الإدارة</a></p></section></main></body></html>