<?php
require_once __DIR__ . '/site-settings.php';

/** Fixed allowlist: activity IDs never become arbitrary filesystem paths. */
function site_activity_content_variants($activityId) {
    static $banks = [];
    $files = [
        'used_furniture' => 'used_furniture.php', 'custom_kitchens' => 'custom_kitchens.php',
        'upholstery_curtains' => 'upholstery_curtains.php', 'floor_polishing' => 'floor_polishing.php',
        'legal_services' => 'legal_services.php', 'event_cooking' => 'event_cooking.php',
    ];
    if (!is_string($activityId) || !isset($files[$activityId])) return [];
    if (!isset($banks[$activityId])) {
        $rows = require __DIR__ . '/content/' . $files[$activityId];
        $banks[$activityId] = [];
        foreach ($rows as $index => $row) {
            $banks[$activityId][$index + 1] = array_combine(['name','about','benefit','detail'], $row);
        }
    }
    return $banks[$activityId];
}

function site_activity_content_group($settings, $groupId) {
    $activityId = $settings['activity_type'];
    $definition = site_activity_group($activityId, $groupId);
    if ($definition === null || !in_array($groupId, $settings['selected_groups'], true)) {
        throw new InvalidArgumentException('Content group is not selected for this activity.');
    }
    return $definition;
}

