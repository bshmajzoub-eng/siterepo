<?php
// Included from the authenticated panel; never expose it as a standalone editor.
require_once __DIR__ . '/admin-auth.php';
admin_require_login();
if (!isset($settings)) { header('Location: admin.php', true, 303); exit; }
$activities = site_activity_catalogue();
$activeId = $settings['activity_type'];
?>
<input type="hidden" name="group_selection_explicit" value="1">
<section class="panel-card" id="activity"><div class="section-heading"><span class="section-number">01</span><div><h2>نوع النشاط</h2><p>ابدأ باختيار النشاط، ثم حدّد المجموعات التي تقدمها فعلياً.</p></div></div>
<label class="field"><span>النشاط الرئيسي</span><select name="activity_type" id="activity-type"><?php foreach ($activities as $id => $activity): ?><option value="<?= $id ?>"<?= admin_selected($id, $activeId) ?>><?= site_escape($activity['label']) ?></option><?php endforeach; ?></select></label>
<p class="field-hint">تبديل النشاط يعيد اختيار المجموعات والخصائص، ولا ينقل نصوص نشاط إلى آخر. إعدادات الموقع المحفوظة لا تتغير تلقائياً.</p>
<p class="field-hint" id="activity-stage-note" role="status"<?= $activeId === 'domestic_services' ? ' hidden' : '' ?>>راجع الرئيسية وصفحات المجموعات في التصميم المختار قبل الحفظ. إلغاء مجموعة يزيل رابطها ويوقف فتح صفحتها مباشرة بعد حفظ التغيير.</p>
</section>
<section class="panel-card" id="groups"><div class="section-heading"><span class="section-number">02</span><div><h2>المجموعات الإعلانية وخصائص النشاط</h2><p>اختر مجموعة أو عدة مجموعات، ثم المجموعة الأساسية التي تريد إبرازها.</p></div></div>
<?php foreach ($activities as $id => $activity): $active = $activeId === $id; ?>
<fieldset class="activity-fields" data-activity="<?= $id ?>"<?= $active ? '' : ' hidden disabled' ?>><legend><?= site_escape($activity['label']) ?></legend>
<div class="activity-group-grid"><?php foreach ($activity['groups'] as $groupId => $group):
$groupLabel=$active && $id==='used_furniture' ? site_activity_service_label(array_replace($settings,['selected_groups'=>array_keys($activity['groups'])]),$groupId) : $group['label']; ?>
<label class="activity-group"><input type="checkbox" name="selected_groups[]" value="<?= $groupId ?>"<?= admin_checked($active && in_array($groupId, $settings['selected_groups'], true)) ?>><span><?= site_escape($groupLabel) ?></span></label>
<?php endforeach; ?></div>
<label class="field"><span>المجموعة الأساسية</span><select name="primary_group" class="primary-group"><option value="">اختر المجموعة الأساسية</option><?php foreach ($activity['groups'] as $groupId => $group): if (!$active || !in_array($groupId, $settings['selected_groups'], true)) continue; ?><option value="<?= $groupId ?>"<?= admin_selected($groupId, $settings['primary_group']) ?>><?= site_escape(site_activity_service_label($settings,$groupId)) ?></option><?php endforeach; ?></select></label>
<div class="form-grid">
<?php foreach ($activity['options'] as $key => $option): if ($key === 'service_kind') continue;
$name = $id === 'domestic_services' ? $key : 'activity_options[' . $key . ']';
$value = $id === 'domestic_services' ? $settings[$key] : ($active ? ($settings['activity_options'][$key] ?? $option['default']) : $option['default']); ?>
<label class="field"><span><?= site_escape($option['label']) ?></span>
<?php if ($option['type'] === 'choice'): ?><select name="<?= site_escape($name) ?>" data-default="<?= site_escape($option['default']) ?>"><?php foreach ($option['choices'] as $choiceId => $label): ?><option value="<?= $choiceId ?>"<?= admin_selected($choiceId, $value) ?>><?= site_escape($label) ?></option><?php endforeach; ?></select>
<?php else: ?><input name="<?= site_escape($name) ?>" value="<?= site_escape($value) ?>" maxlength="1000"><small>اختياري؛ أدخل التفاصيل المتاحة فعلياً.</small><?php endif; ?></label>
<?php endforeach; ?></div></fieldset>
<?php endforeach; ?>
<div class="service-summary" id="service-summary" role="status"></div>
</section>
