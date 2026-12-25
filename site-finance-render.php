<?php
/**
 * Pages of the loan designs. The blocks every design must have (contacts, cost and terms, services, footer) are built
 * here once; templates/loan_*\/page.php only arranges them.
 */
require_once __DIR__ . '/site-render.php';
require_once __DIR__ . '/site-activity-render.php';

function site_finance_icon($name) {
    $paths = [
        'call' => '<path d="M6.6 10.8a15 15 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11 11 0 0 0 3.6.58 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1 11 11 0 0 0 .57 3.6 1 1 0 0 1-.25 1z"/>',
        'chat' => '<path d="M12 3a9 9 0 0 0-7.7 13.6L3 21l4.5-1.3A9 9 0 1 0 12 3zM8 13.2a1.2 1.2 0 1 1 0-2.4 1.2 1.2 0 0 1 0 2.4zm4 0a1.2 1.2 0 1 1 0-2.4 1.2 1.2 0 0 1 0 2.4zm4 0a1.2 1.2 0 1 1 0-2.4 1.2 1.2 0 0 1 0 2.4z"/>',
    ];
    return '<svg class="loan-ico" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">' . $paths[$name] . '</svg>';
}

function site_finance_whatsapp_href($number, $content) {
    return 'https://wa.me/' . site_phone($number, true) . '?text=' . rawurlencode('السلام عليكم، أود الاستفسار عن ' . $content['service'] . ' في ' . $content['cities'] . '.');
}

/** Buttons keep the class names the click tracker reads: "floating-btn" marks the fixed pair. */
function site_finance_contacts($settings, $content, $floating = false) {
    $extra = $floating ? ' floating-btn' : '';
    $call = static function ($number, $label, $secondary) use ($floating, $extra) {
        return '<a class="loan-btn loan-btn--call' . $extra . '"' . ($secondary ? ' data-secondary="call"' : '') . ' href="tel:' . site_phone($number) . '" aria-label="' . site_escape($label . ' ' . $number) . '">'
            . site_finance_icon('call') . '<span>' . site_escape($label) . ($floating ? '' : ' <bdi>' . site_escape($number) . '</bdi>') . '</span></a>';
    };
    $chat = static function ($number, $label, $secondary) use ($content, $extra) {
        return '<a class="loan-btn loan-btn--chat' . $extra . '"' . ($secondary ? ' data-secondary="whatsapp"' : '') . ' href="' . site_escape(site_finance_whatsapp_href($number, $content)) . '" target="_blank" rel="noopener" aria-label="واتساب">'
            . site_finance_icon('chat') . '<span>' . site_escape($label) . '</span></a>';
    };
    $html = $call($settings['phone_number'], $floating ? 'اتصال' : 'اتصل بنا', false)
        . $chat($settings['phone_number2'], $floating ? 'واتساب' : 'تواصل عبر واتساب', false);
    if ($floating) return '<div class="loan-floating">' . $html . '</div>';
    if ($settings['additional_phone_number']) $html .= $call($settings['additional_phone_number'], 'اتصال ثانٍ', true);
    if ($settings['additional_whatsapp_number']) $html .= $chat($settings['additional_whatsapp_number'], 'واتساب ثانٍ', true);
    return '<div class="site-contact-options loan-contact">' . $html . '</div>';
}

function site_finance_months($count) {
    return $count >= 3 && $count <= 10 ? 'أشهر' : 'شهراً';
}

/** Mandatory on every page: what the service costs and on which terms. */
function site_finance_box($finance) {
    $row = static function ($key, $label, $value) {
        return '<div data-finance="' . $key . '"><dt>' . $label . '</dt><dd>' . $value . '</dd></div>';
    };
    // Cost data saved before 0.3.0 has neither of these.
    $minimum = !empty($finance['rate_is_minimum']);
    $rows = $row('apr', $minimum ? 'معدل النسبة السنوي (APR) في المثال أدناه' : 'أعلى معدل نسبة سنوي (APR) شاملاً الرسوم', '<bdi>' . site_finance_percent($finance['max_apr_bp']) . '</bdi>')
        . $row('rate', 'هامش المرابحة السنوي الثابت', $minimum
            ? 'يبدأ من <bdi>' . site_finance_percent($finance['rate_bp']) . '</bdi> ويتحدد حسب جهة التمويل والملف الائتماني'
            : 'حتى <bdi>' . site_finance_percent($finance['rate_bp']) . '</bdi>')
        . $row('term', 'مدة السداد', 'من ' . $finance['min_months'] . ' إلى ' . $finance['max_months'] . ' ' . site_finance_months($finance['max_months']))
        . $row('fees', 'الرسوم', $finance['fee_bp'] ? '<bdi>' . site_finance_percent($finance['fee_bp']) . '</bdi> من المبلغ' : 'لا توجد رسوم إضافية');
    if ($finance['amount_max']) {
        $rows .= $row('amount', 'المبلغ', 'من ' . site_finance_money($finance['amount_min']) . ' إلى ' . site_finance_money($finance['amount_max']) . ' ريال');
    }
    $example = 'مبلغ ' . site_finance_money($finance['example_amount']) . ' ريال لمدة ' . $finance['example_months'] . ' ' . site_finance_months($finance['example_months'])
        . ': تكلفة المرابحة ' . site_finance_money($finance['example_profit']) . ' ريال، والرسوم ' . site_finance_money($finance['example_fees'])
        . ' ريال، وإجمالي السداد ' . site_finance_money($finance['example_total']) . ' ريال، بقسط شهري تقريبي ' . site_finance_money($finance['example_installment'])
        . ' ريال. معدل النسبة السنوي في هذا المثال ' . site_finance_percent($finance['example_apr_bp']) . '.';
    $conditions = '';
    if (!empty($finance['conditions'])) {
        $conditions = '<div class="finance-example finance-conditions" data-finance="conditions"><h3>شروط الخدمة</h3><ul>'
            . implode('', array_map(static fn ($line) => '<li>' . site_escape($line) . '</li>', $finance['conditions'])) . '</ul></div>';
    }
    return '<section class="finance-box" data-finance-box id="terms" aria-labelledby="terms-title"><h2 id="terms-title">التكلفة والشروط</h2><dl>' . $rows . '</dl>' . $conditions
        . '<div class="finance-example" data-finance="example"><h3>مثال توضيحي</h3><p>' . site_escape($example) . '</p></div>'
        . '<p class="finance-disclaimer" data-finance="disclaimer">' . nl2br(site_escape($finance['disclaimer'])) . '</p></section>';
}

