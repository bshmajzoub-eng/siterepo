<?php
/**
 * Activity catalogue only. Declaring a group does not enable it or create a page.
 * IDs are persisted identifiers; labels and keywords may change independently.
 * Selection validation and migration live in site-activity-settings.php.
 */
function site_activity_catalogue() {
    static $catalogue = null;
    if ($catalogue !== null) return $catalogue;

    $group = static function ($label, $keywords, $legacyRole = null) {
        return ['label' => $label, 'keywords' => $keywords, 'legacy_role' => $legacyRole];
    };
    $choice = static function ($label, $choices, $default) {
        return ['label' => $label, 'type' => 'choice', 'choices' => $choices, 'default' => $default];
    };
    $text = static function ($label) {
        return ['label' => $label, 'type' => 'text', 'default' => ''];
    };

    $catalogue = [
        'domestic_services' => [
            'label' => 'الخدمات المنزلية',
            'groups' => [
                'khadimat' => $group('خادمات', ['خادمات', 'خادمة', 'خادمات منزلية'], 'khadimat'),
                'shghalat' => $group('شغالات', ['شغالات', 'شغالة', 'شغالات منزلية'], 'shghalat'),
                'amilat' => $group('عاملات', ['عاملات', 'عاملة منزلية', 'عاملات منزليات'], 'amilat'),
                'tabakhat' => $group('طباخات', ['طباخات', 'طباخة', 'طبخ منزلي'], 'tabakhat'),
            ],
            'options' => [
                'service_period' => $choice('مدة الخدمة', ['monthly' => 'بالشهر', 'hourly' => 'بالساعة', 'both' => 'بالشهر والساعة'], 'both'),
                'nationality' => $choice('الجنسية', ['general' => 'عامة', 'african' => 'أفريقيات'], 'general'),
                'service_kind' => $choice('نوع الخدمة', ['domestic' => 'تنظيف', 'cooking' => 'طبخ', 'both' => 'تنظيف وطبخ'], 'domestic'),
            ],
        ],
        'event_cooking' => [
            'label' => 'طباخ',
            'groups' => [
                'occasions' => $group('طباخ لجميع المناسبات والكشتات', ['طباخ مناسبات', 'طباخ كشتات', 'معلم مندي', 'طباخ جريش', 'طباخ قرصان']),
                'sudanese_mobile' => $group('طباخ سوداني متنقل بالعدة', ['طباخ سوداني', 'طباخ متنقل بالعدة', 'طباخ حفلات', 'طباخ سوداني للكشتات']),
            ],
            'options' => [
                'dishes' => $text('الأطباق المتاحة'),
                'equipment' => $text('العدة والتجهيزات المشمولة'),
                'guest_count' => $text('عدد الضيوف والطاقة الاستيعابية'),
            ],
        ],
        'used_furniture' => [
            'label' => 'شراء المستعمل',
            // Keywords describe the default buy intent; other intents need their own content.
            'groups' => [
                'furniture' => $group('شراء الأثاث المستعمل', ['شراء أثاث مستعمل', 'شراء الاثاث المستعمل', 'نشتري الأثاث المستعمل', 'حراج شراء أثاث مستعمل']),
                'household_furniture' => $group('شراء العفش المستعمل', ['شراء عفش مستعمل', 'شراء العفش المستعمل', 'يشترون عفش']),
                'air_conditioners' => $group('شراء المكيفات المستعملة', ['شراء مكيفات مستعملة', 'شراء مكيف مستعمل', 'شراء تكييفات مستعملة']),
                'restaurant_equipment' => $group('شراء معدات المطاعم', ['شراء معدات مطاعم مستعملة', 'شراء معدات المطاعم المستعملة', 'نشتري معدات المطاعم']),
                'appliances' => $group('شراء الأجهزة المستعملة', ['شراء أجهزة مستعملة', 'نشتري الأجهزة المستعملة', 'شراء ثلاجات مستعملة', 'شراء أفران مستعملة']),
                'used_kitchens' => $group('شراء المطابخ المستعملة', ['شراء مطابخ مستعملة', 'شراء مطبخ مستعمل']),
                'scrap' => $group('شراء السكراب', ['شراء سكراب', 'نشتري سكراب']),
            ],
            'options' => [
                'ad_intent' => $choice('طبيعة الإعلان', ['buy' => 'شراء المستعمل من العميل', 'sell' => 'بيع المستعمل للعميل', 'move' => 'نقل الأثاث', 'dispose' => 'التخلص من الأثاث'], 'buy'),
            ],
        ],
        'custom_kitchens' => [
            'label' => 'تفصيل المطابخ',
            'groups' => [
                'bespoke' => $group('تفصيل مطابخ حسب المقاس', ['تفصيل مطابخ', 'مطابخ حسب المقاس', 'تصميم مطابخ']),
                'aluminium' => $group('مطابخ ألمنيوم', ['مطابخ ألمنيوم', 'مطابخ المنيوم', 'تفصيل مطابخ ألمنيوم']),
                'modern' => $group('مطابخ مودرن', ['مطابخ مودرن', 'مطابخ حديثة']),
                'installation' => $group('تركيب وفك المطابخ', ['تركيب مطابخ', 'فك مطابخ', 'فك وإعادة تركيب المطابخ']),
                'renovation' => $group('تعديل وتجديد المطابخ', ['تعديل مطابخ', 'تجديد مطابخ']),
                'cabinets' => $group('خزائن ودواليب المطبخ', ['خزائن مطبخ', 'دواليب مطبخ', 'حلول تخزين المطبخ']),
            ],
            'options' => [
                'materials' => $text('الخامات المتاحة'),
                'layout' => $text('شكل وتوزيع المطبخ'),
                'measurements' => $text('المقاسات ومتطلبات القياس'),
            ],
        ],
        'upholstery_curtains' => [
            'label' => 'تنجيد الكنب والستائر',
            'groups' => [
                'sofas' => $group('تنجيد الكنب', ['تنجيد كنب', 'تنجيد الكنب', 'إعادة تنجيد الكنب']),
                'majlis' => $group('تنجيد المجالس', ['تنجيد مجالس', 'تنجيد المجالس']),
                'fabrics' => $group('تغيير أقمشة الكنب', ['تغيير قماش الكنب', 'تغيير أقمشة الكنب']),
                'renewal' => $group('تجديد الكنب والإسفنج', ['تجديد كنب', 'تغيير إسفنج الكنب', 'تجديد إسفنج الكنب']),
                'custom_curtains' => $group('تفصيل الستائر', ['تفصيل ستائر', 'ستائر حسب المقاس']),
                'curtain_installation' => $group('تركيب الستائر', ['تركيب ستائر', 'تركيب الستائر']),
            ],
            'options' => [
                'fabric_types' => $text('أنواع الأقمشة المتاحة'),
                'piece_details' => $text('عدد القطع ومقاساتها وحالتها'),
            ],
        ],
        'floor_polishing' => [
            'label' => 'جلي البلاط',
            'groups' => [
                'tiles' => $group('جلي البلاط', ['جلي بلاط', 'جلي البلاط']),
                'marble_grinding' => $group('جلي الرخام', ['جلي رخام', 'جلي الرخام']),
                'marble_polishing' => $group('تلميع الرخام', ['تلميع رخام', 'تلميع الرخام']),
                'floor_cleaning' => $group('تنظيف وتلميع الأرضيات', ['تنظيف أرضيات', 'تلميع أرضيات', 'تنظيف وتلميع الأرضيات']),
                'crystallization' => $group('التلميع بالكريستال', ['تلميع بالكريستال', 'تلميع الرخام بالكريستال']),
            ],
            'options' => [
                'surface_type' => $text('نوع الأرضية'),
                'surface_condition' => $text('حالة الأرضية'),
                'area' => $text('المساحة المطلوبة'),
            ],
        ],
        'legal_services' => [
            'label' => 'المحاماة والاستشارات القانونية',
            'groups' => [
                'consultations' => $group('الاستشارات القانونية', ['استشارات قانونية', 'استشارة قانونية']),
                'commercial' => $group('القضايا التجارية', ['قضايا تجارية', 'منازعات تجارية']),
                'civil' => $group('القضايا المدنية', ['قضايا مدنية', 'منازعات مدنية']),
                'labor' => $group('القضايا العمالية', ['قضايا عمالية', 'منازعات عمالية']),
                'real_estate' => $group('القضايا العقارية', ['قضايا عقارية', 'منازعات عقارية']),
                'contracts' => $group('العقود والاتفاقيات', ['صياغة عقود', 'مراجعة عقود', 'اتفاقيات']),
                'companies' => $group('الشركات والحوكمة', ['تأسيس شركات', 'حوكمة الشركات', 'امتثال الشركات']),
                'arbitration' => $group('التحكيم', ['تحكيم', 'التحكيم التجاري']),
                'notarization' => $group('التوثيق والوكالات', ['توثيق', 'وكالات', 'توثيق وكالات']),
                'family' => $group('الأحوال الشخصية', ['أحوال شخصية', 'قضايا الأحوال الشخصية']),
                'criminal' => $group('القضايا الجنائية', ['قضايا جنائية', 'دفاع جنائي']),
                'debt_collection' => $group('تحصيل الديون', ['تحصيل ديون', 'مطالبات مالية']),
                'intellectual_property' => $group('الملكية الفكرية', ['ملكية فكرية', 'علامات تجارية', 'حقوق مؤلف']),
                'property_legal' => $group('الخدمات العقارية القانونية المتخصصة', ['خدمات عقارية قانونية', 'استشارات عقارية قانونية']),
            ],
            'options' => [
                'office_details' => $text('بيانات المكتب'),
                'specialization' => $text('التخصصات المتاحة فعلياً'),
                'target_audience' => $text('الفئة المستهدفة'),
                'consultation_methods' => $text('طرق طلب الاستشارة'),
            ],
        ],
        // Generic activity driven entirely by the Mntsher panel: ten fixed slots whose names, keywords and copy come
        // from settings (custom_groups) and page_edits. Never selected by hand-written content banks.
        'custom_service' => [
            'label' => 'خدمة مخصصة',
            'groups' => array_combine(
                array_map(static function ($n) { return 'g' . $n; }, range(1, 10)),
                array_map(static function ($n) use ($group) { return $group('خدمة ' . $n, []); }, range(1, 10))
            ),
            'options' => [],
        ],
    ];

    foreach ($catalogue as $activityId => &$activity) {
        $activity['id'] = $activityId;
        // No service, licence, price, availability or testimonial is enabled by this catalogue.
        $activity['default_groups'] = [];
        foreach ($activity['groups'] as $groupId => &$definition) {
            $definition['id'] = $groupId;
            $definition['route_key'] = $activityId . '/' . $groupId;
        }
        unset($definition);
    }
    unset($activity);
    return $catalogue;
}

