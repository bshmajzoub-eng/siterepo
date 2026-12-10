<?php
require_once __DIR__ . '/site-activities.php';

/** Translate legacy controls without writing the configuration file. */
function site_legacy_groups($settings) {
    $kind = $settings['service_kind'] ?? 'domestic';
    $worker = $settings['worker_label'] ?? 'all';
    $groups = $kind === 'cooking' ? [] : ($worker === 'all' ? ['khadimat', 'shghalat', 'amilat'] : [$worker]);
    if ($kind !== 'domestic') $groups[] = 'tabakhat';
    return $groups;
}

function site_migrate_activity_settings($settings) {
    if (!array_key_exists('activity_type', $settings)) {
        $settings['activity_type'] = 'domestic_services';
        $settings['selected_groups'] = site_legacy_groups($settings);
        $settings['primary_group'] = $settings['selected_groups'][0];
        $settings['activity_options'] = [];
    }
    return $settings;
}

/** Strict boundary for new activity data. Never infer groups from another activity. */
function site_validate_activity_settings($input) {
    $errors = [];
    $id = $input['activity_type'] ?? null;
    $activity = site_activity_definition($id);
    if ($activity === null) return [[], ['اختر نشاطاً صحيحاً.']];
    $groups = $input['selected_groups'] ?? null;
    if (!is_array($groups) || !$groups || array_values($groups) !== $groups) {
        $errors[] = 'اختر مجموعة إعلانية واحدة على الأقل بقائمة صحيحة.';
        $groups = [];
    }
    $validGroups = [];
    foreach ($groups as $group) {
        if (!is_string($group) || !isset($activity['groups'][$group])) {
            $errors[] = 'المجموعة الإعلانية لا تتبع النشاط المختار.';
        } elseif (!in_array($group, $validGroups, true)) $validGroups[] = $group;
    }
    $primary = count($validGroups) === 1 ? $validGroups[0] : ($input['primary_group'] ?? null);
    if (!is_string($primary) || !in_array($primary, $validGroups, true)) {
        $errors[] = 'اختر المجموعة الأساسية من المجموعات المفعلة.';
        $primary = '';
    }
    $options = $input['activity_options'] ?? [];
    if (!is_array($options)) { $errors[] = 'خصائص النشاط غير صحيحة.'; $options = []; }
    $normalized = site_activity_option_defaults($id);
    foreach ($options as $key => $value) {
        if (!isset($activity['options'][$key])) { $errors[] = 'الخاصية لا تتبع النشاط المختار.'; continue; }
        $definition = $activity['options'][$key];
        if (!is_string($value)) { $errors[] = 'أدخل قيمة صحيحة لخصائص النشاط.'; continue; }
        if ($definition['type'] === 'choice' && !array_key_exists($value, $definition['choices'])) {
            $errors[] = 'اختر قيمة صحيحة لخصائص النشاط.';
        } elseif ($definition['type'] === 'text' && mb_strlen($value) > 1000) {
            $errors[] = 'تفاصيل النشاط طويلة جداً.';
        } else $normalized[$key] = trim($value);
    }
    // Domestic options retain their existing top-level fields as the sole source.
    if ($id === 'domestic_services') {
        if ($options !== []) $errors[] = 'خصائص الخدمات المنزلية تُرسل في حقولها الأصلية فقط.';
        foreach ($activity['options'] as $key => $definition) {
            if (!is_string($input[$key] ?? null) || !array_key_exists($input[$key], $definition['choices'])) {
                $errors[] = 'اختر قيمة صحيحة لإعدادات الخدمات المنزلية.';
            }
        }
        $normalized = [];
    }
    return [[
        'activity_type' => $id, 'selected_groups' => $validGroups,
        'primary_group' => $primary, 'activity_options' => $normalized,
    ], array_values(array_unique($errors))];
}