function site_finance_features($content) {
    $html = '';
    foreach ($content['features'] as $feature) {
        $html .= '<article class="feature-card"><h3>' . site_escape($feature[0]) . '</h3><p>' . site_escape($feature[1] ?? '') . '</p></article>';
    }
    return '<section class="features-section loan-section"><div class="loan-features">' . $html . '</div></section>';
}
function site_finance_steps($content) {
    $html = '';
    foreach (array_values($content['steps']) as $index => $step) {
        $html .= '<li><h3>الخطوة ' . ($index + 1) . '</h3><p>' . site_escape($step) . '</p></li>';
    }
    return '<section class="steps loan-section"><h2>خطوات الطلب</h2><ol class="steps__list">' . $html . '</ol></section>';
}
function site_finance_faq($content) {
    $html = '';
    foreach ($content['faq'] as $row) {
        $html .= '<details class="faq-item"><summary>' . site_escape($row[0]) . '</summary><p>' . site_escape($row[1] ?? '') . '</p></details>';
    }
    return '<section class="faq loan-section" id="faq"><h2>أسئلة شائعة</h2>' . $html . '</section>';
}
function site_finance_about($content) {
    return '<section class="about loan-section"><h2>عن ' . site_escape($content['service']) . '</h2><p>' . site_escape($content['about']) . '</p></section>';
}
function site_finance_services($settings) {
    return '<section class="pricing-section loan-section" id="services"><h2>خدماتنا</h2><div class="site-services">' . site_activity_cards($settings) . '</div></section>';
}
function site_finance_cities($settings) {
    $cities = $settings['all_cities'] ? ['جميع مدن السعودية'] : $settings['cities'];
    return '<ul class="loan-cities">' . implode('', array_map(static fn ($city) => '<li>' . site_escape($city) . '</li>', $cities)) . '</ul>';
}
function site_finance_footer($settings, $content) {
    $html = '<div class="loan-footer"><strong>' . site_escape($settings['client_name']) . '</strong><p>' . site_escape($content['cities']) . '</p>';
    foreach (['business_address' => 'العنوان', 'working_hours' => 'ساعات العمل', 'license_number' => 'رقم الترخيص'] as $key => $label) {
        if ($settings[$key] !== '') $html .= '<p>' . $label . ': ' . site_escape($settings[$key]) . '</p>';
    }
    return '<footer>' . $html . '<nav><a data-preview-group="index" href="index.php">الرئيسية</a><a data-preview-group="privacy" href="privacy.php">سياسة الخصوصية</a></nav></div></footer>';
}
function site_finance_privacy($settings) {
    return '<section class="loan-section loan-privacy"><h1>سياسة الخصوصية</h1><p>يستخدم الموقع جلسة ارتباط ويسجل عنوان الإنترنت ووقت الزيارة وأوقات النقر على أزرار الاتصال والواتساب والروابط لإعداد التقارير، دون نص الرسائل. تسجّل المراقبة المستقلة كل مشاهدة ومعلومات المتصفح ومضيف الإحالة ومعرّفات الإعلان الموجودة بالرابط إن وُجدت، لربط ضغطات التواصل بالمشاهدة ومراجعة التكرار.</p>'
        . '<p>لا يطلب الموقع مستندات أو بيانات مالية عبر صفحاته. للاستفسار عن بياناتك تواصل مع ' . site_escape($settings['client_name']) . '.</p></section>';
}

