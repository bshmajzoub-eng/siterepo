<?php
/**
 * A longer explanatory page. A cash-advance site also lists official finance companies; a click on one is recorded
 * as "provider", which the statistics never count as a contact.
 */
return static function (array $view) {
    $settings = $view['settings'];
    $content = $view['content'];
    $options = '';
    if ($view['finance']['product'] === 'cash-advance') {
        $cards = '';
        foreach (site_finance_providers() as $key => $provider) {
            $cards .= '<article class="provider-card provider-' . $key . '"><span class="provider-category">' . $provider['category'] . '</span><h3>' . $provider['name'] . '</h3><p>' . $provider['description'] . '</p>'
                . '<a class="loan-btn loan-btn--outline" data-provider="' . $key . '" href="' . $provider['url'] . '" target="_blank" rel="noopener nofollow">الموقع الرسمي لـ ' . $provider['name'] . '</a></article>';
        }
        $options = '<section class="loan-section providers" id="options"><h2>جهات رسمية يمكنك الاطلاع عليها</h2><div class="provider-grid">' . $cards . '</div>'
            . '<p class="providers-note">هذا الموقع مستقل ولا يمنح التمويل ولا يُعد ذكر هذه الجهات شراكة معها. التقديم والموافقة لدى الجهة المختارة وفق شروطها.</p></section>';
    }
    $journey = '';
    foreach (site_services($settings) as $id => $label) {
        $journey .= '<a class="journey-option" data-preview-group="' . site_escape($id) . '" href="' . site_escape(site_page_href($settings, $id)) . '">' . site_escape($label) . '</a>';
    }
    return '<header class="guide-header"><div class="wrap"><a class="brand" data-preview-group="index" href="index.php"><span class="brand-icon" aria-hidden="true">' . site_escape(mb_substr($settings['client_name'], 0, 1)) . '</span><span>' . site_escape($settings['client_name']) . '</span></a>'
        . '<nav aria-label="أقسام الصفحة"><a href="#services">الخدمات</a><a href="#terms">التكلفة والشروط</a><a href="#faq">الأسئلة الشائعة</a></nav></div></header>'
        . '<main class="loan-page">'
        . '<header class="hero guide-hero"><div class="wrap guide-grid">'
        . '<div><span class="eyebrow">' . site_escape($content['service']) . '</span><h1>' . site_escape($content['headline']) . '</h1><p class="guide-lead">' . site_escape($content['lead']) . '</p>' . $view['contacts'] . '</div>'
        . '<div class="journey-card"><p>اختر الخدمة التي تحتاجها</p>' . $journey . '</div>'
        . '</div></header>'
        . '<div class="wrap">' . $options . site_finance_features($content) . $view['terms'] . site_finance_about($content)
        . site_finance_services($settings) . site_finance_steps($content) . site_finance_faq($content)
        . '<section class="final loan-section"><h2>تواصل معنا</h2><p>' . site_escape($content['cities']) . '</p>' . $view['contacts'] . '</section>'
        . '</div></main>';
};
