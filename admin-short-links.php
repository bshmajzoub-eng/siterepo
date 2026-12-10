<?php
require_once __DIR__.'/admin-auth.php';admin_require_login();
require_once __DIR__.'/site-settings.php';
$settings=site_load_settings();$error='';$success='';
header('X-Robots-Tag: noindex, nofollow');
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
 if(!admin_auth_csrf_valid()){http_response_code(403);$error='انتهت صلاحية الطلب؛ أعد تحميل الصفحة.';}
 else try{site_short_install();$success='تم تفعيل الروابط المختصرة. اختبر الروابط أدناه بعد التفعيل.';}catch(RuntimeException $e){http_response_code(422);$error=$e->getMessage();}
}elseif(($_SERVER['REQUEST_METHOD']??'GET')!=='GET'){http_response_code(405);header('Allow: GET, POST');exit;}
?><!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>الروابط المختصرة</title><link rel="stylesheet" href="assets/analytics.css"></head><body><main class="report-shell"><header class="report-heading"><div><h1>الروابط المختصرة</h1><p>تفعيل مرة واحدة لكل موقع على Apache أو LiteSpeed مع دعم mod_rewrite.</p></div><a href="admin.php">لوحة الإدارة</a></header><section class="report-panel">
<?php if($error):?><p class="report-error"><?=site_escape($error)?></p><?php endif;?><?php if($success):?><p role="status"><?=site_escape($success)?></p><?php endif;?>
<p>الحالة: <?=site_short_links_enabled()?'مفعّلة':'لم تُفعّل بعد؛ الروابط السابقة ما زالت مستخدمة'?>.</p><p>التفعيل يضيف قواعد محددة إلى .htaccess ويحفظ نسخة احتياطية خارج المجلد العام، مع الحفاظ على قواعد الاستضافة الحالية وإعدادات العميل ومفاتيحه. بعد التفعيل تستخدم الأزرار والروابط الأساسية وSitemap المسارات المختصرة، وتتحول روابط الخدمات القديمة 301 قبل احتساب الزيارة.</p>
<form method="post"><input type="hidden" name="csrf" value="<?=site_escape($_SESSION['admin_csrf'])?>"><button type="submit">تفعيل / تحديث الروابط المختصرة</button></form>
<ul><?php foreach(site_services($settings) as $slug=>$label):$name=site_short_name($settings['activity_type'],$slug);?><li><?=site_escape($label)?> — <a href="<?=site_escape($name)?>" dir="ltr"><?=site_escape($name)?></a></li><?php endforeach;?></ul><p>إذا كانت الاستضافة Nginx، يلزم إعداد التوجيه من الخادم قبل تفعيل حالة الروابط. راجع دليل التحديث المرفق.</p></section></main></body></html>