function site_render_finance($settings, $slug = 'index', $preview = false) {
    $privacy = $slug === 'privacy';
    $design = $settings['selected_design'];
    $finance = $settings['finance'];
    $content = site_content($settings, $privacy ? 'index' : $slug);
    $palette = site_finance_palette($design, $settings['colorpage']);
    $title = $privacy ? 'سياسة الخصوصية | ' . $settings['client_name'] : $content['title'];
    $description = $privacy ? 'سياسة الخصوصية وبيانات الزيارات والنقرات وطرق التواصل لدى ' . $settings['client_name'] . '.' : $content['meta_description'];

    $view = [
        'settings' => $settings, 'slug' => $slug, 'content' => $content, 'finance' => $finance,
        'contacts' => site_finance_contacts($settings, $content),
        'terms' => site_finance_box($finance),
    ];
    if ($privacy) {
        // The privacy page is the same for every design: identity, the text, the terms and the contacts.
        $main = '<main class="loan-page">' . site_finance_privacy($settings) . $view['terms'] . $view['contacts'] . '</main>';
    } else {
        $page = require __DIR__ . '/templates/' . $design . '/page.php';
        $main = $page($view);
    }
    $body = $main . site_finance_footer($settings, $content) . site_finance_contacts($settings, $content, true);

    $meta = '';
    foreach (['description' => $description, 'keywords' => $privacy ? '' : $content['keywords'], 'author' => $settings['client_name'],
        'robots' => $preview ? 'noindex, nofollow' : 'index, follow', 'google-site-verification' => $settings['verification']] as $name => $value) {
        if ($value !== '') $meta .= '<meta name="' . $name . '" content="' . site_escape($value) . '">';
    }
    foreach (['og:title' => $title, 'og:description' => $description, 'og:type' => 'website', 'og:locale' => 'ar_SA'] as $property => $value) {
        $meta .= '<meta property="' . $property . '" content="' . site_escape($value) . '">';
    }
    $schema = ['@context' => 'https://schema.org', '@type' => $privacy ? 'WebPage' : 'LocalBusiness', 'name' => $privacy ? $title : $settings['client_name'], 'description' => $description];
    if (!$privacy) $schema += ['telephone' => $settings['phone_number'], 'areaServed' => $settings['all_cities'] ? 'SA' : $settings['cities']];
    $icon = site_activity_asset($settings['activity_type'], $content['group_id'], true);
    $html = '<!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>' . site_escape($title) . '</title>' . $meta . '<meta name="theme-color" content="' . $palette['dark'] . '">'
        . '<link rel="icon" type="image/svg+xml" href="' . site_escape($icon) . '">'
        . '<link rel="stylesheet" href="assets/loan/base.css"><link rel="stylesheet" href="assets/loan/' . $design . '.css">'
        . '<style>:root{--primary:' . $palette['primary'] . ';--dark:' . $palette['dark'] . ';--soft:' . $palette['soft'] . '}</style>'
        . '<script type="application/ld+json">' . json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . '</script>'
        . '</head><body>' . $body . '</body></html>';

    $doc = new DOMDocument('1.0', 'UTF-8');
    $previous = libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
    $doc->encoding = 'UTF-8';
    $xp = new DOMXPath($doc);
    $root = $doc->documentElement;
    $root->setAttribute('data-design', $design);
    $root->setAttribute('data-color', $settings['colorpage']);
    $root->setAttribute('data-activity', $settings['activity_type']);
    $node = $doc->getElementsByTagName('body')->item(0);
    $node->setAttribute('data-content-group', $content['group_id']);
    if ($preview) $node->setAttribute('data-preview', 'true');
    if (!$preview && !empty($_SERVER['HTTP_HOST']) && preg_match('/^[a-zA-Z0-9.\-]+(?::\d+)?$/', $_SERVER['HTTP_HOST'])) {
        $directory = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/');
        $link = $doc->createElement('link');
        $link->setAttribute('rel', 'canonical');
        $link->setAttribute('href', (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . $directory . '/' . site_page_href($settings, $slug));
        $doc->getElementsByTagName('head')->item(0)->appendChild($link);
    }
    foreach (['assets/site.js', 'newdesign/tracking.js'] as $source) {
        $script = $doc->createElement('script');
        $script->setAttribute('src', $source);
        $script->setAttribute('defer', 'defer');
        $node->appendChild($script);
    }
    foreach (site_nodes($xp, '//processing-instruction()') as $instruction) $instruction->parentNode->removeChild($instruction);
    site_apply_page_dom($doc, $xp, $settings, $slug, $content);
    $node->setAttribute('data-report-design', $design);
    require_once __DIR__ . '/site-measurement.php';
    site_measurement_context($node, $settings, $slug);
    require_once __DIR__ . '/traffic.php';
    traffic_attach_view($node, $preview);
    $result = $doc->saveHTML();
    libxml_clear_errors();
    libxml_use_internal_errors($previous);
    return site_central_google_html($result, $preview, ['settings_loader' => static function () use ($settings) { return $settings; }]);
}
