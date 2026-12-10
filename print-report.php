<?php
ob_start();
require_once __DIR__.'/report-access.php';reports_require_access();
require_once __DIR__.'/site-settings.php';require_once __DIR__.'/analytics-export.php';require_once __DIR__.'/report-nav.php';
if(($_SERVER['REQUEST_METHOD']??'GET')!=='GET'){http_response_code(405);header('Allow: GET');exit;}
$type=$_GET['report']??'combined';[$filters,$errors]=analytics_filters($_GET);
if(!is_string($type)||!in_array($type,['visits','clicks','combined'],true)){$errors[]='نوع التقرير غير صالح.';$type='combined';}
$settings=site_load_settings();$visits=[];$clicks=[];$db=null;
if($errors)http_response_code(422);
else try{
    require __DIR__.'/admin_user_pass.php';$db=new mysqli($servername,$username,$password,$dbname);$db->set_charset('utf8mb4');
    if($type!=='clicks')$visits=analytics_export_rows($db,'visits',$filters);
    if($type!=='visits')$clicks=analytics_export_rows($db,'clicks',$filters);
}catch(LengthException $e){http_response_code(413);$errors[]='التقرير كبير للطباعة؛ اختر فترة أقصر. لم يُطبع تقرير جزئي.';$visits=[];$clicks=[];}
catch(Throwable $e){http_response_code(503);$errors[]='تعذر إعداد التقرير. تحقق من قاعدة البيانات.';$visits=[];$clicks=[];}
finally{if($db)$db->close();}
ob_end_clean();
$titles=['visits'=>'تقرير الزيارات','clicks'=>'تقرير النقرات','combined'=>'تقرير الزيارات والنقرات'];$types=analytics_types();
?><!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=site_escape($titles[$type])?></title><link rel="stylesheet" href="assets/report-print.css"><link rel="stylesheet" href="assets/report-nav.css"></head><body class="report-print-page"><?=report_topbar()?><div class="print-toolbar"><header class="report-heading has-report-actions"><?=report_identity($titles[$type],$settings)?><?=report_navigation('print')?></header><button type="button" onclick="window.print()"<?=$errors?' disabled':''?>>طباعة / حفظ PDF</button><a href="combined_report.php">العودة للتقارير</a><p>اختر «حفظ بتنسيق PDF» من نافذة الطباعة. يمكنك إلغاء ترويسات المتصفح وتذييلاته.</p></div><main class="print-sheet"><header><p class="print-brand"><?=site_escape($settings['client_name'])?></p><h1><?=site_escape($titles[$type])?></h1><p>الفترة: <?=site_escape($filters['start_date']?:'بداية السجل')?> — <?=site_escape($filters['end_date']?:'نهاية السجل')?></p><p>إصدار التقرير: <?=gmdate('Y-m-d H:i')?> UTC</p></header>
<?php foreach($errors as $error):?><p role="alert"><?=site_escape($error)?></p><?php endforeach;?>
<?php if(!$errors):?><?php if($type!=='clicks'):?><section><h2>الزيارات المسجلة</h2><p class="print-total">الإجمالي: <?=number_format(array_sum(array_column($visits,'total')))?></p><table><thead><tr><th>التاريخ</th><th>العدد</th></tr></thead><tbody><?php foreach($visits as $row):?><tr><td><?=site_escape($row['day'])?></td><td><?=number_format($row['total'])?></td></tr><?php endforeach;?><?php if(!$visits):?><tr><td colspan="2">لا توجد زيارات ضمن الفترة.</td></tr><?php endif;?></tbody></table></section><?php endif;?>
<?php if($type!=='visits'):?><section><h2>النقرات — <?=['counted'=>'المحتسبة','excluded'=>'المستبعدة','all'=>'جميع السجلات'][$filters['status']]?></h2><p>الفئة: <?=site_escape($types[$filters['type']]??'كل الفئات')?></p><p class="print-total">الإجمالي: <?=number_format(array_sum(array_column($clicks,'total')))?></p><table><thead><tr><th>التاريخ</th><th>نوع الزر</th><th>العدد</th></tr></thead><tbody><?php foreach($clicks as $row):?><tr><td><?=site_escape($row['day'])?></td><td><?=site_escape($types[$row['category']])?></td><td><?=number_format($row['total'])?></td></tr><?php endforeach;?><?php if(!$clicks):?><tr><td colspan="3">لا توجد نقرات ضمن المرشحات.</td></tr><?php endif;?></tbody></table></section><?php endif;?><?php endif;?>
<footer>المصدر: عدّادات الموقع، وليست مشاهدات شاشة المراقبة. الأيام والأوقات في السجلات الأصلية كما حُفظت؛ وقت إصدار التقرير UTC. النقرات لا تثبت إتمام اتصال أو رسالة، والمستبعدات مؤشر تكرار محلي فقط.</footer></main></body></html>
