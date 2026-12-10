<?php
/** A local message composer: no submission endpoint or persistent customer data. */
function site_request_fields($settings) {
    switch($settings['activity_type']) {
        case 'event_cooking': return ['المناسبة وعدد الضيوف','التاريخ ووقت التقديم','الأطباق المطلوبة والعدة والمكونات'];
        case 'used_furniture':
            return ($settings['activity_options']['ad_intent']??'buy')==='move'
                ? ['وصف القطع وعددها','حي الانطلاق والوصول دون عنوان تفصيلي','وقت النقل المقترح']
                : ['نوع القطع وعددها','حالة القطع التقريبية','وقت التواصل المناسب'];
        case 'custom_kitchens': return ['المقاسات التقريبية إن توفرت','الخامة أو نوع العمل المطلوب','موعد المعاينة المقترح'];
        case 'upholstery_curtains': return ['عدد القطع أو المقاسات التقريبية','الخامة أو نوع التجديد المطلوب','وقت التواصل المناسب'];
        case 'floor_polishing': return ['نوع الأرضية وحالتها','المساحة التقريبية بالمتر','موعد المعاينة المقترح'];
        case 'legal_services': return ['موضوع الاستفسار العام دون أسماء أو تفاصيل قضية','وقت التواصل المناسب'];
        default: return ['الفترة والمدة المطلوبة','المهام المطلوبة باختصار','موعد البدء المقترح'];
    }
}
function site_append_request_form($doc,$settings,$slug) {
    if($slug==='privacy' || (site_page_edit($settings,$slug)['sections']['request']??true)===false)return;
    $main=$doc->getElementsByTagName('main')->item(0);
    if(!$main)return;
    $services=site_services($settings);
    if(!$services)return;
    $html='<section class="site-request" id="request" dir="rtl" aria-labelledby="request-heading"><h2 id="request-heading">جهّز طلبك عبر واتساب</h2><p>اختر الخدمة والمدينة، ثم راجع الرسالة قبل فتح واتساب. الطلب استفسار أولي، ويُتفق على التوفر والمقابل مباشرة.</p>';
    if($settings['activity_type']==='legal_services')$html.='<p>اكتفِ بموضوع عام؛ لا تكتب أسماء الأطراف أو بيانات حساسة أو تفاصيل القضية هنا.</p>';
    $html.='<form class="site-request-form" autocomplete="off"><fieldset disabled><legend>تفاصيل الاستفسار</legend><div class="site-request-grid"><label>الخدمة<select name="service" required>';
    foreach($services as $id=>$label)$html.='<option value="'.site_escape($label).'"'.($id===$slug || ($slug==='index' && $id===array_key_first($services))?' selected':'').'>'.site_escape($label).'</option>';
    $html.='</select></label><label>المدينة';
    if($settings['all_cities'])$html.='<input name="city" required maxlength="80" placeholder="اكتب المدينة داخل السعودية">';
    else {
        $html.='<select name="city" required><option value="">اختر المدينة</option>';
        foreach($settings['cities'] as $city)$html.='<option>'.site_escape($city).'</option>';
        $html.='</select>';
    }
    $html.='</label>';
    foreach(site_request_fields($settings) as $i=>$label)$html.='<label>'.site_escape($label).' (اختياري)<input name="detail'.$i.'" data-request-label="'.site_escape($label).'" maxlength="200" autocomplete="off"></label>';
    $html.='</div><label>الرسالة للمراجعة<textarea name="message" rows="7" readonly aria-describedby="request-note"></textarea></label><p id="request-note">تُجهّز الرسالة داخل المتصفح دون حفظها. فتح واتساب لا يرسلها؛ راجعها وأرسلها بنفسك هناك.</p><div class="site-request-actions">';
    foreach(['phone_number2'=>'فتح واتساب الأساسي','additional_whatsapp_number'=>'فتح واتساب الثاني'] as $key=>$label) {
        if(empty($settings[$key]))continue;
        $html.='<a '.($key==='additional_whatsapp_number'?'data-secondary="whatsapp" ':'').'data-request-number="'.site_escape(site_phone($settings[$key],true)).'" role="link" tabindex="0" aria-disabled="true" target="_blank" rel="noopener noreferrer">'.$label.'</a>';
    }
    $html.='<button type="reset">مسح التفاصيل</button></div><p class="site-request-status" role="status" aria-live="polite"></p></fieldset><noscript>لتجهيز رسالة الطلب فعّل JavaScript، أو استخدم أزرار التواصل المباشر في الصفحة.</noscript></form></section>';
    site_page_append($main,site_fragment($doc,$html));
    $head=$doc->getElementsByTagName('head')->item(0);
    $css=$doc->createElement('link');$css->setAttribute('rel','stylesheet');$css->setAttribute('href','assets/request-form.css');$head->appendChild($css);
    $script=$doc->createElement('script');$script->setAttribute('src','assets/request-form.js');$script->setAttribute('defer','defer');$doc->getElementsByTagName('body')->item(0)->appendChild($script);
}
