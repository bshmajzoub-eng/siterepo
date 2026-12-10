<?php
/** Shared public report navigation; callers supply their existing filtered URLs. */
function report_navigation($current,$links=[]) {
    $items=[
        'clicks'=>['النقرات','view_clicks.php','<path d="m5 3 14 9-7 1-3 7-4-17Z"/><path d="m13 14 5 6"/>'],
        'visits'=>['الزيارات','visits.php','<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>'],
        'monitor'=>['المراقبة','traffic-monitor.php','<rect x="3" y="4" width="18" height="13" rx="3"/><path d="M8 21h8m-4-4v4M6 11h3l2-4 3 7 2-3h2"/>'],
        'print'=>['طباعة / PDF','print-report.php?report=combined','<path d="M7 8V3h10v5M7 17H4V9h16v8h-3"/><path d="M7 14h10v7H7zM16 11h1"/>'],
        'sitemap-view'=>['عرض الخريطة - Sitemap','admin-sitemap.php','<rect x="3" y="3" width="18" height="18" rx="3"/><path d="M3 9h18M9 9v12M6 6h.01M9 6h.01M12 13h6m-6 4h4"/>'],
    ];
    $html='<nav class="report-actions" aria-label="التقارير وخريطة الموقع">';
    foreach($items as $key=>[$label,$href,$shape]){
        $href=$links[$key]??$href;
        $extra=$key==='sitemap-view'?' aria-label="عرض الخريطة - Sitemap"':'';
        $html.='<a class="report-action" data-report-action="'.$key.'" href="'.site_escape($href).'"'.($current===$key?' aria-current="page"':'').$extra.'><span class="report-action-icon" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" focusable="false">'.$shape.'</svg></span><span class="report-action-label">'.site_escape($label).'</span></a>';
    }
    return $html.'</nav>';
}

function report_topbar() {
    return '<header class="report-topbar"><span class="report-brand-mark" aria-hidden="true">↗</span><strong>إحصائيات الموقع</strong></header>';
}

function report_identity($title,$settings) {
    $name=trim($settings['client_name']??'');$phone=trim($settings['phone_number']??'');
    return '<div class="report-identity"><h1>'.site_escape($title).'</h1><p class="report-customer"><span>'.site_escape($name!==''?$name:'اسم الزبون غير محدد').'</span>'.($phone!==''?' <span class="report-customer-separator" aria-hidden="true">·</span> <bdi dir="ltr">'.site_escape($phone).'</bdi>':'').'</p></div>';
}
