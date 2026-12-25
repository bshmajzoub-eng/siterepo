<?php
require_once __DIR__ . '/site-activity-assets.php';

function site_activity_cards($settings) {
    $html='';
    foreach (site_services($settings) as $groupId=>$label) {
        $html.='<a class="site-service-card activity-service-card" data-preview-group="'.site_escape($groupId).'" href="'.site_escape(site_page_href($settings,$groupId)).'">'
            .'<img src="'.site_escape(site_activity_asset($settings['activity_type'],$groupId,true)).'" width="36" height="36" alt="" loading="lazy"><span>'.site_escape($label).'</span></a>';
    }
    return $html;
}
function site_activity_faq_html($content) {
    $html='<h2 class="section-title">أسئلة عن '.site_escape($content['service']).'</h2>';
    foreach($content['faq'] as [$question,$answer]) $html.='<details class="faq-item faq__item"><summary class="faq-question">'.site_escape($question).'</summary><div class="faq-answer"><p>'.site_escape($answer).'</p></div></details>';
    return $html;
}
function site_activity_steps_html($content) {
    $html='<h2 class="section-title">خطوات الطلب</h2><ol class="activity-steps">';
    foreach($content['steps'] as $step) $html.='<li>'.site_escape($step).'</li>';
    return $html.'</ol>';
}
function site_activity_details_html($settings) {
    $html='<dl class="activity-specifications">';
    $activity=site_activity_definition($settings['activity_type']);
    foreach ($settings['activity_options'] as $key=>$value) {
        if ($value==='' || !isset($activity['options'][$key])) continue;
        $option=$activity['options'][$key];
        $html.='<dt>'.site_escape($option['label']).'</dt><dd>'.site_escape($option['choices'][$value]??$value).'</dd>';
    }
    return $html.'</dl>';
}
function site_activity_footer_html($settings,$content) {
    $html='<div class="site-footer-details"><strong>'.site_escape($settings['client_name']).'</strong><p>'.site_escape($content['service']).'</p><p>'.site_escape($content['cities']).'</p>';
    foreach(['business_address'=>'العنوان','working_hours'=>'ساعات العمل','license_number'=>'رقم الترخيص'] as $key=>$label) {
        if($settings[$key]!=='') $html.='<p>'.$label.': '.site_escape($settings[$key]).'</p>';
    }
    return $html.site_contact_html($settings).'<a data-preview-group="privacy" href="privacy.php">سياسة الخصوصية</a> · <a data-preview-group="index" href="index.php">الرئيسية</a></div>';
}