/** Furniture intent changes labels, keywords and copy together, never just a heading. */
function site_activity_content($settings, $slug = 'index') {
    $activityId = $settings['activity_type'];
    if ($activityId === 'custom_service') return site_custom_service_content($settings, $slug);
    $bank = site_activity_content_variants($activityId);
    if (!$bank) throw new InvalidArgumentException('Unknown activity content bank.');
    $groupId = $slug === 'index' ? $settings['primary_group'] : $slug;
    $group = site_activity_content_group($settings, $groupId);
    static $profiles = null;
    if ($profiles === null) $profiles = require __DIR__ . '/content/group-profiles.php';
    $profile = $profiles[$activityId][$groupId];
    $variantId = (int) $settings['content_variant'];
    if (!isset($bank[$variantId])) throw new InvalidArgumentException('Unknown content variant.');
    $variant = $bank[$variantId];
    $service = site_activity_service_label($settings, $groupId);
    $cities = $settings['all_cities'] ? 'جميع مدن السعودية' : implode('، ', $settings['cities']);
    $city = $settings['all_cities'] ? 'السعودية' : ($settings['cities'][0] ?? 'السعودية');
    $intent = $settings['activity_options']['ad_intent'] ?? 'buy';
    $intentNotes = [
        'buy' => 'المقصود هنا شراء المستعمل منك؛ تُراجع ملاءمة القطع ويُناقش العرض قبل أي اتفاق، ولا يُفترض قبول كل قطعة.',
        'sell' => 'المقصود هنا بيع المستعمل للعميل؛ استفسر عن القطع المتاحة وحالتها ومواصفاتها وشروط الاتفاق قبل الاختيار.',
        'move' => 'المقصود هنا نقل القطع؛ وضّح موقع الانطلاق والوجهة، وراجع نطاق الفك والتحميل والتكلفة قبل تأكيد الطلب.',
        'dispose' => 'المقصود هنا التخلص من القطع؛ وضّح نوعها ومكانها وراجع حدود الإزالة والتعامل معها قبل الاتفاق.',
    ];
    $tokens = ['{office}'=>$settings['client_name'], '{phone}'=>$settings['phone_number'], '{service}'=>$service,
        '{scope}'=>$profile[0], '{cities}'=>$cities, '{city}'=>$city,
        '{intent_note}'=>$activityId === 'used_furniture' ? $intentNotes[$intent] : ''];
    $render = static function ($text) use ($tokens) { return strtr($text, $tokens); };
    // Each saved variant owns its title and H1 template, with no per-request random choice.
    $titles = [
        '{service} في {city} | {office}', '{office} | {service} في {city}',
        '{service} — {city} | تواصل مع {office}', '{service} في {city} — تفاصيل الطلب | {office}',
        '{office}: استفسر عن {service} في {city}', '{service} | مراجعة طلبك في {city} — {office}',
        'لطلب {service} في {city} | {office}', '{service} في {city} | معلومات وتواصل — {office}',
        '{office} | تفاصيل {service} — {city}', '{service} في {city} | نطاق الخدمة — {office}',
        'استفسارك عن {service} في {city} | {office}', '{service} — طلب محدد في {city} | {office}',
        '{office} | تواصل بشأن {service} في {city}', '{service} في {city} | راجع التفاصيل مع {office}',
        '{service} | {office} — {city}', '{service} في {city} | ابدأ باستفسار — {office}',
        'تفاصيل طلب {service} في {city} | {office}', '{office} — {service} في {city} | تواصل مباشر',
        '{service} في {city} | ناقش طلبك مع {office}', '{office} | {service} في {city} — من الطلب للاتفاق',
    ];
    $headlines = [
        '{service} في {city}', 'ابدأ بطلب واضح لـ{service} في {city}',
        'ناقش تفاصيل {service} في {city}', '{service} وفق احتياجك في {city}',
        'استفسر عن {service} في {city}', 'تفاصيل طلبك لـ{service} في {city}',
        'خطوتك الأولى لطلب {service} في {city}', '{service} في {city} يبدأ بتحديد طلبك',
        'رتّب معلومات {service} في {city}', 'نطاق واضح لطلب {service} في {city}',
        'أسئلتك عن {service} في {city}', '{service} في {city} — حدّد ما تحتاجه',
        'تواصل بشأن {service} في {city}', 'راجع خيارات {service} في {city}',
        '{service} في {city} مع تفاصيل محددة', 'ابدأ الاستفسار عن {service} في {city}',
        'طلب منظم لـ{service} في {city}', 'قبل الاتفاق على {service} في {city}',
        'ناقش احتياجك إلى {service} في {city}', 'من تحديد الطلب إلى {service} في {city}',
    ];
    $result = array_map($render, $variant);
    $result += ['activity_id'=>$activityId, 'group_id'=>$groupId, 'content_variant'=>$variantId,
        'service'=>$service, 'role'=>$service, 'period'=>'', 'tasks'=>$profile[0], 'cities'=>$cities];
    $result['title'] = $render($titles[$variantId - 1]);
    $result['headline'] = $render($headlines[$variantId - 1]);
    $result['lead'] = $service . ' في ' . $cities . ' لدى ' . $settings['client_name'] . ' — ' . $result['name'] . '.';
    $result['meta_description'] = $result['name'] . ': ' . $service . ' في ' . $city . ' لدى ' . $settings['client_name']
        . '. استفسر عن ' . $profile[0] . ' وتفاصيل الطلب عبر ' . $settings['phone_number'] . '.';
    $keywords = $activityId === 'used_furniture' && $intent !== 'buy' ? [$service] : $group['keywords'];
    $result['keywords'] = implode('، ', array_unique(array_merge([$service, $service . ' في ' . $city], $keywords)));
    $result['features'] = [[$result['benefit'], $result['detail']], ['نطاق الطلب', 'تتعلق هذه المجموعة بـ' . $profile[0] . '.'],
        ['الموقع والتواصل', 'اذكر موقعك في ' . $cities . ' وراجع تفاصيل الطلب مع ' . $settings['client_name'] . '.']];
    $steps = [
        'event_cooking' => ['حدّد المناسبة وعدد الضيوف والتاريخ والموقع', 'اختر الأطباق وناقش المكونات والعدة المطلوبة', 'اتفق على التكلفة ووقت التقديم والتجهيزات قبل تأكيد الحجز'],
        'used_furniture' => ['حدّد نوع القطع وعددها وحالتها', 'شارك الصور والموقع والتفاصيل المعروفة', 'راجع طبيعة الإعلان والنطاق قبل الاتفاق'],
        'custom_kitchens' => ['صف المساحة والاستخدام المطلوب', 'ناقش المقاسات والخامات والتقسيمات المتاحة', 'راجع المواصفات والنطاق والموعد قبل الاعتماد'],
        'upholstery_curtains' => ['حدّد القطع والمقاسات والحالة', 'ناقش القماش والشكل ومتطلبات القياس', 'اعتمد النطاق والمواصفات قبل ترتيب التنفيذ'],
        'floor_polishing' => ['حدّد الخامة والحالة والمساحة', 'ناقش ملاءمة الطريقة ومتطلبات الموقع', 'راجع النطاق والتجهيز والموعد قبل الاتفاق'],
        'legal_services' => ['حدّد نوع الموضوع بصورة عامة', 'اتفق على وسيلة مناسبة لمشاركة التفاصيل الخاصة', 'راجع نطاق التكليف وشروطه قبل اعتماد العمل'],
    ];
    $result['steps'] = $steps[$activityId];
    $result['faq'] = [[$profile[1], $profile[2]],
        ['كيف أبدأ طلب ' . $service . '؟', $steps[$activityId][0] . '، ثم تواصل على ' . $settings['phone_number'] . '.'],
        ['كيف أعرف المقابل أو تفاصيل الاتفاق؟', $activityId === 'used_furniture' ? $intentNotes[$intent]
            : 'يُناقش المقابل ونطاق العمل مباشرة بحسب تفاصيل الطلب؛ لا يوجد سعر أو التزام مفترض هنا.'],
        ['هل طلب التواصل يؤكد الموعد؟', 'لا؛ تُراجع التفاصيل والتوفر وشروط الاتفاق مباشرة قبل تأكيد أي موعد.']];
    if ($activityId === 'legal_services') {
        $result['faq'][] = ['هل هذا المحتوى استشارة لحالتي؟', 'هذا تعريف بالخدمة، وليس رأياً خاصاً بملف محدد أو ضماناً لنتيجة. لا ترفق معلومات حساسة في نموذج عام.'];
    }
    // Legacy manual fields belong to the home page only. Never propagate them to group pages.
    if ($slug === 'index' && $settings['content_mode'] === 'manual') {
        $result['headline'] = $settings['address'];
        $result['about'] = $settings['about'];
        $result['keywords'] = $settings['meta_name'];
    }
    return $result;
}

