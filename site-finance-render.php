<?php
/**
 * One page per site, as on the owner's own loan and advance sites. templates/loan_*\/page.php returns the title, the
 * descriptions and the body of its design; this file puts the shared head, the scripts and the visit tracking around it.
 */
require_once __DIR__ . '/site-render.php';

/** Only the brand symbols of the card design, from the same icon font its original uses. */
function site_finance_fa($name) {
    return '<i class="fa fa-' . $name . '" aria-hidden="true"></i>';
}
function site_finance_cities($settings) {
    return $settings['all_cities'] ? ['جميع مدن السعودية'] : $settings['cities'];
}
function site_finance_whatsapp($settings, $text = '') {
    return 'https://wa.me/' . site_phone($settings['phone_number2'], true) . ($text === '' ? '' : '?text=' . rawurlencode($text));
}

function site_finance_privacy($settings) {
    return '<main class="loan-privacy"><h1>سياسة الخصوصية</h1><p>يستخدم الموقع جلسة ارتباط ويسجل عنوان الإنترنت ووقت الزيارة وأوقات النقر على أزرار الاتصال والواتساب والروابط لإعداد التقارير، دون نص الرسائل. تسجّل المراقبة المستقلة كل مشاهدة ومعلومات المتصفح ومضيف الإحالة ومعرّفات الإعلان الموجودة بالرابط إن وُجدت، لربط ضغطات التواصل بالمشاهدة ومراجعة التكرار.</p>'
        . '<p>لا يطلب الموقع مستندات أو بيانات مالية عبر صفحاته. للاستفسار عن بياناتك تواصل مع ' . site_escape($settings['client_name']) . '.</p><p><a href="index.php">الرئيسية</a></p></main>';
}

function site_render_finance($settings, $slug = 'index', $preview = false) {
    $privacy = $slug === 'privacy';
    $design = $settings['selected_design'];
    $palette = site_finance_palette($design, $settings['colorpage']);
    if ($privacy) {
        $page = ['title' => 'سياسة الخصوصية | ' . $settings['client_name'], 'keywords' => '', 'body' => site_finance_privacy($settings),
            'description' => 'سياسة الخصوصية وبيانات الزيارات والنقرات وطرق التواصل لدى ' . $settings['client_name'] . '.'];
    } else {
        $template = require __DIR__ . '/templates/' . $design . '/page.php';
        $page = $template($settings, $settings['finance']);
    }

    $meta = '';
    foreach (['description' => $page['description'], 'keywords' => $page['keywords'], 'author' => $settings['client_name'],
        'robots' => $preview ? 'noindex, nofollow' : 'index, follow', 'google-site-verification' => $settings['verification']] as $name => $value) {
        if ($value !== '') $meta .= '<meta name="' . $name . '" content="' . site_escape($value) . '">';
    }
    foreach (['og:title' => $page['title'], 'og:description' => $page['description'], 'og:type' => 'website', 'og:locale' => 'ar_SA'] as $property => $value) {
        $meta .= '<meta property="' . $property . '" content="' . site_escape($value) . '">';
    }
    $schema = ['@context' => 'https://schema.org', '@type' => $privacy ? 'WebPage' : 'LocalBusiness', 'name' => $privacy ? $page['title'] : $settings['client_name'], 'description' => $page['description']];
    if (!$privacy) $schema += ['telephone' => $settings['phone_number'], 'areaServed' => $settings['all_cities'] ? 'SA' : $settings['cities']];
    $html = '<!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>' . site_escape($page['title']) . '</title>' . $meta . '<meta name="theme-color" content="' . $palette['dark'] . '">'
        . '<link rel="icon" type="image/svg+xml" href="' . site_escape(site_activity_asset($settings['activity_type'], $settings['primary_group'], true)) . '">'
        . '<link rel="stylesheet" href="assets/loan/' . ($privacy ? 'privacy' : $design) . '.css">'
        . '<style>:root{--primary:' . $palette['primary'] . ';--dark:' . $palette['dark'] . ';--soft:' . $palette['soft'] . '}</style>'
        . '<script type="application/ld+json">' . json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . '</script>'
        . '</head><body>' . $page['body'] . '</body></html>';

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
    $node->setAttribute('data-content-group', $settings['primary_group']);
    if ($preview) $node->setAttribute('data-preview', 'true');
    if (!$preview && !empty($_SERVER['HTTP_HOST']) && preg_match('/^[a-zA-Z0-9.\-]+(?::\d+)?$/', $_SERVER['HTTP_HOST'])) {
        $directory = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/');
        $link = $doc->createElement('link');
        $link->setAttribute('rel', 'canonical');
        $link->setAttribute('href', (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . $directory . '/' . ($privacy ? 'privacy.php' : ''));
        $doc->getElementsByTagName('head')->item(0)->appendChild($link);
    }
    foreach (['assets/site.js', 'newdesign/tracking.js'] as $source) {
        $script = $doc->createElement('script');
        $script->setAttribute('src', $source);
        $script->setAttribute('defer', 'defer');
        $node->appendChild($script);
    }
    foreach (site_nodes($xp, '//processing-instruction()') as $instruction) $instruction->parentNode->removeChild($instruction);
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