/** Use the existing template shells and their visual hierarchy, with explicit content slots. */
function site_render_activity($settings,$slug='index',$preview=false) {
    if(site_finance_is_design($settings['selected_design'])) {
        require_once __DIR__.'/site-finance-render.php';
        return site_render_finance($settings,$slug,$preview);
    }
    $content=site_content($settings,$slug==='privacy'?'index':$slug);
    $design=in_array($settings['selected_design'],['newdesign','khadimat2','khadimat3'],true)?$settings['selected_design']:'legacy';
    $template=file_get_contents(__DIR__.'/templates/'.$design.'/index.html');
    $template=strtr($template,array_map('site_escape',[
        '{{client_name}}'=>$settings['client_name'],'{{phone_number}}'=>$settings['phone_number'],
        '{{phone_number2}}'=>site_phone($settings['phone_number2'],true),'{{target_cities}}'=>$content['cities'],
        '{{verification}}'=>$settings['verification'],'{{address}}'=>$content['headline'],
        '{{about}}'=>$content['about'],'{{meta_name}}'=>$content['keywords'],
    ]));
    $doc=new DOMDocument('1.0','UTF-8'); $previous=libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="UTF-8">'.$template,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);
    $doc->encoding='UTF-8'; $xp=new DOMXPath($doc);
    $body=$doc->getElementsByTagName('body')->item(0);
    $main=$doc->getElementsByTagName('main')->item(0);
    $head=$doc->getElementsByTagName('head')->item(0);
    $doc->documentElement->setAttribute('data-design',$design);
    $doc->documentElement->setAttribute('data-activity',$settings['activity_type']);
    $doc->documentElement->removeAttribute('data-hourly');
    $body->setAttribute('data-content-group',$content['group_id']);
    $body->setAttribute('data-content-variant',(string)$content['content_variant']);
    if($preview) $body->setAttribute('data-preview','true');
    $body->removeAttribute('data-phone'); $body->removeAttribute('data-msg');
    site_remove($xp,'//script | //comment() | //meta[not(@charset) and not(@name="viewport") and not(@name="theme-color")] | //link[@rel="canonical" or @rel="icon"]');
    site_remove($xp,'//*['.site_class('testimonials-section').' or '.site_class('stats-section').' or '.site_class('stats').' or '.site_class('social-proof').']');
    $title=$slug==='privacy'?'سياسة الخصوصية | '.$settings['client_name']:$content['title'];
    $description=$slug==='privacy'?'سياسة الخصوصية وبيانات الزيارات والنقرات وطرق التواصل لدى '.$settings['client_name'].'.':$content['meta_description'];
    site_text($xp,'//title',$title);
    foreach(['description'=>$description,'keywords'=>$slug==='privacy'?'':$content['keywords'],'author'=>$settings['client_name'],'robots'=>$preview?'noindex, nofollow':'index, follow','google-site-verification'=>$settings['verification']] as $name=>$value) {
        if($value==='') continue;
        $meta=$doc->createElement('meta'); $meta->setAttribute('name',$name);$meta->setAttribute('content',$value);$head->appendChild($meta);
    }
    foreach(['og:title'=>$title,'og:description'=>$description,'og:type'=>'website','og:locale'=>'ar_SA'] as $property=>$value) {
        $meta=$doc->createElement('meta');$meta->setAttribute('property',$property);$meta->setAttribute('content',$value);$head->appendChild($meta);
    }
    $schema=['@context'=>'https://schema.org','@type'=>'LocalBusiness','name'=>$settings['client_name'],
        'description'=>$content['meta_description'],'telephone'=>$settings['phone_number'],'areaServed'=>$settings['all_cities']?'SA':$settings['cities']];
    if($slug!=='privacy') {
        $schema['makesOffer']=['@type'=>'Offer','itemOffered'=>['@type'=>'Service','name'=>$content['service'],'serviceType'=>$content['service']]];
        $schema['hasOfferCatalog']=['@type'=>'OfferCatalog','name'=>'الخدمات المختارة','itemListElement'=>[]];
        foreach(site_services($settings) as $group=>$label) $schema['hasOfferCatalog']['itemListElement'][]=['@type'=>'Offer','itemOffered'=>['@type'=>'Service','name'=>$label]];
    } else {
        $schema=['@context'=>'https://schema.org','@type'=>'WebPage','name'=>$title,'description'=>$description,
            'publisher'=>['@type'=>'Organization','name'=>$settings['client_name']]];
    }
    $script=$doc->createElement('script');$script->setAttribute('type','application/ld+json');
    $script->appendChild($doc->createTextNode(json_encode($schema,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)));$head->appendChild($script);
    if(!$preview && !empty($_SERVER['HTTP_HOST']) && preg_match('/^[a-zA-Z0-9.\-]+(?::\d+)?$/',$_SERVER['HTTP_HOST'])) {
        $directory=rtrim(str_replace('\\','/',dirname($_SERVER['SCRIPT_NAME']??'/index.php')),'/');
        $url=(!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off'?'https://':'http://').$_SERVER['HTTP_HOST'].$directory.'/'.site_page_href($settings,$slug);
        $link=$doc->createElement('link');$link->setAttribute('rel','canonical');$link->setAttribute('href',$url);$head->appendChild($link);
    }
    foreach(['assets/site.css','assets/responsive-fixes.css','assets/activity-site.css'] as $source) {
        $css=$doc->createElement('link');$css->setAttribute('rel','stylesheet');$css->setAttribute('href',$source);$head->appendChild($css);
    }
    $groupId=$content['group_id'];
    if($settings['activity_type']==='event_cooking') {
        $css=$doc->createElement('link');$css->setAttribute('rel','stylesheet');$css->setAttribute('href','assets/event-cooking.css');$head->appendChild($css);
    }
    $art=site_activity_asset($settings['activity_type'],$groupId);
    $icon=site_activity_asset($settings['activity_type'],$groupId,true);
    $favicon=$doc->createElement('link');$favicon->setAttribute('rel','icon');$favicon->setAttribute('type','image/svg+xml');$favicon->setAttribute('href',$icon);$head->appendChild($favicon);
    $cards=site_activity_cards($settings);
    $features=array_merge($content['features'],[
        ['مراجعة التفاصيل','حدّد ما تحتاجه وراجع نطاق الطلب والمقابل قبل الاتفاق.'],
        ['التواصل المباشر','تواصل على '.$settings['phone_number'].' لمناقشة طلبك.'],
        ['قبل تأكيد الموعد','استفسر عن التوفر والترتيبات اللازمة قبل اعتماد أي موعد.'],
    ]);
    // Hero and brand slots shared by the four established designs.
    site_text($xp,'//*[@data-var="officeName"] | //*['.site_class('logo-title').' or '.site_class('footer-logo-title').']',$settings['client_name']);
    site_text($xp,'//*[@data-var="phone" or @data-var="phoneDisplay"] | //*['.site_class('call-number').']',$settings['phone_number']);
    site_text($xp,'//h1 | //*['.site_class('hero__title').']',$content['headline']);
    if(!$xp->query('//h1')->length) {
        $old=$xp->query('//*['.site_class('hero__title').']')->item(0);
        $h=$doc->createElement('h1');$h->setAttribute('class','hero__title');$h->textContent=$content['headline'];$old->parentNode->replaceChild($h,$old);
    }
    site_text($xp,'//*['.site_class('hero__subtitle').' or '.site_class('intro__desc').' or '.site_class('hero__tagline').' or '.site_class('hero-desc').']',$content['lead']);
    site_text($xp,'//*['.site_class('brand__sub').' or '.site_class('logo-subtitle').' or '.site_class('footer-logo-subtitle').']',$content['service']);
    site_text($xp,'//*['.site_class('logo__text').']','تواصل واضح وطلب محدد');
    site_text($xp,'//div['.site_class('hero-content').']/h2',$content['name']);
    site_text($xp,'//*['.site_class('urgency-bar').']/span[1]','خدماتنا');
    site_text($xp,'//*['.site_class('urgency-bar').']/span[2]',$content['service']);
    site_text($xp,'//*['.site_class('feature-text').']','للتواصل والاستفسار');
    foreach(site_nodes($xp,'//ul['.site_class('trust').']//span') as $index=>$span) $span->textContent=['نطاق واضح','تفاصيل الطلب','تواصل مباشر'][$index%3];
    foreach(site_nodes($xp,'//img') as $image) {
        if(strpos($image->getAttribute('src'),'menu-icon')!==false) continue;
        $image->setAttribute('src',$art);$image->setAttribute('alt',($settings['activity_type']==='event_cooking'?'صورة مولّدة توضيحية لـ':'رسم توضيحي لـ').$content['service']);
        $image->setAttribute('width','640');$image->setAttribute('height','480');$image->removeAttribute('srcset');
    }
    foreach(site_nodes($xp,'//*['.site_class('logo__mark').'] | //*['.site_class('banner-icon-wrapper').']') as $mark) {
        $image=$doc->createElement('img');$image->setAttribute('src',$icon);$image->setAttribute('alt','');$image->setAttribute('width','64');$image->setAttribute('height','64');$image->setAttribute('class',$mark->getAttribute('class').' activity-mark');
        $mark->parentNode->replaceChild($image,$mark);
    }
    foreach(site_nodes($xp,'//*['.site_class('feature-item').' or '.site_class('feature-card').' or '.site_class('perk').']') as $index=>$card) {
        $feature=$features[$index%count($features)];site_text($xp,'.//h3',$feature[0],$card);site_text($xp,'.//p',$feature[1],$card);
        foreach(site_nodes($xp,'.//*['.site_class('feature-icon').' or '.site_class('perk__icon').']',$card) as $badge) {
            while($badge->firstChild)$badge->removeChild($badge->firstChild);
            $image=$doc->createElement('img');$image->setAttribute('src',$icon);$image->setAttribute('alt','');$image->setAttribute('width','36');$image->setAttribute('height','36');$badge->appendChild($image);
        }
    }
    foreach(site_nodes($xp,'//*['.site_class('step-card').'] | //ol['.site_class('steps__list').']/li') as $index=>$step) {
        site_text($xp,'.//h3','الخطوة '.($index+1),$step);site_text($xp,'.//p',$content['steps'][$index%3],$step);
    }
    site_text($xp,'//section['.site_class('how-it-works-section').']/p','راجع الخطوات المناسبة لطلبك قبل الاتفاق.');
    site_text($xp,'//*['.site_class('banner-text-box').']/p',$content['detail']);
    site_text($xp,'//*['.site_class('final-cta-title').'] | //section['.site_class('final').']/h2','تواصل بشأن '.$content['service']);
    site_text($xp,'//*['.site_class('final-cta-desc').'] | //section['.site_class('final').']/p',$content['lead']);
    site_text($xp,'//*['.site_class('fab-text').' or '.site_class('fab-label').']','للتواصل والاستفسار');
    // Rewrite content-bearing regions in place; no inherited domestic prose survives.
    $about='<h2 class="section-title">'.site_escape($content['service']).'</h2><p>'.site_escape($content['about']).'</p>'.site_activity_details_html($settings);
    site_replace_inner($doc,$xp,'//section['.site_class('about').'] | //*['.site_class('seo-content-card').']',$about);
    site_replace_inner($doc,$xp,'//*['.site_class('services__body').']','<h2 class="section-title">تفاصيل '.site_escape($content['service']).'</h2><p>'.site_escape($content['tasks']).'</p>'.site_activity_details_html($settings));
    site_replace_inner($doc,$xp,'//*['.site_class('more__chips').']',$cards);
    site_replace_inner($doc,$xp,'//section['.site_class('pricing-section').']','<h2 class="section-title">الخدمات المختارة</h2><div class="site-services">'.$cards.'</div>');
    site_replace_inner($doc,$xp,'//section['.site_class('seo-section').']','<h2 class="section-title">المدن والتواصل</h2><p>'.site_escape($content['cities']).'</p>'.site_contact_html($settings));
    site_replace_inner($doc,$xp,'//section['.site_class('faq').' or '.site_class('faq-section').']',site_activity_faq_html($content));
    if(in_array($design,['newdesign','legacy'],true)) {
        $html='<h2 class="main-title">'.site_escape($content['service']).'</h2><p>'.site_escape($content['about']).'</p>'.site_activity_details_html($settings).'<div class="site-services hub-grid">'.$cards.'</div>'.site_contact_html($settings);
        site_replace_inner($doc,$xp,'//section['.site_class('main-card').']',$html);
        $extra='<section class="main-card activity-information">'.site_activity_steps_html($content).'</section><section class="main-card activity-information" id="faq">'.site_activity_faq_html($content).'</section>';
        if($design==='newdesign') {
            $featureHtml='<section class="main-card activity-information"><h2>تفاصيل الطلب</h2><div class="activity-features">';
            foreach($content['features'] as [$name,$detail])$featureHtml.='<article><h3>'.site_escape($name).'</h3><p>'.site_escape($detail).'</p></article>';
            $extra=$featureHtml.'</div></section>'.$extra;
        }
        $footer=$doc->getElementsByTagName('footer')->item(0);
        $main->insertBefore(site_fragment($doc,$extra),$footer);
    }
    // Contact cards retain their original shapes and icons; all claims are explicit neutral labels.
    site_text($xp,'//*['.site_class('contact-title').']','تواصل بشأن '.$content['service']);
    site_text($xp,'//*['.site_class('contact-subtitle').']','حدّد طلبك وراجع التفاصيل قبل الاتفاق.');
    site_text($xp,'//*['.site_class('contact-card__sub').']','لمراجعة تفاصيل الطلب');
    site_text($xp,'//*['.site_class('contact-card--call').']//*['.site_class('contact-card__label').']','اتصل بنا');
    site_text($xp,'//*['.site_class('contact-card--wa').']//*['.site_class('contact-card__label').']','تواصل عبر واتساب');
    site_text($xp,'//*['.site_class('btn-text').']','تواصل معنا');
    site_text($xp,'//*['.site_class('btn__text').']/small','لمراجعة الطلب');
    $footer=$doc->getElementsByTagName('footer')->item(0);
    while($footer->firstChild)$footer->removeChild($footer->firstChild);
    $footer->appendChild(site_fragment($doc,site_activity_footer_html($settings,$content)));
    // Navigation only contains enabled groups, including a single-group site.
    $menu=$xp->query('//nav[@id="menu"]')->item(0);
    if($menu) { while($menu->firstChild)$menu->removeChild($menu->firstChild);$menu->appendChild(site_fragment($doc,'<a data-preview-group="index" href="index.php">الرئيسية</a>'.$cards)); }
    foreach(site_nodes($xp,'//a[contains(@href,".php")]') as $a) {
        $route=basename((string)parse_url($a->getAttribute('href'),PHP_URL_PATH),'.php');
        if(preg_match('/^(khadimat|amilat|shghalat|tabakhat)-(month|hour)$/',$route))$a->parentNode->removeChild($a);
    }
    foreach(site_nodes($xp,'//a[starts-with(@href,"tel:")]') as $a) {
        $a->setAttribute('href','tel:'.site_phone($settings['phone_number']));$a->setAttribute('aria-label','اتصال '.$settings['phone_number']);
        if(!$a->hasAttribute('data-secondary') && strpos($a->parentNode->getAttribute('class'),'site-contact-options')===false) site_activity_contact_label($doc,$a,'اتصل الآن');
    }
    foreach(site_nodes($xp,'//a[contains(@href,"wa.me/")]') as $a) {
        $number=$a->getAttribute('data-secondary')==='whatsapp'?$settings['additional_whatsapp_number']:$settings['phone_number2'];
        $message='السلام عليكم، أود الاستفسار عن '.$content['service'].' في '.$content['cities'].'.';
        $a->setAttribute('href','https://wa.me/'.site_phone($number,true).'?text='.rawurlencode($message));$a->setAttribute('aria-label','واتساب');$a->setAttribute('rel','noopener');
        if(!$a->hasAttribute('data-secondary') && strpos($a->parentNode->getAttribute('class'),'site-contact-options')===false)site_activity_contact_label($doc,$a,'تواصل عبر واتساب');
    }
    // Re-apply independent additional call numbers after normalising template links.
    foreach(site_nodes($xp,'//a[@data-secondary="call"]') as $a)$a->setAttribute('href','tel:'.site_phone($settings['additional_phone_number']));
    if($slug==='privacy') {
        while($main->firstChild)$main->removeChild($main->firstChild);
        $main->appendChild(site_fragment($doc,'<section class="site-overview"><h1>سياسة الخصوصية</h1><p>يستخدم الموقع جلسة ارتباط ويسجل عنوان الإنترنت ووقت الزيارة وأوقات النقر على أزرار الاتصال والواتساب لإعداد التقارير. قد تتضمن السجلات صفحة الخدمة ومكان الزر والتصميم المستخدم، دون نص رسالة الطلب. تسجّل المراقبة المستقلة كل مشاهدة ومعلومات المتصفح ومضيف الإحالة ومعرّفات الإعلان الموجودة بالرابط إن وُجدت، لربط ضغطات التواصل بالمشاهدة ومراجعة التكرار. هذه مؤشرات محلية وليست إثباتاً لتكلفة إعلانية أو احتيال. تُشارك بيانات طلبك عبر وسيلة التواصل التي تختارها للرد على استفسارك.</p><p>لا تُرسل مستندات أو بيانات حساسة في نموذج عام. للاستفسار تواصل مع '.site_escape($settings['client_name']).'.</p>'.site_contact_html($settings).'<a data-preview-group="index" href="index.php">الرئيسية</a></section>'));
        // Headers for this page carry identity, not a duplicate service H1.
        foreach(site_nodes($xp,'//header//h1') as $old){$p=$doc->createElement('p');$p->setAttribute('class',$old->getAttribute('class'));$p->textContent=$settings['client_name'];$old->parentNode->replaceChild($p,$old);}
    }
    foreach(site_nodes($xp,'//a[@href="#"]') as $a)$a->setAttribute('href','index.php');
    foreach(site_nodes($xp,'//*[@data-hourly-only]') as $node)$node->removeAttribute('data-hourly-only');
    foreach(site_nodes($xp,'//*[@title or @aria-label]') as $node)foreach(['title','aria-label'] as $attribute) {
        if($node->hasAttribute($attribute) && preg_match('/خادم|شغال|عامل|تأجير|خصم/u',$node->getAttribute($attribute)))$node->setAttribute($attribute,'التواصل والاستفسار');
    }
    $colors=['purple'=>'#785498','blue'=>'#3f6d9d','green'=>'#49815a','red'=>'#aa4545','pink'=>'#ad6585'];
    if(isset($colors[$settings['colorpage']])){$style=$doc->createElement('style');$style->textContent='.site-contact-options a:not(.is-whatsapp),.cta-button,.hero-call,.btn--call,.btn-hero-call{background:'.$colors[$settings['colorpage']].'!important;}';$head->appendChild($style);}
    foreach(['assets/site.js','newdesign/tracking.js'] as $source){$script=$doc->createElement('script');$script->setAttribute('src',$source);$script->setAttribute('defer','defer');$body->appendChild($script);}
    foreach(site_nodes($xp,'//processing-instruction()') as $instruction)$instruction->parentNode->removeChild($instruction);
    site_short_rewrite_html($doc,$xp,$settings);
    site_apply_page_dom($doc,$xp,$settings,$slug,$content);
    require_once __DIR__.'/site-cooking-gallery.php';
    site_apply_cooking_gallery($doc,$xp,$settings,$slug,$content);
    site_append_request_form($doc,$settings,$slug);
    $body->setAttribute('data-report-design',$settings['selected_design']);
    require_once __DIR__.'/site-measurement.php';
    site_measurement_context($body,$settings,$slug);
    require_once __DIR__.'/traffic.php';
    traffic_attach_view($body,$preview);
    $result=$doc->saveHTML();libxml_clear_errors();libxml_use_internal_errors($previous);return site_central_google_html($result,$preview,['settings_loader'=>static function()use($settings){return $settings;}]);
}

/** Keep decorative SVG/i children while replacing inherited text and labels. */
function site_activity_contact_label($doc,$anchor,$label) {
    if(preg_match('/floating-btn|fab--|fab-circle|dock__btn/',$anchor->getAttribute('class'))) {
        $label=strpos($anchor->getAttribute('href'),'wa.me/')!==false?'واتساب':'اتصال';
    }
    $xp=new DOMXPath($doc);$assigned=false;
    foreach(site_nodes($xp,'.//text()[not(ancestor::svg) and not(ancestor::i)]',$anchor) as $text) {
        $value=trim($text->nodeValue);
        if($value==='' || preg_match('/^\+?[\d\s]+$/',$value))continue;
        $text->nodeValue=$assigned?'':$label.' ';$assigned=true;
    }
}