/** Unknown IDs return null, never a different activity or all services. */
function site_activity_definition($activityId) {
    if (!is_string($activityId)) return null;
    return site_activity_catalogue()[$activityId] ?? null;
}

function site_activity_group($activityId, $groupId) {
    if (!is_string($groupId)) return null;
    $activity = site_activity_definition($activityId);
    return $activity['groups'][$groupId] ?? null;
}

/** Defaults are properties only; selecting an activity does not select its groups. */
function site_activity_option_defaults($activityId) {
    $activity = site_activity_definition($activityId);
    if ($activity === null) return [];
    return array_map(static function ($option) { return $option['default']; }, $activity['options']);
}

function site_activity_service_label($settings, $groupId) {
    $group = site_activity_group($settings['activity_type'], $groupId);
    if ($group === null || !in_array($groupId, $settings['selected_groups'], true)) throw new InvalidArgumentException('Disabled activity group.');
    if ($settings['activity_type'] === 'custom_service') return $settings['custom_groups'][$groupId]['label'] ?? $group['label'];
    if ($settings['activity_type'] !== 'used_furniture') return $group['label'];
    $intent = $settings['activity_options']['ad_intent'] ?? 'buy';
    $prefix = ['buy'=>'شراء', 'sell'=>'بيع', 'move'=>'نقل', 'dispose'=>'التخلص من'];
    if (!is_string($intent) || !isset($prefix[$intent])) throw new InvalidArgumentException('Unknown furniture intent.');
    return $prefix[$intent] . ' ' . preg_replace('/^شراء\s+/u', '', $group['label']);
}
