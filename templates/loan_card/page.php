<?php
/** The owner's «design3» loans page: title bar, round picture, name, number, two round icons, branches, checklist. */
return static function (array $settings, array $finance) {
    $phone = site_escape($settings['phone_number']);
    $call = 'tel:' . site_phone($settings['phone_number']);
    $cities = site_finance_cities($settings);
    $where = implode('، ', $cities);
    $badges = $list = '';
    foreach ($cities as $city) $badges .= '<span class="city-badge">' . site_escape($city) . '</span>';
    foreach ($finance['lines'] as $line) $list .= '<li>' . site_escape($line) . '</li>';
    $keywords = ['تسديد قروض', 'سداد قروض', 'مكتب تسديد قروض', 'شركة تسديد قروض', 'شركات تسديد قروض', 'تسديد قروض بنكية', 'سداد قروض بنكية',
        'تسديد قروض شخصية', 'سداد قرض شخصي', 'تسديد ديون', 'سداد ديون', 'حلول مالية', 'خدمات مالية', 'تخفيض القسط', 'تمويل شخصي', 'طلب تمويل', 'سداد مديونيات'];
    foreach ($settings['all_cities'] ? [] : $cities as $city) array_push($keywords, 'تسديد قروض ' . $city, 'سداد قروض ' . $city, 'مكتب تسديد قروض ' . $city, 'تسديد ديون ' . $city);
    $icon = static function ($name) { return '<span class="fa-stack">' . site_finance_fa('circle-thin') . site_finance_fa($name) . '</span>'; };
    return [
        'title' => 'سداد قروض - ' . $settings['client_name'] . ' - ' . $settings['phone_number'],
        'description' => $settings['client_name'] . ' | خدمات تسديد قروض وسداد ديون وإعادة جدولة الالتزامات وتخفيض القسط وطلب تمويل جديد في ' . $where . '، متابعة واضحة واستشارات مخصصة لاختيار الحل المناسب.',
        'keywords' => implode(', ', $keywords),
        'body' => '<main class="card"><h1 class="card-title">' . site_escape($finance['title']) . '</h1>'
            . '<div class="profile-section"><div class="avatar-frame"><img class="center" src="assets/loan/avatar.webp" width="170" height="170" alt=""></div>'
            . '<hr class="section-rule"><div class="name">' . site_escape($settings['client_name']) . '</div><p class="subtitle"><bdi>' . $phone . '</bdi></p>'
            . '<div class="action-row"><a href="' . $call . '" class="phone-icon" aria-label="اتصال ' . $phone . '">' . $icon('phone') . '</a>'
            . '<a href="' . site_finance_whatsapp($settings, 'السلام عليكم') . '" target="_blank" rel="noopener" class="whatsapp-icon" aria-label="واتساب">' . $icon('whatsapp') . '</a></div></div>'
            . '<section class="branches-panel"><div class="branches-label">' . site_finance_fa('map-marker') . ' فروعنا</div><div class="branches-cities">' . $badges . '</div></section>'
            . '<section class="about-block"><ul class="checklist">' . $list . '</ul>'
            . '<div class="contact-box"><div>للتواصل معنا الآن</div><div class="phones"><a href="' . $call . '"><bdi>' . $phone . '</bdi></a></div></div></section>'
            . '<hr class="section-rule section-rule--bottom"></main>'
            . '<footer><p>تم التصميم بواسطة <a href="https://mntsher.com/">منتشر للتسويق الالكتروني</a> | <a href="https://mntsher.com/">اطلب الحملات التسويقية الآن من منتشر</a> | التسويق الالكتروني <a href="https://mntsher.com/">منتشر</a> | منتشر خيارك الأفضل دائمًا لعمل الحملات التسويقية</p></footer>'
            . '<div class="floating-action floating-action-call"><div class="floating-label">اتصل بنا الآن</div><a href="' . $call . '" class="floating-btn btn-call" title="اتصل الآن" aria-label="اتصل بنا الآن">' . site_finance_fa('phone') . '</a></div>'
            . '<div class="floating-action floating-action-whatsapp"><div class="floating-label">تواصل معنا فوراً</div><a href="' . site_finance_whatsapp($settings) . '" target="_blank" rel="noopener" class="floating-btn btn-whatsapp" title="واتساب" aria-label="تواصل معنا فوراً">' . site_finance_fa('whatsapp') . '</a></div>',
    ];
};
