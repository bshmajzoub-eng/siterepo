<?php
require_once __DIR__ . '/admin-auth.php';
admin_require_login();
require_once __DIR__ . '/site-render.php';
if(!site_store_initialized()){header('Location: admin-setup.php',true,303);exit;}
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (empty($_SESSION['admin_csrf'])) $_SESSION['admin_csrf'] = bin2hex(random_bytes(24));
$settings = site_load_settings();
$errors = [];
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = $method === 'POST' ? ($_POST['action'] ?? 'save') : ($_GET['action'] ?? '');
if ($method === 'POST') {
    if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['admin_csrf'], $_POST['csrf'])) {
        http_response_code(403); $errors[] = 'انتهت صلاحية الصفحة، أعيدي تحميلها ثم حاولي مجدداً.';
    } else {
        [$settings,$errors] = site_validate_settings($_POST,$settings,$action === 'new_content');
        if (!$errors && in_array($action,['save','new_content'],true)) {
            $generated = site_base_content($settings);
            if ($settings['content_mode'] === 'generated') {
                $settings['about']=$generated['about']; $settings['address']=$generated['headline']; $settings['meta_name']=$generated['keywords'];
            }
            if (site_save_settings($settings)) { $_SESSION['admin_saved'] = 'تم حفظ الإعدادات. المحتوى الحالي: ' . $settings['content_variant'] . ' من 20.'; header('Location: admin.php'); exit; }
            $errors[] = 'تعذر حفظ الإعدادات. تحقق من اتصال قاعدة البيانات وصلاحية التخزين الخاص بالموقع.';
        }
    }
}
if ($action==='content_audit') {
    header('Content-Type: application/json; charset=UTF-8');
    if($method!=='POST'){http_response_code(405);echo json_encode(['error'=>'استخدم زر الفحص داخل لوحة الإدارة.'],JSON_UNESCAPED_UNICODE);exit;}
    if($errors){if(http_response_code()!==403)http_response_code(422);echo json_encode(['error'=>implode(' ',$errors)],JSON_UNESCAPED_UNICODE);exit;}
    require_once __DIR__.'/site-content-audit.php';
    echo json_encode(site_content_audit($settings),JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT);exit;
}
if (in_array($action,['preview','editor_defaults'],true)) {
    header('Content-Type: '.($action==='editor_defaults'?'application/json':'text/html').'; charset=UTF-8');
    $previewSlug = $method === 'POST' ? ($_POST['preview_group'] ?? 'index') : ($_GET['preview_group'] ?? 'index');
    if (!is_string($previewSlug) || (!in_array($previewSlug,['index','privacy'],true) && !isset(site_services($settings)[$previewSlug]))) $errors[] = 'اختر صفحة مفعلة للمعاينة.';
    if ($action==='editor_defaults') {
        if($errors){http_response_code(422);echo json_encode(['error'=>implode(' ',$errors)],JSON_UNESCAPED_UNICODE);exit;}
        if($previewSlug==='privacy')$base=['title'=>'سياسة الخصوصية | '.$settings['client_name'],'headline'=>'سياسة الخصوصية',
            'meta_description'=>'بيانات الزيارات والنقرات وطرق التواصل لدى '.$settings['client_name'],
            'about'=>'يستخدم الموقع جلسة ارتباط ويسجل عنوان الإنترنت ووقت الزيارة وأوقات النقر على أزرار الاتصال والواتساب لإعداد التقارير. قد تتضمن السجلات صفحة الخدمة ومكان الزر والتصميم المستخدم، دون نص رسالة الطلب. تُشارك بيانات طلبك عبر وسيلة التواصل التي تختارها للرد على استفسارك.'];
        else $base=site_base_content($settings,$previewSlug);
        $fields=array_intersect_key($base,array_flip(['title','headline','meta_description','keywords','lead','about','tasks','benefit','detail']));
        foreach(['features'=>'features_text','faq'=>'faq_text','steps'=>'steps_text'] as $key=>$field)if(isset($base[$key])) {
            $fields[$field]=implode("\n",array_map(static function($row){return is_array($row)?implode(' | ',$row):$row;},$base[$key]));
        }
        echo json_encode(['fields'=>$fields],JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT);exit;
    }
    if ($errors) { http_response_code(422); echo '<!doctype html><html lang="ar" dir="rtl"><meta charset="utf-8"><body><p>'.site_escape(implode(' ',$errors)).'</p></body></html>'; }
    else echo site_render($settings,$previewSlug,true);
    exit;
}
$success = $_SESSION['admin_saved'] ?? ''; unset($_SESSION['admin_saved']);
try { $content = site_content($settings); }
catch (InvalidArgumentException $exception) { $content = ['headline'=>'راجع اختيارات النشاط والمجموعات', 'about'=>'أكمل البيانات الصحيحة لعرض المحتوى.', 'title'=>'']; }
$contentBanks = [];
foreach (site_activity_catalogue() as $activityId => $definition) {
    $contentBanks[$activityId] = array_map(static function ($variant) { return $variant['name']; }, site_content_variants($activityId));
}
$designs = ['newdesign'=>['التصميم الأساسي','ألوان دافئة وبطاقات خدمات','warm'],'khadimat2'=>['خادمات 2','أخضر داكن وخلفية كريمية','forest'],'khadimat3'=>['خادمات 3','واجهة زرقاء وبطاقات ناعمة','blue'],'legacy.php'=>['التصميم الأصلي','الواجهة الأولى للموقع','classic']];
// A loan site keeps its cost data only with a loan design, so the form offers those (and their colors) for it alone.
$buttonColors = ['brown'=>'لون التصميم الافتراضي','purple'=>'بنفسجي','blue'=>'أزرق','green'=>'أخضر','red'=>'أحمر','pink'=>'وردي'];
if (site_finance_is_design($settings['selected_design'])) {
    foreach (site_finance_designs() as $value => $design) $designs[$value] = [$design['name'],'تصميم القروض والسلف','classic'];
    $buttonColors = array_map(static fn ($color) => $color['name'], site_finance_designs()[$settings['selected_design']]['colors']);
}
function admin_selected($value,$selected) { return (string)$value === (string)$selected ? ' selected' : ''; }
function admin_checked($value) { return $value ? ' checked' : ''; }
function admin_field($key,$label,$settings,$hint='',$required=false,$type='text') {
    echo '<label class="field"><span>'.site_escape($label).($required ? ' <em>*</em>' : '').'</span><input type="'.$type.'" name="'.$key.'" value="'.site_escape($settings[$key]).'"'.($required ? ' required' : '').($type==='tel' ? ' dir="ltr" inputmode="tel"' : '').'>';
    if($hint) echo '<small>'.site_escape($hint).'</small>';
    echo '</label>';
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>إدارة الموقع | <?= site_escape($settings['client_name']) ?></title><link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet"><link rel="stylesheet" href="assets/admin.css"><link rel="stylesheet" href="assets/responsive-fixes.css"><link rel="stylesheet" href="assets/page-editor.css"></head>
<body>
<aside class="sidebar"><a class="panel-brand" href="admin.php"><span class="brand-icon">⌂</span><span>إدارة الموقع<small>إعداداتك في مكان واحد</small></span></a><nav><a href="#activity">◎ نوع النشاط</a><a href="#groups">▤ المجموعات والخصائص</a><a href="#design">◈ التصميم</a><a href="#identity">◎ بيانات الإعلان</a><a href="#cities">⌖ المدن والتغطية</a><a href="#content">✎ المحتوى</a><a href="#details">⚙ تفاصيل إضافية</a><a href="#page-editor">✎ تحرير الصفحات</a></nav><div class="sidebar-bottom"><a href="admin-short-links.php">الروابط المختصرة ↗</a><a href="admin-sitemap.php">خريطة الموقع ↗</a><a href="combined_report.php">التقرير المجمع ↗</a><a href="view_clicks.php">تقارير النقرات ↗</a><a href="visits.php">تقارير الزيارات ↗</a><a href="traffic-monitor.php">مراقبة مصادر الزيارات ↗</a><a href="get_counter.php">عرض العداد ↗</a></div></aside>
<div class="panel-layout">
<form method="post" action="admin-logout.php" style="display:flex;justify-content:flex-end;margin-bottom:16px"><input type="hidden" name="csrf" value="<?= site_escape($_SESSION['admin_csrf']) ?>"><button type="submit" class="button button-light">تسجيل الخروج</button></form>
<header class="panel-header"><div><span class="eyebrow">لوحة التحكم</span><h1>موقعك، على طريقتك.</h1><p>ابدأ بالنشاط والمجموعات، ثم اختر التصميم وعدّل بيانات الإعلان وراجع المعاينة.</p></div><a class="button button-light" href="index.php" target="_blank" rel="noopener">فتح الموقع ↗</a></header>
<?php if($success): ?><div class="notice success" role="status"><?= site_escape($success) ?></div><?php endif; ?>
<?php if(site_store_enabled()): ?><div class="notice <?=($GLOBALS['site_settings_storage_status']??'')==='verified'?'success':'error'?>" role="status"><?php if(($GLOBALS['site_settings_storage_status']??'')==='verified'): ?>إعدادات قاعدة البيانات سليمة وموقّعة.<?php else: ?>تعذر اعتماد إعدادات قاعدة البيانات؛ يعرض الموقع آخر نسخة سليمة. راجع السجل ثم احفظ الإعدادات المعتمدة لإصلاح النسخة الحالية.<?php endif; ?> <a href="admin-settings-history.php">سجل الإعدادات والاسترجاع</a></div><?php endif; ?>
<?php if($errors): ?><div class="notice error" role="alert"><?php foreach($errors as $error): ?><p><?= site_escape($error) ?></p><?php endforeach; ?></div><?php endif; ?>
<div class="editor-layout">
<form id="settings-form" method="POST" action="admin.php">
<input type="hidden" name="csrf" value="<?= site_escape($_SESSION['admin_csrf']) ?>">
<?php require __DIR__ . '/admin-activity-fields.php'; ?>
<section class="panel-card" id="design"><div class="section-heading"><span class="section-number">03</span><div><h2>اختاري التصميم</h2><p>كل التصاميم تستخدم بياناتك وخدماتك نفسها.</p></div><span class="badge"><?= count($designs) ?> تصاميم</span></div><div class="design-grid">
<?php foreach($designs as $value=>[$name,$description,$theme]): ?><label class="design-option"><input type="radio" name="selected_design" value="<?= $value ?>"<?= admin_checked($settings['selected_design']===$value) ?>><div class="design-art <?= $theme ?>"><div class="mini-header"><i></i><b></b></div><div class="mini-body"><span></span><span></span><span></span></div><div class="mini-actions"><i></i><i></i></div></div><div class="design-caption"><strong><?= $name ?></strong><small><?= $description ?></small><span class="selection-mark">✓</span></div></label><?php endforeach; ?>
</div></section>
<section class="panel-card" id="identity"><div class="section-heading"><span class="section-number">04</span><div><h2>بيانات الإعلان والتواصل</h2><p>الأرقام الإضافية تظهر فقط عند إدخالها.</p></div></div><div class="form-grid">
<?php admin_field('client_name','الاسم الإعلاني',$settings,'الاسم الذي يظهر في العنوان والتذييل.',true); admin_field('phone_number','الرقم الإعلاني الأساسي',$settings,'05xxxxxxxx أو +9665xxxxxxxx',true,'tel'); admin_field('phone_number2','رقم واتساب الأساسي',$settings,'عند تركه فارغاً يُستخدم رقم الاتصال الأساسي.',false,'tel'); admin_field('additional_phone_number','رقم إعلاني ثانٍ — اختياري',$settings,'رقم اتصال مستقل يظهر بجوار الرقم الأساسي.',false,'tel'); admin_field('additional_whatsapp_number','رقم واتساب ثانٍ — اختياري',$settings,'يمكن أن يختلف عن رقم الاتصال الثاني.',false,'tel'); ?>
</div></section>
<section class="panel-card" id="cities"><div class="section-heading"><span class="section-number">05</span><div><h2>المدن المطلوبة</h2><p>ابحثي حسب المدينة أو المنطقة، واختاري أكثر من مدينة.</p></div></div><label class="toggle-row"><input type="checkbox" name="all_cities" value="1"<?= admin_checked($settings['all_cities']) ?>><span><strong>كل المدن السعودية</strong><small>يعرض الموقع «جميع مدن السعودية».</small></span></label><div class="city-picker" id="city-picker"><div class="city-filters"><input id="city-search" type="search" placeholder="ابحثي عن مدينة…" aria-label="البحث عن مدينة"><select id="region-filter" aria-label="المنطقة"><option value="">كل المناطق</option></select></div><div class="city-results" id="city-results" role="group" aria-label="نتائج المدن"><p>جاري تحميل قائمة المدن…</p></div><p class="field-hint" id="city-count"></p><div class="city-chips" id="city-chips"><?php foreach($settings['cities'] as $city): ?><input type="hidden" name="cities[]" value="<?= site_escape($city) ?>"><?php endforeach; ?></div></div><label class="field"><span>إضافة مدن أخرى — اختياري</span><input name="custom_cities" placeholder="أسماء المدن مفصولة بفاصلة"><small>يمكنك إضافة أي مدينة غير ظاهرة بالقائمة.</small></label></section>
<section class="panel-card" id="content" data-domestic-content><div class="section-heading"><span class="section-number">06</span><div><h2>محتوى مختلف لكل موقع</h2><p>20 صيغة قابلة للاختيار، مرتبطة ببيانات إعلانك.</p></div><span class="badge">20 صيغة</span></div><div class="form-grid">
<label class="field"><span>طريقة تحرير المحتوى</span><select name="content_mode"><option value="generated"<?= admin_selected('generated',$settings['content_mode']) ?>>محتوى جاهز من الصيغ العشرين</option><option value="manual"<?= admin_selected('manual',$settings['content_mode']) ?>>تحرير يدوي للعنوان والمحتوى والكلمات</option></select></label>
<label class="field"><span>الصيغة المختارة</span><select name="content_selection"><option value="auto"<?= admin_selected('auto',$settings['content_selection']) ?>>تلقائي — الصيغة الحالية <?= (int)$settings['content_variant'] ?></option><?php foreach(site_content_variants($settings['activity_type']) as $id=>$variant): ?><option value="<?= $id ?>"<?= admin_selected($id,$settings['content_selection']) ?>><?= $id ?> — <?= site_escape($variant['name']) ?></option><?php endforeach; ?></select></label>
</div><div class="content-note"><span>✦</span><p>اختيار الصيغة ثابت ولا يتغير عند تحديث الصفحة. لكل نشاط سجل استعمال مستقل. راجع الرئيسية وصفحات المجموعات في المعاينة قبل الحفظ؛ زر «محتوى مختلف» يختار صيغة أخرى ويحفظ الإعدادات.</p></div><div class="content-preview" id="domestic-content-example"><span class="eyebrow">مثال المحتوى الحالي · <?= (int)$settings['content_variant'] ?>/20</span><h3><?= site_escape($content['headline']) ?></h3><p><?= site_escape($content['about']) ?></p></div>
<div id="manual-content"><p id="manual-scope-note" class="field-hint" hidden>في الأنشطة الجديدة، هذه الحقول تخص الرئيسية؛ تحتفظ مجموعات الخدمات بنصوصها المستقلة.</p><?php admin_field('address','عنوان المحتوى',$settings); ?><label class="field"><span>المحتوى التعريفي</span><textarea name="about" rows="5"><?= site_escape($settings['about']) ?></textarea></label><label class="field"><span>الكلمات المفتاحية — meta</span><textarea name="meta_name" rows="3"><?= site_escape($settings['meta_name']) ?></textarea></label></div>
<button class="button button-light" type="submit" name="action" value="new_content" id="new-content-button">✦ محتوى مختلف وحفظ الإعدادات</button></section>
<section class="panel-card" id="details"><div class="section-heading"><span class="section-number">07</span><div><h2>تفاصيل إضافية</h2><p>أضيفي البيانات التي تريدين إظهارها في الموقع.</p></div></div><div class="form-grid"><?php admin_field('business_address','العنوان الفعلي — اختياري',$settings); admin_field('working_hours','ساعات العمل — اختياري',$settings); admin_field('license_number','رقم الترخيص — اختياري',$settings); admin_field('verification','رمز التحقق من Google — اختياري',$settings); ?><label class="field"><span>لون الأزرار</span><select name="colorpage"><?php foreach($buttonColors as $value=>$label): ?><option value="<?= $value ?>"<?= admin_selected($value,$settings['colorpage']) ?>><?= $label ?></option><?php endforeach; ?></select></label></div></section>
<?php require __DIR__.'/admin-page-editor.php'; ?>
<div class="save-bar"><div><strong>جاهزة لتحديث الموقع؟</strong><small>ستُطبق الإعدادات على جميع الصفحات.</small></div><button type="submit" name="action" value="save" id="save-settings-button" class="button button-primary">حفظ التغييرات ✓</button></div>
</form>
<aside class="preview-pane"><div class="preview-toolbar"><div><span class="status-dot"></span><strong>معاينة الموقع</strong><small id="preview-status" role="status">الإعدادات المحفوظة</small></div><div class="device-switch"><button type="button" data-device="desktop" aria-pressed="true">واسع</button><button type="button" data-device="mobile" aria-pressed="false">جوال</button></div></div><label class="field preview-page-field"><span>صفحة المعاينة</span><select id="preview-group" aria-label="صفحة المعاينة"><option value="index">الرئيسية</option></select></label><div class="preview-frame-wrap"><iframe id="site-preview" title="معاينة الموقع" src="admin.php?action=preview"></iframe></div><p class="preview-footnote">المعاينة لا تحفظ الإعدادات ولا تسجل زيارات أو نقرات.</p></aside>
</div><footer class="panel-footer">إعدادات الإعلان · التصاميم · تقارير الموقع</footer></div>
<script type="application/json" id="page-editor-data"><?= json_encode((object)($settings['page_edits']??[]),JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?></script>

<script src="assets/page-editor.js" defer></script>
<script src="assets/admin.js" defer></script>
<script type="application/json" id="activity-content-banks"><?= json_encode(['banks'=>$contentBanks, 'states'=>site_content_states($settings)], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
</body></html>
