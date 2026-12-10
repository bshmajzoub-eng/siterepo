<?php
require_once __DIR__.'/admin-auth.php';admin_require_login();
require_once __DIR__.'/site-settings.php';
$settings=site_load_settings();$error='';$rows=[];
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST') {
    if(!admin_auth_csrf_valid()){http_response_code(403);$error='تعذر التحقق من الطلب. أعد تحميل الصفحة.';}
    elseif(!site_store_enabled()){$error='التخزين الموقّع غير مفعّل.';}
    else try {
        $revision=filter_var($_POST['revision']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        if($revision===false || $revision===null)throw new RuntimeException();
        $matches=site_store_history($revision);$row=$matches[0]??null;
        if(!$row||!$row['valid'])throw new RuntimeException();
        $GLOBALS['site_settings_save_source']='restore';
        if(!site_save_settings($row['settings']))throw new RuntimeException();
        $_SESSION['admin_saved']='تم استرجاع الإعدادات كنسخة جديدة موقّعة.';
        header('Location: admin.php',true,303);exit;
    }catch(Throwable $e){http_response_code(422);$error='تعذر استرجاع النسخة. اختر نسخة سليمة وتحقق من اتصال قاعدة البيانات.';}
}elseif(($_SERVER['REQUEST_METHOD']??'GET')!=='GET'){http_response_code(405);header('Allow: GET, POST');exit;}
if(site_store_enabled())try{$rows=site_store_history();}catch(Throwable $e){$error='تعذر تحميل السجل؛ النسخة السليمة ما زالت مستخدمة.';}
?><!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>سجل إعدادات الموقع</title><link rel="stylesheet" href="assets/analytics.css"></head><body><main class="report-shell"><header class="report-heading"><div><h1>سجل الإعدادات</h1><p>الاسترجاع يحفظ نسخة جديدة؛ لا يحذف النسخ السابقة. يعرض آخر 50 نسخة.</p></div><nav><a href="admin.php">لوحة التحكم</a></nav></header><section class="report-panel">
<?php if($error):?><p class="report-error" role="alert"><?=site_escape($error)?></p><?php endif;?>
<?php if(!site_store_enabled()):?><p>يظهر السجل بعد تفعيل تخزين الإعدادات الموقّعة.</p><?php elseif(!$rows):?><p>لا توجد نسخ متاحة.</p><?php else:?><div class="report-table-wrap"><table><thead><tr><th>النسخة</th><th>تاريخ الحفظ</th><th>اسم النشاط</th><th>المصدر</th><th>التحقق</th><th>الاسترجاع</th></tr></thead><tbody>
<?php foreach($rows as $row):?><tr><td><?=site_escape($row['revision'])?></td><td><?=site_escape($row['changed_at'])?></td><td><?=site_escape($row['valid']?($row['settings']['client_name']??''):'غير معتمدة')?></td><td><?=site_escape(['admin'=>'لوحة الإدارة','restore'=>'استرجاع','migration'=>'ترحيل'][$row['source']]??'غير معروف')?></td><td><?=$row['valid']?'سليمة':'توقيع غير صالح'?></td><td><?php if($row['valid']):?><form method="post"><input type="hidden" name="csrf" value="<?=site_escape($_SESSION['admin_csrf'])?>"><input type="hidden" name="revision" value="<?=site_escape($row['revision'])?>"><button type="submit">استرجاع هذه النسخة</button></form><?php endif;?></td></tr><?php endforeach;?></tbody></table></div><?php endif;?></section></main></body></html>
