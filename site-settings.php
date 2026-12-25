<?php
require_once __DIR__ . '/site-activities.php';
require_once __DIR__ . '/site-short-links.php';
require_once __DIR__ . '/site-activity-settings.php';
require_once __DIR__ . '/site-page-edits.php';
require_once __DIR__ . '/site-settings-store.php';
require_once __DIR__ . '/site-finance.php';

function site_escape($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function site_defaults() {
    return [
        'activity_type' => 'domestic_services', 'selected_groups' => [],
        'primary_group' => '', 'activity_options' => [],
        'group_selection_explicit' => false,
        'client_name' => '', 'phone_number' => '', 'phone_number2' => '',
        'additional_phone_number' => '', 'additional_whatsapp_number' => '',
        'target_cities' => 'الرياض', 'cities' => ['الرياض'], 'all_cities' => false,
        'service_period' => 'both', 'nationality' => 'general',
        'worker_label' => 'all', 'service_kind' => 'domestic',
        'selected_design' => 'newdesign', 'colorpage' => 'brown',
        'content_selection' => 'auto', 'content_variant' => 1, 'content_history' => [1],
        'content_states' => [],
        'page_edits' => [],
        'custom_groups' => [],
        'central_google' => [],
        'finance' => [],
        'content_mode' => 'generated', 'about' => '', 'address' => '', 'meta_name' => '',
        'verification' => '', 'business_address' => '', 'working_hours' => '', 'license_number' => ''
    ];
}
function site_load_settings() {
    try { $loaded = site_store_enabled() ? site_store_load() : site_load_legacy_settings(); }
    catch (Throwable $error) {
        if (PHP_SAPI==='cli') throw $error;
        http_response_code(503);header('Content-Type: text/html; charset=utf-8');header('Cache-Control: no-store');header('X-Robots-Tag: noindex, nofollow');
        exit('<!doctype html><html lang="ar" dir="rtl"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>تهيئة الموقع</title><h1>يحتاج الموقع إلى تهيئة التخزين أو مراجعة مفاتيحه</h1><p>لم تُعتمد بيانات config.php بديلاً عن قاعدة البيانات. الدخول للتهيئة متاح لمسؤول الموقع فقط.</p><a href="admin-setup.php">تهيئة الموقع أو مراجعة الإعداد</a></html>');
    }
    return site_normalize_loaded_settings($loaded);
}
function site_load_legacy_settings() {
    return (static function () {
        require __DIR__ . '/admin/config.php';
        return get_defined_vars();
    })();
}
function site_normalize_loaded_settings($loaded) {
    $loaded = site_migrate_activity_settings($loaded);
    $settings = array_replace(site_defaults(), array_intersect_key($loaded, site_defaults()));
    if (!isset($loaded['cities'])) {
        $settings['cities'] = array_values(array_filter(array_map('trim', preg_split('/[،,]|\s+و(?=جدة|الدمام|الرياض)/u', $settings['target_cities']))));
    }
    if (!in_array($settings['selected_design'], ['newdesign','khadimat2','khadimat3','legacy.php'], true) && !site_finance_is_design($settings['selected_design'])) $settings['selected_design'] = 'legacy.php';
    if (!$settings['phone_number2']) $settings['phone_number2'] = $settings['phone_number'];
    return $settings;
}
function site_phone($value, $international = false) {
    $number = preg_replace('/\D/', '', (string) $value);
    if (substr($number, 0, 2) === '00') $number = substr($number, 2);
    if ($international && strlen($number) === 10 && $number[0] === '0') $number = '966' . substr($number, 1);
    if ($international && strlen($number) === 9 && $number[0] === '5') $number = '966' . $number;
    return $number;
}
function site_periods($settings) {
    return $settings['service_period'] === 'both' ? ['month','hour'] : [$settings['service_period'] === 'monthly' ? 'month' : 'hour'];
}
function site_services($settings) {
    // The loan designs are one-page sites: every ad opens the home page.
    if (site_finance_is_design($settings['selected_design'] ?? null)) return [];
    if (($settings['activity_type'] ?? 'domestic_services') !== 'domestic_services') {
        $services = [];
        foreach ((array)$settings['selected_groups'] as $groupId) {
            if (site_activity_group($settings['activity_type'],$groupId)!==null) $services[$groupId] = site_activity_service_label($settings,$groupId);
        }
        return $services;
    }
    $labels = ['khadimat'=>'خادمات','shghalat'=>'شغالات','amilat'=>'عاملات'];
    $roles = $settings['service_kind'] === 'cooking' ? [] : ($settings['worker_label'] === 'all' ? $labels : array_intersect_key($labels, [$settings['worker_label'] => true]));
    if ($settings['service_kind'] !== 'domestic') $roles['tabakhat'] = 'طباخات';
    if (!empty($settings['group_selection_explicit'])) {
        $roles = [];
        foreach ((array) $settings['selected_groups'] as $group) {
            $definition = site_activity_group('domestic_services', $group);
            if ($definition !== null) $roles[$group] = $definition['label'];
        }
    }
    $services = [];
    foreach ($roles as $role => $label) foreach (site_periods($settings) as $period) {
        $services[$role . '-' . $period] = $label . ($settings['nationality'] === 'african' ? ' أفريقيات' : '') . ($period === 'month' ? ' بالشهر' : ' بالساعة');
    }
    return $services;
}
function site_page_href($settings,$slug) {
    if(!in_array($slug,['index','privacy'],true)&&isset(site_services($settings)[$slug])&&site_short_links_enabled()&&($settings['activity_type']??'')!=='custom_service')return site_short_name($settings['activity_type'],$slug);
    if (in_array($slug,['index','privacy'],true) || ($settings['activity_type'] ?? 'domestic_services')==='domestic_services') return $slug.'.php';
    if (!isset(site_services($settings)[$slug])) throw new InvalidArgumentException('Disabled service route.');
    return 'service.php?'.http_build_query(['activity'=>$settings['activity_type'],'group'=>$slug],'','&',PHP_QUERY_RFC3986);
}
function site_next_content($settings) {
    $history = array_values(array_unique(array_filter(array_map('intval', (array) $settings['content_history']), fn($id) => $id >= 1 && $id <= 20)));
    $available = array_values(array_diff(range(1,20), $history));
    if (!$available) { $history = [(int) $settings['content_variant']]; $available = array_values(array_diff(range(1,20), $history)); }
    $id = $available[random_int(0, count($available) - 1)];
    return [$id, array_merge($history, [$id])];
}
function site_content_state($settings) {
    $variant = is_int($settings['content_variant'] ?? null) ? $settings['content_variant'] : 1;
    if ($variant < 1 || $variant > 20) $variant = 1;
    $history = array_values(array_unique(array_filter((array)($settings['content_history'] ?? []),
        static function ($id) { return is_int($id) && $id >= 1 && $id <= 20; })));
    if (!in_array($variant, $history, true)) $history[] = $variant;
    $selection = $settings['content_selection'] ?? 'auto';
    if (!is_string($selection) || !in_array($selection, array_merge(['auto'], array_map('strval', range(1,20))), true)) $selection = 'auto';
    return ['content_variant'=>$variant, 'content_history'=>$history, 'content_selection'=>$selection];
}
function site_content_states($settings) {
    $states = [];
    foreach ((array)($settings['content_states'] ?? []) as $id => $state) {
        if (site_activity_definition($id) !== null && is_array($state)) $states[$id] = site_content_state($state);
    }
    $id = $settings['activity_type'] ?? 'domestic_services';
    if (site_activity_definition($id) !== null) $states[$id] = site_content_state($settings);
    return $states;
}
function site_validate_settings($input, $current, $newContent = false) {
    $settings = $current;
    $errors = [];
    $explicitGroups = ($input['group_selection_explicit'] ?? null) === '1' || ($input['group_selection_explicit'] ?? null) === true;
    $settings['group_selection_explicit'] = $explicitGroups;
    if ($explicitGroups && ($input['activity_type'] ?? null) === 'domestic_services' && is_array($input['selected_groups'] ?? null)) {
        $hasCooking = in_array('tabakhat', $input['selected_groups'], true);
        $cleaning = array_values(array_intersect(['khadimat','shghalat','amilat'], array_filter($input['selected_groups'], 'is_string')));
        $input['service_kind'] = $hasCooking ? ($cleaning ? 'both' : 'cooking') : 'domestic';
        $input['worker_label'] = count($cleaning) === 1 ? $cleaning[0] : 'all';
    }
    // Existing forms have no activity controls yet. Preserve their domestic behaviour.
    if (!array_key_exists('activity_type', $input)) {
        if (($current['activity_type'] ?? 'domestic_services') !== 'domestic_services') {
            $errors[] = 'يلزم إرسال نوع النشاط والمجموعات صراحةً لهذا الموقع.';
        } else {
            $input['activity_type'] = 'domestic_services';
            $input['selected_groups'] = site_legacy_groups($input);
            $input['primary_group'] = $input['selected_groups'][0] ?? '';
            $input['activity_options'] = [];
        }
    }
    [$activitySettings, $activityErrors] = site_validate_activity_settings($input);
    $settings = array_replace($settings, $activitySettings);
    $errors = array_merge($errors, $activityErrors);
    [$customGroups, $customErrors] = site_validate_custom_groups($settings['activity_type'], $settings['selected_groups'], $input['custom_groups'] ?? []);
    $settings['custom_groups'] = $customGroups;
    $errors = array_merge($errors, $customErrors);
    $states = site_content_states($current);
    if (($current['activity_type'] ?? 'domestic_services') !== ($settings['activity_type'] ?? '')) {
        $settings = array_replace($settings, $states[$settings['activity_type']] ?? site_content_state([]));
    }
    foreach (['client_name','phone_number','phone_number2','additional_phone_number','additional_whatsapp_number','verification','about','address','meta_name','business_address','working_hours','license_number'] as $key) {
        $settings[$key] = is_string($input[$key] ?? null) ? trim($input[$key]) : '';
        if (mb_strlen($settings[$key]) > (in_array($key, ['about','meta_name'], true) ? 6000 : 200)) $errors[] = 'النص المدخل طويل جداً.';
    }
    if (!$settings['client_name']) $errors[] = 'أدخل الاسم الإعلاني.';
    if (!$settings['phone_number']) $errors[] = 'أدخل الرقم الإعلاني الأساسي.';
    foreach (['phone_number','phone_number2','additional_phone_number','additional_whatsapp_number'] as $key) {
        if ($settings[$key] !== '' && (!preg_match('/^[+\d\s()-]+$/', $settings[$key]) || !preg_match('/^(05\d{8}|5\d{8}|9665\d{8})$/', site_phone($settings[$key])))) $errors[] = 'أدخل أرقام جوال سعودية صحيحة، مثل 05xxxxxxxx أو +9665xxxxxxxx.';
    }
    if (!$settings['phone_number2']) $settings['phone_number2'] = $settings['phone_number'];
    $choices = [
        'selected_design'=>array_merge(['newdesign','khadimat2','khadimat3','legacy.php'], array_keys(site_finance_designs())),
        'colorpage'=>site_finance_is_design($input['selected_design'] ?? null)
            ? array_keys(site_finance_designs()[$input['selected_design']]['colors'])
            : ['brown','purple','blue','green','red','pink'],
        'service_period'=>['monthly','hourly','both'], 'nationality'=>['general','african'],
        'worker_label'=>['all','khadimat','shghalat','amilat'], 'service_kind'=>['domestic','cooking','both'],
        'content_mode'=>['generated','manual']
    ];
    if (($settings['activity_type'] ?? '') !== 'domestic_services') {
        foreach (['service_period','nationality','worker_label','service_kind'] as $key) {
            unset($choices[$key]);
            $settings[$key] = site_defaults()[$key];
        }
    }
    foreach ($choices as $key=>$allowed) {
        if (!is_string($input[$key] ?? null) || !in_array($input[$key], $allowed, true)) $errors[] = 'اختر قيمة صحيحة للإعدادات.';
        else $settings[$key] = $input[$key];
    }
    // The loan designs print the panel's data, so they are refused without it. A form that does not send it keeps it.
    $settings['finance'] = [];
    if (site_finance_is_design($input['selected_design'] ?? null)) {
        if (($settings['activity_type'] ?? '') !== 'custom_service') $errors[] = 'تصاميم القروض للخدمة المخصصة فقط.';
        $finance = array_key_exists('finance', $input) ? $input['finance'] : ($current['finance'] ?? []);
        [$settings['finance'], $financeErrors] = site_finance_validate($finance, $input['selected_design']);
        $errors = array_merge($errors, $financeErrors);
    }
    $settings['all_cities'] = !empty($input['all_cities']);
    $settings['cities'] = array_values(array_unique(array_filter(array_map('trim', array_filter((array)($input['cities'] ?? []), 'is_string')))));
    $custom = is_string($input['custom_cities'] ?? null) ? $input['custom_cities'] : '';
    $settings['cities'] = array_values(array_unique(array_merge($settings['cities'], array_filter(array_map('trim', preg_split('/[،,\r\n]+/u', $custom))))));
    if (count($settings['cities']) > 100) $errors[] = 'اختر حتى 100 مدينة، أو فعّل كل المدن السعودية.';
    foreach ($settings['cities'] as $city) if (mb_strlen($city) > 80 || !preg_match('/^[\p{L}\p{N}\s()\-]+$/u', $city)) $errors[] = 'أدخل أسماء المدن بشكل صحيح.';
    if (!$settings['all_cities'] && !$settings['cities']) $errors[] = 'اختر مدينة واحدة على الأقل.';
    $settings['target_cities'] = $settings['all_cities'] ? 'جميع مدن السعودية' : implode('، ', $settings['cities']);
    $selection = $input['content_selection'] ?? 'auto';
    if ($selection !== 'auto' && (!is_scalar($selection) || !ctype_digit((string)$selection) || (int)$selection < 1 || (int)$selection > 20)) $errors[] = 'اختر محتوى بين 1 و20.';
    else {
        $settings['content_selection'] = (string)$selection;
        if ($selection !== 'auto') { $settings['content_variant'] = (int)$selection; $settings['content_history'] = array_values(array_unique(array_merge($settings['content_history'], [(int)$selection]))); }
        elseif ($newContent) { [$settings['content_variant'],$settings['content_history']] = site_next_content($settings); }
    }
    if ($settings['content_mode'] === 'manual' && (!$settings['about'] || !$settings['address'])) $errors[] = 'أدخل العنوان والمحتوى في الوضع اليدوي.';
    if (($current['activity_type'] ?? 'domestic_services') !== ($settings['activity_type'] ?? '')) {
        // A different activity must never inherit the old activity's manual copy.
        foreach (['about','address','meta_name'] as $key) {
            if (is_string($input[$key] ?? null) && trim($input[$key]) !== '' && trim($input[$key]) === ($current[$key] ?? '')) {
                $errors[] = 'راجع محتوى النشاط السابق واستبدله قبل تغيير النشاط.';
            }
        }
    }
    $settings['content_states'] = $states;
    if(array_key_exists('page_edits_json',$input)) {
        if(!is_string($input['page_edits_json']) || strlen($input['page_edits_json'])>512000) $errors[]='بيانات محرر الصفحات كبيرة أو غير صحيحة.';
        else {
            try {$submitted=json_decode($input['page_edits_json'],true,16,JSON_THROW_ON_ERROR);}
            catch(JsonException $exception){$submitted=null;}
            [$edits,$editErrors]=site_validate_page_edits($settings['activity_type'],$submitted);
            $errors=array_merge($errors,$editErrors);
            if(is_array($submitted))$settings['page_edits'][$settings['activity_type']]=$edits;
        }
    }
    if (!$errors) $settings['content_states'][$settings['activity_type']] = site_content_state($settings);
    return [$settings, array_values(array_unique($errors))];
}
/** Names and keywords for the generic custom_service slots. Other activities never keep custom groups. */
function site_validate_custom_groups($activityId, $selected, $input) {
    if ($activityId !== 'custom_service') return [[], []];
    $errors = []; $clean = [];
    if (!is_array($input)) return [[], ['بيانات المجموعات المخصصة غير صحيحة.']];
    foreach ((array) $selected as $id) {
        $row = $input[$id] ?? null;
        $label = is_array($row) && is_string($row['label'] ?? null) ? trim($row['label']) : '';
        if ($label === '' || mb_strlen($label) > 80 || preg_match('/[\x00-\x1F<>]/u', $label)) { $errors[] = 'اكتب اسماً صحيحاً لكل مجموعة مخصصة (حتى 80 حرفاً).'; continue; }
        $keywords = [];
        foreach ((array) ($row['keywords'] ?? []) as $keyword) {
            if (!is_string($keyword)) { $errors[] = 'كلمات المجموعة المخصصة غير صحيحة.'; continue; }
            $keyword = trim($keyword);
            if ($keyword === '' || mb_strlen($keyword) > 60 || preg_match('/[\x00-\x1F<>]/u', $keyword)) continue;
            $keywords[] = $keyword;
        }
        if (count($keywords) > 12) $errors[] = 'استخدم حتى 12 كلمة لكل مجموعة مخصصة.';
        $clean[$id] = ['label' => $label, 'keywords' => array_slice(array_values(array_unique($keywords)), 0, 12)];
    }
    return [$clean, array_values(array_unique($errors))];
}
function site_save_settings($settings) {
    $settings = site_migrate_activity_settings($settings);
    [$activitySettings, $errors] = site_validate_activity_settings($settings);
    if ($errors) return false;
    $settings = array_replace(site_defaults(), $settings, $activitySettings);
    $settings['content_states'] = site_content_states($settings);
    if(!is_array($settings['page_edits']))return false;
    foreach($settings['page_edits'] as $activityId=>$pages) {
        if(site_activity_definition($activityId)===null)return false;
        [$clean,$editErrors]=site_validate_page_edits($activityId,$pages);
        if($editErrors)return false;
        $settings['page_edits'][$activityId]=$clean;
    }
    if (site_store_enabled()) {
        try { return site_store_save(array_intersect_key($settings,site_defaults()),$GLOBALS['site_settings_save_source']??'admin'); }
        catch (Throwable $e) { return false; }
    }
    $contents = "<?php\n// إعدادات الموقع المحفوظة من لوحة الإدارة.\n";
    foreach (site_defaults() as $key=>$_) $contents .= '$' . $key . ' = ' . var_export($settings[$key], true) . ";\n";
    $target = __DIR__ . '/admin/config.php';
    $temporary = tempnam(dirname($target), '.config-');
    if ($temporary === false) return false;
    $saved = file_put_contents($temporary, $contents, LOCK_EX) !== false && rename($temporary, $target);
    if (!$saved && file_exists($temporary)) unlink($temporary);
    return $saved;
}
