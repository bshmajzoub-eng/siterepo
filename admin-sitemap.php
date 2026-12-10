<?php
require_once __DIR__.'/admin-auth.php';
$method=$_SERVER['REQUEST_METHOD']??'GET';
if($method==='POST')admin_require_login();
elseif(isset($_COOKIE[session_name()]))admin_auth_start();
$canManage=session_status()===PHP_SESSION_ACTIVE&&admin_auth_logged_in();
header('Cache-Control: no-store');
require_once __DIR__.'/site-sitemap.php';require_once __DIR__.'/report-nav.php';
header('X-Robots-Tag: noindex, nofollow');
$settings=site_load_settings();$error='';$success='';$base='';$urls=[];
try{$base=site_sitemap_base_url($_SERVER);$urls=site_sitemap_urls($settings,$base);}
catch(InvalidArgumentException $e){http_response_code(400);$error='تعذر تحديد رابط الموقع الحالي.';}
if($method==='POST'){
    if(!admin_auth_csrf_valid()){http_response_code(403);$error='انتهت صلاحية الطلب؛ أعد فتح الصفحة.';}
    elseif($base!=='')try{site_sitemap_save_robots($base,__DIR__);$success='تم تثبيت رابط الخريطة في robots.txt. الروابط داخل الخريطة تتحدث تلقائياً من إعدادات الموقع المحفوظة.';}
    catch(RuntimeException $e){http_response_code(422);$error=$e->getMessage();}
}elseif($method!=='GET'){http_response_code(405);header('Allow: GET, POST');exit;}
$sitemap=$base.'sitemap.php';$rootInstall=$base!==''&&parse_url($base,PHP_URL_PATH)==='/';
?><!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>خريطة الموقع</title><link rel="stylesheet" href="assets/analytics.css"><link rel="stylesheet" href="assets/report-nav.css"></head><body><?=report_topbar()?><main class="report-shell"><header class="report-heading has-report-actions"><?=report_identity('عرض الخريطة - Sitemap',$settings)?><?=report_navigation('sitemap-view')?></header>
<?php if($error):?><p class="report-error" role="alert"><?=site_escape($error)?></p><?php endif;?>
<?php if($success):?><p role="status"><?=site_escape($success)?></p><?php endif;?>
<?php if($base!==''):?><section class="report-panel"><h2>رابط الخريطة</h2><p><a href="<?=site_escape($sitemap)?>" dir="ltr" target="_blank" rel="noopener"><?=site_escape($sitemap)?></a></p><p>الخريطة بصيغة XML وتعمل باسم sitemap.php دون تعديل .htaccess. تتحدث عند حفظ النشاط أو الخدمات؛ لا تحتاج إعادة توليدها أو إعداد Cron.</p>
<h2>تعريف Google بالخريطة</h2><p>أضف سطر الخريطة إلى robots.txt، ثم افتح Google Search Console الخاص بدومين الموقع، وانتقل إلى «ملفات Sitemap» وأرسل الرابط أعلاه. هذه الصفحة لا ترسل طلباً إلى Google تلقائياً.</p><pre dir="ltr"><?=site_escape('Sitemap: '.$sitemap)?></pre>
<?php if($rootInstall):?><?php if($canManage):?><form method="post"><input type="hidden" name="csrf" value="<?=site_escape($_SESSION['admin_csrf'])?>"><button type="submit">إضافة / تحديث رابط الخريطة في robots.txt</button></form><?php else:?><p>عرض الخريطة متاح للجميع. لتعديل ملف robots.txt: <a href="admin-login.php?next=admin-sitemap.php">تسجيل دخول الإدارة</a>.</p><?php endif;?><p>يُحفظ سطر الخريطة في قسم خاص، وتبقى تعليمات robots.txt الأخرى كما هي. نفّذ هذه الخطوة على الدومين النهائي للموقع.</p>
<?php else:?><p>الموقع داخل مجلد فرعي. أضف السطر أعلاه إلى robots.txt الموجود في جذر الدومين، أو أرسل الخريطة مباشرة في Search Console. لا ينشئ النظام ملف robots داخل المجلد الفرعي.</p><?php endif;?>
</section><section class="report-panel"><h2>الصفحات الحالية (<?=count($urls)?>)</h2><ul><?php foreach($urls as $url):?><li><a href="<?=site_escape($url)?>" dir="ltr"><?=site_escape($url)?></a></li><?php endforeach;?></ul><p>تُستبعد الإدارة والتقارير والمعاينات والخدمات غير المفعلة. Sitemap تساعد على اكتشاف الصفحات؛ لا تضمن الفهرسة أو قبول الإعلانات.</p></section><?php endif;?></main></body></html>