/**
 * Copy for the generic custom_service activity. It has no bank: the panel writes each page through page_edits, and
 * this only provides safe defaults built from the group's own name, keywords, city and advertiser.
 */
function site_custom_service_content($settings, $slug = 'index') {
    $groupId = $slug === 'index' ? $settings['primary_group'] : $slug;
    $group = site_activity_content_group($settings, $groupId);
    $service = site_activity_service_label($settings, $groupId);
    $own = $settings['custom_groups'][$groupId] ?? ['label' => $service, 'keywords' => []];
    $cities = $settings['all_cities'] ? 'جميع مدن السعودية' : implode('، ', $settings['cities']);
    $city = $settings['all_cities'] ? 'السعودية' : ($settings['cities'][0] ?? 'السعودية');
    $office = $settings['client_name']; $phone = $settings['phone_number'];
    $about = $service . ' في ' . $city . ' لدى ' . $office . '. للاستفسار عن التفاصيل والتوفر تواصل على ' . $phone . '.';
    $result = [
        'name' => $service, 'about' => $about, 'benefit' => 'نطاق الخدمة', 'detail' => 'تفاصيل ' . $service . ' تُناقش مباشرة بحسب طلبك.',
        'activity_id' => 'custom_service', 'group_id' => $groupId, 'content_variant' => (int) ($settings['content_variant'] ?? 1),
        'service' => $service, 'role' => $service, 'period' => '', 'tasks' => $service, 'cities' => $cities,
        'title' => $service . ' في ' . $city . ' | ' . $office, 'headline' => $service . ' في ' . $city,
        'lead' => $service . ' في ' . $cities . ' لدى ' . $office . '.',
        'meta_description' => $service . ' في ' . $city . ' لدى ' . $office . '. تواصل عبر ' . $phone . ' لمعرفة التفاصيل.',
        'keywords' => implode('، ', array_unique(array_merge([$service, $service . ' في ' . $city], $own['keywords']))),
    ];
    $result['features'] = [['نطاق الخدمة', $service], ['الموقع والتواصل', 'اذكر موقعك في ' . $cities . ' وراجع تفاصيل الطلب مع ' . $office . '.']];
    $result['steps'] = ['حدّد طلبك بوضوح', 'تواصل واذكر التفاصيل', 'راجع النطاق والموعد قبل الاتفاق'];
    $result['faq'] = [['كيف أبدأ طلب ' . $service . '؟', 'تواصل على ' . $phone . ' واذكر تفاصيل طلبك.']];
    if ($slug === 'index' && $settings['content_mode'] === 'manual') {
        $result['headline'] = $settings['address'] !== '' ? $settings['address'] : $result['headline'];
        $result['about'] = $settings['about'] !== '' ? $settings['about'] : $result['about'];
        $result['keywords'] = $settings['meta_name'] !== '' ? $settings['meta_name'] : $result['keywords'];
    }
    return $result;
}
