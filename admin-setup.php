<?php
require_once __DIR__.'/admin-auth.php';admin_require_login();
require_once __DIR__.'/site-settings-setup.php';
header('X-Robots-Tag: noindex, nofollow');$error='';$ready=false;
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
    if(!admin_auth_csrf_valid()){http_response_code(403);$error='تعذر التحقق من الطلب. أعد فتح الصفحة.';}
    elseif(is_string($_POST['panel_token']??null)){
        require_once __DIR__.'/site-panel-auth.php';
        [$link,$linkError]=panel_parse_link_token($_POST['panel_token']);
        if($link===null){http_response_code(422);$error=$linkError;}
        else try{panel_link_save($link);$_SESSION['admin_saved']='تم ربط الموقع بمنتشر.';header('Location: admin-setup.php',true,303);exit;}
        catch(Throwable $e){http_response_code(503);$error='تعذر حفظ مفتاح الربط. تحقق من صلاحية الكتابة في مجلد المفاتيح الخاص.';}
    }
    else try{site_store_initialize();$_SESSION['admin_saved']='تمت تهيئة التخزين الموقّع. الحفظ الآن في قاعدة البيانات فقط.';header('Location: admin.php',true,303);exit;}
    catch(Throwable $e){http_response_code(503);$error=site_setup_error_message($e);}
}elseif(($_SERVER['REQUEST_METHOD']??'GET')!=='GET'){http_response_code(405);header('Allow: GET, POST');exit;}
if(site_store_initialized())try{site_store_load();$ready=($GLOBALS['site_settings_storage_status']??'')==='verified';}catch(Throwable $e){}
try{$privatePath=site_store_directory();}catch(Throwable $e){$identity=str_replace('\\','/',realpath(__DIR__));if(PHP_OS_FAMILY==='Windows')$identity=strtolower($identity);$privatePath=getenv('KHA_SETTINGS_PRIVATE_DIR')?:dirname(__DIR__).'/.private/site-settings-'.substr(hash('sha256',$identity),0,20);}
?><!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>تهيئة تخزين الموقع</title><link rel="stylesheet" href="assets/analytics.css"></head><body><main class="report-shell"><header class="report-heading"><h1>تهيئة تخزين الموقع</h1></header><section class="report-panel"><p>كل موقع يستخدم قاعدة مستقلة ومفتاح حماية مستقلاً. التهيئة تنشئ الجداول الناقصة وتنقل إعدادات الموقع الحالية مرة واحدة إلى قاعدة البيانات، دون حذف سجلات النقرات والزيارات أو تعديل config.php.</p><p>بعد التهيئة لا يرجع الموقع تلقائياً للحفظ بالملف. إذا تعذرت القاعدة، يستمر العرض من آخر نسخة موقّعة سليمة، والحفظ يتطلب اتصالاً سليماً.</p><p>مجلد مفاتيح هذا الموقع، خارج المجلد العام:</p><p style="overflow-wrap:anywhere"><bdi dir="ltr"><?=site_escape($privatePath)?></bdi></p><p>يجب أن يكون المجلد الخاص قابلاً للكتابة بواسطة حساب PHP. احتفظ بنسخة آمنة منه مع نسخة قاعدة البيانات، ولا تنقل مفاتيح موقع آخر.</p><?php if($error):?><p class="report-error" role="alert"><?=site_escape($error)?></p><?php endif;?><?php if($ready):?><p>التخزين جاهز وإعدادات القاعدة سليمة وموقّعة.</p><a href="admin.php">فتح لوحة الإدارة</a><?php require_once __DIR__.'/site-panel-auth.php';$linked=panel_link();?><h2>الربط بمنتشر</h2><p><?=$linked===null?'الموقع غير مربوط. الصق رمز الربط المنسوخ من لوحة منتشر (الأسطول).':'الموقع مربوط بـ '.site_escape($linked['url']).'. لصق رمز جديد يستبدل المفتاح الحالي.'?></p><form method="post"><input type="hidden" name="csrf" value="<?=site_escape($_SESSION['admin_csrf'])?>"><label>رمز الربط<br><textarea name="panel_token" rows="3" dir="ltr" style="width:100%" required></textarea></label><button type="submit">حفظ الربط</button></form><?php else:?><form method="post"><input type="hidden" name="csrf" value="<?=site_escape($_SESSION['admin_csrf'])?>"><button type="submit">تهيئة الموقع ونقل الإعدادات الحالية</button></form><?php endif;?></section></main></body></html>
