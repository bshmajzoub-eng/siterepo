<?php
require_once __DIR__ . '/admin-auth.php';
admin_require_login();
if (!isset($settings)) { header('Location: admin.php', true, 303); exit; }
$activity = site_activity_definition($settings['activity_type']);
$homeContent = site_content($settings);
function admin_preview_content($content) {
    echo '<dl><dt>عنوان الصفحة</dt><dd>'.site_escape($content['title']).'</dd><dt>الوصف التعريفي</dt><dd>'.site_escape($content['meta_description']).'</dd></dl>';
    echo '<h2>'.site_escape($content['headline']).'</h2><p>'.site_escape($content['lead']).'</p><p>'.site_escape($content['about']).'</p>';
    echo '<h3>تفاصيل الخدمة</h3><ul>';
    foreach ($content['features'] as [$title,$description]) echo '<li><strong>'.site_escape($title).'</strong>: '.site_escape($description).'</li>';
    echo '</ul><h3>خطوات الطلب</h3><ol>';
    foreach ($content['steps'] as $step) echo '<li>'.site_escape($step).'</li>';
    echo '</ol><h3>أسئلة شائعة</h3>';
    foreach ($content['faq'] as [$question,$answer]) echo '<h4>'.site_escape($question).'</h4><p>'.site_escape($answer).'</p>';
    echo '<p class="keywords">الكلمات: '.site_escape($content['keywords']).'</p>';
}
?>
<!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>معاينة نصوص النشاط</title><link rel="stylesheet" href="assets/admin-login.css"><link rel="stylesheet" href="assets/admin-content-preview.css"></head>
<body><main class="content-review" data-activity-summary="<?= site_escape($activity['id']) ?>" data-content-variant="<?= (int)$settings['content_variant'] ?>">
<header><h1><?= site_escape($homeContent['service']) ?></h1><p>معاينة نصية للصيغة <?= (int)$settings['content_variant'] ?> من 20 — لم تُحفظ التغييرات. تطبيق النصوص على التصميم المختار يأتي في الخطوة التالية.</p></header>
<section><h2>اختيارات النشاط</h2><ul><?php foreach ($settings['selected_groups'] as $group): ?><li><?= site_escape(site_activity_service_label($settings,$group)) ?><?= $settings['primary_group'] === $group ? ' — الأساسية' : '' ?></li><?php endforeach; ?></ul>
<dl><?php foreach ($settings['activity_options'] as $key => $value): if ($value === '') continue; $option = $activity['options'][$key]; ?><dt><?= site_escape($option['label']) ?></dt><dd><?= site_escape($option['choices'][$value] ?? $value) ?></dd><?php endforeach; ?></dl></section>
<section data-home-content><h2>محتوى الرئيسية</h2><?php admin_preview_content($homeContent); ?></section>
<?php foreach ($settings['selected_groups'] as $groupId): $groupContent = site_content($settings,$groupId); ?>
<details data-content-group="<?= site_escape($groupId) ?>"><summary><?= site_escape($groupContent['service']) ?> — محتوى المجموعة</summary><?php admin_preview_content($groupContent); ?></details>
<?php endforeach; ?>
</main></body></html>
