<?php
require_once __DIR__ . '/site-settings.php';
require_once __DIR__ . '/site-activity-content.php';
function site_content_variants($activityId = 'domestic_services') {
    if ($activityId !== 'domestic_services') return site_activity_content_variants($activityId);
    // Each set changes the lead, description, headline and benefit language.
    return [
        1 => ['name'=>'راحة يومية','headline'=>'مساعدة تناسب يومك','lead'=>'خففي أعباء يومك مع {service} في {cities}.','about'=>'مع {office} يمكنك ترتيب {tasks} حسب احتياجات منزلك. اختاري {period} وتواصلي معنا على {phone} لمعرفة المواعيد والخيارات المتاحة.','benefit'=>'وقت أكثر لعائلتك','detail'=>'حددي المهام التي تحتاجينها، ودعي ترتيب الخدمة يبدأ من احتياجك الفعلي.'],
        2 => ['name'=>'حجز واضح','headline'=>'طلبك يبدأ بخطوة بسيطة','lead'=>'احجزي {service} في {cities} بتفاصيل واضحة من البداية.','about'=>'أخبرينا بالمدينة والمدة المطلوبة، ونوضح لك خيارات {tasks} قبل الاتفاق. للاستفسار عن {service} لدى {office} اتصلي على {phone}.','benefit'=>'اتفاق قبل الحجز','detail'=>'اسألي عن المدة والتكلفة وطبيعة المهام قبل تأكيد الموعد.'],
        3 => ['name'=>'مرونة المواعيد','headline'=>'خدمة تلائم جدولك','lead'=>'نساعدك في اختيار {service} في {cities} وفق جدولك.','about'=>'تختلف احتياجات المنازل من يوم لآخر. لذلك يتيح لك {office} الاستفسار عن {tasks} بنظام {period}، مع تحديد الموعد المناسب حسب التوفر على {phone}.','benefit'=>'موعد يناسبك','detail'=>'شاركي الوقت الذي تفضلينه لنبحث عن الخيار المتاح الأقرب إلى جدولك.'],
        4 => ['name'=>'احتياج العائلة','headline'=>'اختيار يناسب بيتك','lead'=>'لكل عائلة احتياجها من {service} في {cities}.','about'=>'ابدئي بوصف احتياج عائلتك، ثم تعرفي على خيارات {tasks} لدى {office}. تتوفر الاستفسارات عن نظام {period} عبر {phone} لتختاري الخدمة المناسبة.','benefit'=>'خيار لعائلتك','detail'=>'عدد أفراد الأسرة وطبيعة المهام يساعدان في تحديد الطلب المناسب.'],
        5 => ['name'=>'ترتيب الأولويات','headline'=>'المساعدة حيث تحتاجينها','lead'=>'رتبي أولوياتك واستفسري عن {service} في {cities}.','about'=>'حددي المهام الأهم لديك في {tasks}، وسنساعدك على توضيح طلبك ومراجعة الخيارات المتاحة. تواصلي مع {office} على {phone} للحجز بنظام {period}.','benefit'=>'مهام محددة','detail'=>'قائمة قصيرة بالمهام تجعل تفاصيل طلبك أسهل في المراجعة والتنسيق.'],
        6 => ['name'=>'تواصل مباشر','headline'=>'تفاصيل الخدمة من مصدرها','lead'=>'تواصلي مباشرة لطلب {service} في {cities}.','about'=>'يجمع {office} معلومات طلبك من حيث المدينة والمهام والمدة، ثم يجيب عن استفساراتك حول {tasks}. اتصلي على {phone} لمعرفة خيارات {period}.','benefit'=>'إجابات لأسئلتك','detail'=>'ناقشي التفاصيل التي تهمك عبر الهاتف أو واتساب قبل تثبيت الطلب.'],
        7 => ['name'=>'الاستعداد للمناسبات','headline'=>'جهزي منزلك بطريقتك','lead'=>'استعدي لخططك القادمة مع {service} في {cities}.','about'=>'عندما تتغير خطط الأسبوع، قد تحتاجين إلى مساعدة في {tasks}. يتيح لك {office} السؤال عن خدمة {period} وتنسيق الطلب مسبقاً عبر {phone}.','benefit'=>'تنسيق مسبق','detail'=>'اذكري موعد المناسبة أو الزيارة لنتحقق من المواعيد المتاحة.'],
        8 => ['name'=>'تخفيف الانشغال','headline'=>'مساندة في أيامك المزدحمة','lead'=>'استفسري عن {service} في {cities} عندما يزدحم يومك.','about'=>'بين العمل والتزامات الأسرة، يساعد تحديد طلب {tasks} على تنظيم وقتك. تعرفي لدى {office} على نظام {period} والخيارات المتاحة بالاتصال على {phone}.','benefit'=>'تنظيم الوقت','detail'=>'اختاري المهام التي تريدين المساعدة فيها حتى يتوافق الطلب مع يومك.'],
        9 => ['name'=>'احتياجات متجددة','headline'=>'اختيارات مع تغيّر احتياجك','lead'=>'اكتشفي خيارات {service} في {cities} حسب طلبك الحالي.','about'=>'قد تحتاجين للمساعدة بشكل متكرر أو خلال فترة محددة. استفسري من {office} عن {tasks} بنظام {period}، وحددي تفاصيلك عبر {phone}.','benefit'=>'طلب حسب الحاجة','detail'=>'وضحي إن كان احتياجك مؤقتاً أو متكرراً عند التواصل.'],
        10 => ['name'=>'عناية بالتفاصيل','headline'=>'كل تفصيل في طلبك مهم','lead'=>'أخبرينا بما تحتاجينه من {service} في {cities}.','about'=>'نبدأ في {office} بفهم المهام التي تفضلينها في {tasks} وطبيعة منزلك. ثم نوضح خيارات {period} والمواعيد المتاحة عند اتصالك على {phone}.','benefit'=>'تفاصيل قبل البدء','detail'=>'أضيفي الملاحظات الخاصة بالمهام إلى طلبك قبل تأكيد الخدمة.'],
        11 => ['name'=>'طلب منظم','headline'=>'من احتياجك إلى موعدك','lead'=>'رتبي طلب {service} في {cities} بخطوات منظمة.','about'=>'اختاري المدينة، اذكري المهام المطلوبة في {tasks}، وحددي نظام {period}. تواصلي مع {office} على {phone} لمراجعة الطلب والاستفسار عن التوفر.','benefit'=>'خطوات مفهومة','detail'=>'المدينة والمدة والمهام هي البداية المناسبة لتنسيق الحجز.'],
        12 => ['name'=>'مساعدة منزلية','headline'=>'المساندة التي يبحث عنها منزلك','lead'=>'تعرّفي على {service} في {cities} للمهام التي تحتاجينها.','about'=>'يستقبل {office} طلبات {tasks} بنظام {period}. شاركي احتياجك عبر {phone} لتتعرفي على الخيارات المناسبة ومواعيد الخدمة المتاحة.','benefit'=>'اهتمام باحتياجك','detail'=>'اختاري طبيعة الخدمة بدلاً من حجز مهام لا يحتاجها منزلك.'],
        13 => ['name'=>'بداية سهلة','headline'=>'ابدئي بسؤال، ورتبي طلبك','lead'=>'اسألي عن {service} في {cities} قبل اتخاذ قرارك.','about'=>'تحتاجين أولاً إلى معرفة التفاصيل؟ يجيب {office} عن أسئلتك حول {tasks} ونظام {period}. اتصلي على {phone} واستفسري عن المتاح قبل تأكيد الحجز.','benefit'=>'استفسار قبل القرار','detail'=>'يمكنك سؤالنا عن المهام والمدة والتوفر حتى تكتمل صورة الخدمة لديك.'],
        14 => ['name'=>'خدمة لمدينتك','headline'=>'حددي موقعك ونرتب التفاصيل','lead'=>'طلب {service} في {cities} يبدأ بمعرفة موقعك.','about'=>'اذكري مدينتك وحيّك عند التواصل مع {office} حتى نراجع التوفر في موقعك. استفسري عن {tasks} بنظام {period} على الرقم {phone}.','benefit'=>'مراجعة التغطية','detail'=>'المدينة والحي يساعدان على التحقق من توفر الخدمة وموعدها.'],
        15 => ['name'=>'جدول المنزل','headline'=>'خططي للمساعدة مسبقاً','lead'=>'أضيفي {service} في {cities} إلى خطتك المنزلية.','about'=>'عند ترتيب جدول المنزل، حددي الوقت والمهام المطلوبة في {tasks}. ثم تواصلي مع {office} على {phone} لمعرفة خيارات {period} وتنسيق الموعد.','benefit'=>'خطة أوضح','detail'=>'التخطيط للمهام والوقت يسهّل اختيار الخدمة التي تلائمك.'],
        16 => ['name'=>'اختيار مدروس','headline'=>'اختاري بعد معرفة التفاصيل','lead'=>'راجعي خيارات {service} في {cities} على مهل.','about'=>'لدى {office} يمكنك السؤال عن {tasks} والمدة والتكلفة حسب الطلب. اتصلي على {phone} للتعرف على نظام {period} واختيار ما يلائم احتياجك.','benefit'=>'معلومات تساعدك','detail'=>'راجعي التوفر والتكلفة ونطاق المهام قبل الاتفاق النهائي.'],
        17 => ['name'=>'مساحة للراحة','headline'=>'خففي قائمة مهامك','lead'=>'استفسري عن {service} في {cities} لتوزيع أعباء المنزل.','about'=>'اختاري المهام التي تريدين المساندة فيها ضمن {tasks}، ودعي {office} يوضح لك المتاح. للحجز والاستفسار عن {period} تواصلي على {phone}.','benefit'=>'تقليل الأعباء','detail'=>'طلب المساعدة في المهام المحددة يمنحك فرصة لتنظيم بقية يومك.'],
        18 => ['name'=>'احتياج واضح','headline'=>'خدمة تبدأ بما تحتاجينه','lead'=>'شاركي احتياجك من {service} في {cities} بوضوح.','about'=>'سواء كان منزلك يحتاج مساعدة منتظمة أو لفترة محددة، حددي طبيعة {tasks} ونظام {period}. يستقبل {office} استفساراتك على {phone} لمراجعة الخيارات.','benefit'=>'نطاق خدمة واضح','detail'=>'اذكري ما تحتاجينه وما تفضلينه حتى نفهم طلبك من البداية.'],
        19 => ['name'=>'تجهيز أسبوعك','headline'=>'رتبي أسبوعك بخيارات مناسبة','lead'=>'تعرّفي على مواعيد {service} في {cities} لهذا الأسبوع.','about'=>'راجعي احتياجك إلى {tasks} وحددي الوقت الذي يناسبك. تواصلي مع {office} على {phone} للسؤال عن خدمة {period} والمواعيد المتاحة.','benefit'=>'مواعيد حسب التوفر','detail'=>'اطلبي الموعد الذي تفضلينه، واسألي عن البدائل المتاحة إن احتجت إليها.'],
        20 => ['name'=>'طلب يناسبك','headline'=>'احتياجك يرسم تفاصيل الخدمة','lead'=>'اختاري {service} في {cities} بما يناسب منزلك.','about'=>'لا تتشابه احتياجات كل البيوت، لذلك شاركي تفاصيل {tasks} التي تبحثين عنها مع {office}. استفسري عن نظام {period} عبر {phone} لتحددي طلبك بوضوح.','benefit'=>'اختيار شخصي','detail'=>'المهام والمدة والموقع تجعل طلبك أقرب إلى احتياجك الحقيقي.']
    ];
}
function site_content($settings, $slug = 'index') {
    return site_apply_content_edits($settings,$slug,site_base_content($settings,$slug));
}
function site_base_content($settings, $slug = 'index') {
    if (($settings['activity_type'] ?? 'domestic_services') !== 'domestic_services') return site_activity_content($settings, $slug);
    $variant = site_content_variants()[(int)$settings['content_variant']] ?? site_content_variants()[1];
    $labels = ['all'=>'خادمات وشغالات وعاملات','khadimat'=>'خادمات','shghalat'=>'شغالات','amilat'=>'عاملات'];
    $role = $settings['service_kind'] === 'cooking' ? 'طباخات' : ($labels[$settings['worker_label']] ?? $labels['all']);
    if ($settings['service_kind'] === 'both') $role .= ' وطباخات';
    if (!empty($settings['group_selection_explicit'])) {
        $selectedLabels = [];
        foreach ($settings['selected_groups'] as $group) {
            $definition = site_activity_group('domestic_services', $group);
            if ($definition) $selectedLabels[] = $definition['label'];
        }
        $role = implode(' و', $selectedLabels);
        if ($slug === 'index') {
            $primary = site_activity_group('domestic_services', $settings['primary_group']);
            if ($primary !== null) $role = $primary['label'];
        }
    }
    $period = ['monthly'=>'بالشهر','hourly'=>'بالساعة','both'=>'بالشهر وبالساعة'][$settings['service_period']];
    $tasks = ['domestic'=>'تنظيف المنزل وترتيبه والعناية بالمطابخ والحمامات والأرضيات','cooking'=>'إعداد الوجبات وتجهيز المكونات وترتيب المطبخ بعد الطبخ','both'=>'تنظيف المنزل وترتيبه وإعداد الوجبات والعناية بالمطبخ'][$settings['service_kind']];
    $services = site_services($settings);
    $service = $services[$slug] ?? ($role . ($settings['nationality'] === 'african' ? ' أفريقيات' : '') . ' ' . $period);
    if (isset($services[$slug])) $period = substr($slug, -5) === 'month' ? 'بالشهر' : 'بالساعة';
    if (strpos($slug, 'tabakhat-') === 0) $tasks = 'إعداد الوجبات وتجهيز المكونات وترتيب المطبخ بعد الطبخ';
    elseif (isset($services[$slug])) $tasks = 'تنظيف المنزل وترتيبه والعناية بالمطابخ والحمامات والأرضيات';
    if ($slug === 'index' && !empty($settings['group_selection_explicit'])) {
        $tasks = $settings['primary_group'] === 'tabakhat' ? 'إعداد الوجبات وتجهيز المكونات وترتيب المطبخ بعد الطبخ'
            : 'تنظيف المنزل وترتيبه والعناية بالمطابخ والحمامات والأرضيات';
    }
    $cities = $settings['all_cities'] ? 'جميع مدن السعودية' : implode('، ', $settings['cities']);
    $tokens = ['{office}'=>$settings['client_name'], '{phone}'=>$settings['phone_number'], '{cities}'=>$cities, '{service}'=>$service, '{tasks}'=>$tasks, '{period}'=>$period];
    $result = array_map(fn($text)=>strtr($text,$tokens), $variant);
    $result += ['service'=>$service, 'role'=>$role, 'period'=>$period, 'tasks'=>$tasks, 'cities'=>$cities];
    $result['title'] = $service . ' في ' . $cities;
    if (!empty($settings['group_selection_explicit'])) {
        $titleCity = $settings['all_cities'] ? 'السعودية' : ($settings['cities'][0] ?? 'السعودية');
        $result['title'] = $service . ' في ' . $titleCity . ' — ' . $result['name'];
        $result['headline'] = $service . ' — ' . $result['headline'];
    }
    $result['keywords'] = implode('، ', [$service, $service . ' في ' . $cities, 'حجز ' . $service, $tasks, $settings['client_name']]);
    if ($settings['content_mode'] === 'manual') {
        $result['about'] = $settings['about'];
        $result['headline'] = $settings['address'];
        $result['keywords'] = $settings['meta_name'];
    }
    $result['features'] = [
        [$result['benefit'], $result['detail']],
        ['خدمة ' . $period, 'اختاري المدة التي تلائمك واسألي عن المواعيد المتاحة قبل تأكيد الحجز.'],
        [$settings['nationality'] === 'african' ? 'خيارات من الأفريقيات' : 'خيارات حسب التوفر', $settings['nationality'] === 'african' ? 'استفسري عن العاملات الأفريقيات المتاحات والخبرة المناسبة للمهام المطلوبة.' : 'تعرّفي على الخيارات المتاحة وطبيعة المهام عند التواصل معنا.'],
        ['مهام حسب طلبك', 'تشمل الاستفسارات ' . $tasks . '، ويحدد نطاق العمل عند الاتفاق.'],
        ['تغطية ' . $cities, 'اذكري المدينة والحي للتأكد من التغطية والموعد المتاح في موقعك.'],
        ['التواصل والحجز', 'اتصلي على ' . $settings['phone_number'] . ' أو أرسلي رسالة واتساب لمراجعة التفاصيل.']
    ];
    $result['faq'] = [
        ['كيف أحجز ' . $service . '؟', 'تواصلي معنا، وحددي المدينة والحي والمهام والمدة المطلوبة. نراجع التوفر والتفاصيل قبل تأكيد الحجز.'],
        ['ما المهام التي يمكن طلبها؟', 'يمكنك الاستفسار عن ' . $tasks . '. نتفق على المهام المطلوبة قبل بدء الخدمة.'],
        ['كيف أعرف السعر؟', 'يُحدد السعر بحسب المدة والمهام والموقع والخيارات المتاحة. تواصلي معنا لمعرفة تكلفة طلبك.'],
        ['ما المدن التي تستقبلون الطلبات منها؟', 'نستقبل الاستفسارات من ' . $cities . '، ويُؤكد التوفر في الحي والموعد المطلوب عند التواصل.'],
        ['ما خيارات مدة الخدمة؟', 'الخدمة المختارة هي ' . $period . '. استفسري عن المواعيد المتاحة لتحديد الوقت المناسب.'],
        [$settings['nationality'] === 'african' ? 'هل يمكن طلب عاملات أفريقيات؟' : 'كيف أختار العاملة المناسبة؟', $settings['nationality'] === 'african' ? 'يمكنك الاستفسار عن الأفريقيات حسب التوفر والخبرة المطلوبة، وتُراجع الخيارات عند الحجز.' : 'اذكري المهام والخبرة التي تحتاجينها لنوضح لك الخيارات المتاحة.']
    ];
    $result['meta_description'] = $result['lead'];
    $result['steps'] = ['حدّد المدينة والمجموعة والمدة المطلوبة', 'ناقش المهام والخيارات المتاحة', 'راجع التفاصيل قبل تأكيد الموعد'];
    return $result;
}
