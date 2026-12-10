<?php
require_once __DIR__ . '/site-content.php';
require_once __DIR__ . '/site-page-render.php';
require_once __DIR__ . '/site-request-form.php';
require_once __DIR__ . '/site-central-google.php';
function site_class($name) { return "contains(concat(' ',normalize-space(@class),' '),' " . $name . " ')"; }
function site_nodes($xp, $query, $context = null) { return iterator_to_array($xp->query($query, $context)); }
function site_remove($xp, $query) { foreach (site_nodes($xp,$query) as $node) if ($node->parentNode) $node->parentNode->removeChild($node); }
function site_text($xp, $query, $text, $context = null) { foreach (site_nodes($xp,$query,$context) as $node) $node->textContent = $text; }
function site_fragment($doc, $html) {
    $fragment = $doc->createDocumentFragment();
    $temporary = new DOMDocument('1.0','UTF-8');
    $temporary->loadHTML('<?xml encoding="UTF-8"><html><body><div id="fragment-root">'.$html.'</div></body></html>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
    $wrapper = $temporary->getElementById('fragment-root');
    foreach (iterator_to_array($wrapper->childNodes) as $node) $fragment->appendChild($doc->importNode($node,true));
    return $fragment;
}
function site_replace_inner($doc, $xp, $query, $html) {
    foreach (site_nodes($xp,$query) as $node) { while ($node->firstChild) $node->removeChild($node->firstChild); $node->appendChild(site_fragment($doc,$html)); }
}
function site_service_links($settings, $class = 'site-service-card') {
    $html = '';
    foreach (site_services($settings) as $slug=>$label) $html .= '<a class="'.site_escape($class).'" data-preview-group="'.site_escape($slug).'" href="'.site_escape(site_page_href($settings,$slug)).'">'.site_escape($label).'</a>';
    return $html;
}
function site_contact_html($settings) {
    $html = '<div class="site-contact-options"><a href="tel:'.site_phone($settings['phone_number']).'">اتصال <bdi>'.site_escape($settings['phone_number']).'</bdi></a>';
    $html .= '<a class="is-whatsapp" href="https://wa.me/'.site_phone($settings['phone_number2'],true).'" target="_blank" rel="noopener">واتساب الأساسي</a>';
    if ($settings['additional_phone_number']) $html .= '<a data-secondary="call" href="tel:'.site_phone($settings['additional_phone_number']).'">اتصال ثانٍ <bdi>'.site_escape($settings['additional_phone_number']).'</bdi></a>';
    if ($settings['additional_whatsapp_number']) $html .= '<a class="is-whatsapp" data-secondary="whatsapp" href="https://wa.me/'.site_phone($settings['additional_whatsapp_number'],true).'" target="_blank" rel="noopener">واتساب ثانٍ <bdi>'.site_escape($settings['additional_whatsapp_number']).'</bdi></a>';
    return $html . '</div>';
}
function site_render($settings, $slug = 'index', $preview = false) {
    if (($settings['activity_type'] ?? 'domestic_services') !== 'domestic_services') {
        require_once __DIR__ . '/site-activity-render.php';
        return site_render_activity($settings,$slug,$preview);
    }
    $content = site_content($settings,$slug);
    $design = in_array($settings['selected_design'], ['newdesign','khadimat2','khadimat3'],true) ? $settings['selected_design'] : 'legacy';
    $file = __DIR__.'/templates/'.$design.'/'.$slug.'.html';
    if (!is_file($file)) $file = __DIR__.'/templates/'.$design.'/index.html';
    $html = file_get_contents($file);
    $originals = ['{{client_name}}'=>$settings['client_name'],'{{phone_number}}'=>$settings['phone_number'],'{{phone_number2}}'=>site_phone($settings['phone_number2'],true),'{{target_cities}}'=>$content['cities'],'{{verification}}'=>$settings['verification'],'{{address}}'=>$content['headline'],'{{about}}'=>$content['about'],'{{meta_name}}'=>$content['keywords']];
    $html = strtr($html, array_map('site_escape',$originals));
    $doc = new DOMDocument('1.0','UTF-8');
    $previous = libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
    $doc->encoding = 'UTF-8';
    $xp = new DOMXPath($doc);
    $serviceNodes = "//*[".site_class('hero__title')." or ".site_class('intro__title')."] | //div[".site_class('hero-content')."]//h1";
    $oldBrands = ['راحة بلس للخدمات المنزلية'=>$settings['client_name'],'راحة بلس'=>$settings['client_name'],'نسمة البيت'=>$settings['client_name'],'سميرة'=>$settings['client_name'],'الرياض'=>$content['cities'],'0544 160 823'=>$settings['phone_number'],'0544160823'=>$settings['phone_number'],'0576216821'=>$settings['phone_number'],'0500000000'=>$settings['phone_number']];
    foreach (site_nodes($xp,'//body//text()[not(ancestor::script) and not(ancestor::style)]') as $text) {
        $value = strtr($text->nodeValue,$oldBrands);
        $value = preg_replace('/بالشهر\s*(?:و\s*بالساعة|والساعة)|بالشهر|بالساعة|بالساعه/u', $content['period'], $value);
        if ($settings['service_kind'] === 'cooking') $value = preg_replace('/خادمات|شغالات|عاملات(?:\s+منزلية)?|خادمة|شغالة|عاملة(?:\s+منزلية)?/u', 'طباخات', $value);
        elseif ($settings['worker_label'] !== 'all') {
            $label = ['khadimat'=>'خادمات','shghalat'=>'شغالات','amilat'=>'عاملات'][$settings['worker_label']];
            $value = preg_replace('/خادمات|شغالات|عاملات(?:\s+منزلية)?/u', $label, $value);
        }
        $value = preg_replace('/صوماليات|حبشيات|إثيوبيات|اثيوبيات|إثيوبية|اثيوبيه/u', $settings['nationality'] === 'african' ? 'أفريقيات' : 'حسب التوفر', $value);
        $text->nodeValue = $value;
    }
    foreach (site_nodes($xp,'//*[@aria-label or @title or @alt]') as $node) foreach (['aria-label','title','alt'] as $attribute) if ($node->hasAttribute($attribute)) $node->setAttribute($attribute,strtr($node->getAttribute($attribute),$oldBrands));
    site_remove($xp,'//script | //meta[@name="description" or @name="keywords" or @name="author" or @name="google-site-verification" or starts-with(@property,"og:") or starts-with(@name,"twitter:")] | //link[@rel="canonical"]');
    site_text($xp,'//title',$settings['client_name'].' - '.($slug === 'privacy' ? 'سياسة الخصوصية' : $content['title']));
    $head = $doc->getElementsByTagName('head')->item(0);
    foreach (['description'=>$content['lead'],'keywords'=>$content['keywords'],'author'=>$settings['client_name'],'google-site-verification'=>$settings['verification']] as $name=>$value) { $meta = $doc->createElement('meta'); $meta->setAttribute('name',$name); $meta->setAttribute('content',$value); $head->appendChild($meta); }
    foreach (['og:title'=>$settings['client_name'].' - '.$content['title'],'og:description'=>$content['lead'],'og:type'=>'website','og:locale'=>'ar_SA'] as $name=>$value) { $meta = $doc->createElement('meta'); $meta->setAttribute('property',$name); $meta->setAttribute('content',$value); $head->appendChild($meta); }
    $schema = $doc->createElement('script'); $schema->setAttribute('type','application/ld+json');
    $schema->appendChild($doc->createTextNode(json_encode(['@context'=>'https://schema.org','@type'=>'LocalBusiness','name'=>$settings['client_name'],'description'=>$content['lead'],'telephone'=>$settings['phone_number'],'areaServed'=>$settings['all_cities'] ? 'SA' : $settings['cities']], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)));
    $head->appendChild($schema);
    if (!$preview && !empty($_SERVER['HTTP_HOST']) && preg_match('/^[a-zA-Z0-9.\-]+(?::\d+)?$/', $_SERVER['HTTP_HOST'])) {
        $canonical = $doc->createElement('link'); $canonical->setAttribute('rel','canonical');
        $directory = str_replace('\\','/',dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
        $canonical->setAttribute('href',(!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].rtrim($directory,'/').'/'.site_page_href($settings,$slug));
        $head->appendChild($canonical);
    }
    $css = $doc->createElement('link'); $css->setAttribute('rel','stylesheet'); $css->setAttribute('href','assets/site.css'); $head->appendChild($css);
    $responsive = $doc->createElement('link'); $responsive->setAttribute('rel','stylesheet'); $responsive->setAttribute('href','assets/responsive-fixes.css'); $head->appendChild($responsive);
    $colors=['purple'=>'#785498','blue'=>'#3f6d9d','green'=>'#49815a','red'=>'#aa4545','pink'=>'#ad6585'];
    if(isset($colors[$settings['colorpage']])) { $style=$doc->createElement('style'); $style->textContent='.site-contact-options a:not(.is-whatsapp),.cta-button,.hero-call,.btn--call,.btn-hero-call{background:'.$colors[$settings['colorpage']].'!important;}'; $head->appendChild($style); }
    $doc->documentElement->setAttribute('data-design',$design); $doc->documentElement->setAttribute('data-period',$settings['service_period']);
    $body = $doc->getElementsByTagName('body')->item(0);
    $body->removeAttribute('data-phone'); $body->removeAttribute('data-msg');
    foreach (site_nodes($xp,'//a[starts-with(@href,"tel:")]') as $a) { $a->setAttribute('href','tel:'.site_phone($settings['phone_number'])); $a->setAttribute('aria-label','اتصال '.$settings['phone_number']); }
    foreach (site_nodes($xp,'//a[contains(@href,"wa.me/")]') as $a) { $a->setAttribute('href','https://wa.me/'.site_phone($settings['phone_number2'],true)); $a->setAttribute('aria-label','واتساب'); $a->setAttribute('rel','noopener'); }
    site_text($xp,'//*[@data-var="officeName"] | //*['.site_class('logo-title').' or '.site_class('footer-logo-title').']',$settings['client_name']);
    site_text($xp,'//*[@data-var="phone"] | //*[@data-var="phoneDisplay"] | //*['.site_class('call-number').']',$settings['phone_number']);
    site_text($xp,'//*[@data-var="city"]',$content['cities']);
    site_remove($xp,'//*['.site_class('testimonials-section').' or '.site_class('stats-section').' or '.site_class('stats').' or '.site_class('social-proof').']');
    site_remove($xp,'//footer//p[contains(text(),"[")] | //*['.site_class('social-links').']');
    site_text($xp,$serviceNodes,$content['title']);
    site_text($xp,'//*['.site_class('hero__subtitle').' or '.site_class('intro__desc').' or '.site_class('hero__tagline').' or '.site_class('final-cta-desc').' or '.site_class('contact-subtitle').']',$content['lead']);
    site_text($xp,'//*['.site_class('brand__sub').' or '.site_class('logo-subtitle').' or '.site_class('footer-logo-subtitle').']',$content['service'].' في '.$content['cities']);
    if($settings['service_kind']==='cooking') site_text($xp,'//*['.site_class('logo__text').']','مطبخ مرتب، ووجبات تناسبك');
    site_text($xp,'//div['.site_class('hero-content').']//h2 | //*['.site_class('main-title').' or '.site_class('banner-title').']',$content['headline']);
    site_text($xp,'//*['.site_class('urgency-bar').']/span[1]','خدماتنا');
    site_text($xp,'//*['.site_class('urgency-bar').']/span[2]',$content['service'].' حسب التوفر');
    site_text($xp,'//*['.site_class('feature-text').']','للحجز والاستفسار');
    site_text($xp,'//*['.site_class('fab-text').']','تواصل معنا للحجز');
    site_text($xp,'//*['.site_class('features-section-title').' or '.site_class('seo-content-title').']',$content['title']);
    site_text($xp,'//section['.site_class('final').']//h2 | //*['.site_class('final-cta-title').']','تواصلي معنا لتنسيق طلبك');
    foreach (site_nodes($xp,'//*['.site_class('feature-item').' or '.site_class('feature-card').' or '.site_class('perk').']') as $index=>$card) {
        $feature = $content['features'][$index % count($content['features'])];
        foreach (site_nodes($xp,'.//h3',$card) as $h) $h->textContent = $feature[0];
        foreach (site_nodes($xp,'.//p',$card) as $p) $p->textContent = $feature[1];
    }
    $main = $doc->getElementsByTagName('main')->item(0);
    if ($main) {
        foreach (site_nodes($xp,'//main//p[not(ancestor::footer) and not(.//a) and not(ancestor::*['.site_class('feature-item').' or '.site_class('feature-card').' or '.site_class('perk').'])]') as $index=>$p) $p->textContent = [$content['about'],$content['detail'],$content['lead']][$index % 3];
        foreach (site_nodes($xp,'//main//ul['.site_class('checklist').' or '.site_class('pricing-features').']') as $list) {
            while($list->firstChild) $list->removeChild($list->firstChild);
            foreach(array_slice($content['features'],0,4) as $feature) { $li=$doc->createElement('li'); $li->textContent=$feature[1]; $list->appendChild($li); }
        }
    }
    $faqHtml=''; foreach($content['faq'] as [$question,$answer]) $faqHtml.='<details class="faq-item faq__item"><summary class="faq-question">'.site_escape($question).'</summary><div class="faq-answer"><p>'.site_escape($answer).'</p></div></details>';
    $faqQuery = '//*['.site_class('faq-grid').']';
    if ($xp->query($faqQuery)->length) site_replace_inner($doc,$xp,$faqQuery,$faqHtml);
    else {
        $faq = $xp->query('//section['.site_class('faq').' or '.site_class('faq-section').']')->item(0);
        if($faq) { foreach(site_nodes($xp,'.//details',$faq) as $detail) if($detail->parentNode) $detail->parentNode->removeChild($detail); $faq->appendChild(site_fragment($doc,$faqHtml)); }
    }
    $links = site_service_links($settings);
    site_replace_inner($doc,$xp,'//*['.site_class('hub-grid').' or '.site_class('more__chips').' or '.site_class('seo-grid').']',$links);
    $pricing = $xp->query('//section['.site_class('pricing-section').']')->item(0);
    if($pricing) { while($pricing->firstChild) $pricing->removeChild($pricing->firstChild); $pricing->appendChild(site_fragment($doc,'<h2 class="section-title">اختاري الخدمة المناسبة</h2><div class="site-services">'.$links.'</div>')); }
    foreach (site_nodes($xp,'//a[contains(@href,".php")]') as $a) {
        $route = basename(parse_url($a->getAttribute('href'),PHP_URL_PATH),'.php');
        if(preg_match('/^(khadimat|shghalat|amilat|tabakhat)-(month|hour)$/',$route)) {
            if(!isset(site_services($settings)[$route]) && $a->parentNode) $a->parentNode->removeChild($a);
            elseif(isset(site_services($settings)[$route])) $a->textContent = site_services($settings)[$route];
        }
    }
    if($main) {
        $summary='<section class="site-overview"><p class="site-eyebrow">'.site_escape($settings['client_name']).'</p><h2>'.site_escape($content['headline']).'</h2><p>'.site_escape($content['lead']).'</p><p>'.site_escape($content['about']).'</p><div class="site-services">'.$links.'</div>'.site_contact_html($settings).'</section>';
        $firstSection=$xp->query('./section',$main)->item(0);
        $main->insertBefore(site_fragment($doc,$summary),$firstSection ? $firstSection->nextSibling : $main->firstChild);
    }
    foreach (site_nodes($xp,'//section[@id="contact" or '.site_class('contact-section').']') as $contact) $contact->appendChild(site_fragment($doc,site_contact_html($settings)));
    $footer = $doc->getElementsByTagName('footer')->item(0);
    if($footer) {
        $info='<div class="site-footer-details"><strong>'.site_escape($settings['client_name']).'</strong><p>'.site_escape($content['cities']).'</p>';
        foreach(['business_address'=>'العنوان','working_hours'=>'ساعات العمل','license_number'=>'رقم الترخيص'] as $key=>$label) if($settings[$key]) $info.='<p>'.$label.': '.site_escape($settings[$key]).'</p>';
        $info.=site_contact_html($settings).'<a href="privacy.php">سياسة الخصوصية</a></div>';
        $footer->appendChild(site_fragment($doc,$info));
    }
    if($slug === 'privacy' && $main) {
        while($main->firstChild) $main->removeChild($main->firstChild);
        $main->appendChild(site_fragment($doc,'<section class="site-overview"><h1>سياسة الخصوصية</h1><p>يستخدم الموقع جلسة ارتباط ويسجل عنوان الإنترنت ووقت الزيارة وأوقات النقر على أزرار الاتصال والواتساب لإعداد التقارير. قد تتضمن السجلات صفحة الخدمة ومكان الزر والتصميم المستخدم، دون نص رسالة الطلب. تسجّل المراقبة المستقلة كل مشاهدة ومعلومات المتصفح ومضيف الإحالة ومعرّفات الإعلان الموجودة بالرابط إن وُجدت، لربط ضغطات التواصل بالمشاهدة ومراجعة التكرار. هذه مؤشرات محلية وليست إثباتاً لتكلفة إعلانية أو احتيال. عند التواصل قد تشاركين بيانات طلبك لتنسيق الخدمة والرد على استفساراتك.</p><p>للاستفسار بشأن بياناتك تواصلي مع '.site_escape($settings['client_name']).' عبر أرقام التواصل الظاهرة.</p>'.site_contact_html($settings).'<a href="index.php">العودة للرئيسية</a></section>'));
    }
    foreach(site_nodes($xp,'//a[@href="#"]') as $a) $a->setAttribute('href','index.php');
    if($preview) $body->setAttribute('data-preview','true');
    if($slug!=='privacy') foreach(site_nodes($xp,'//a[contains(@href,"wa.me/")]') as $a) {
        $href=explode('?', $a->getAttribute('href'), 2)[0];
        $message='السلام عليكم، أود الاستفسار عن '.$content['service'].' في '.$content['cities'].'.';
        $a->setAttribute('href',$href.'?text='.rawurlencode($message));
    }
    foreach(['assets/site.js','newdesign/tracking.js'] as $source) { $script=$doc->createElement('script'); $script->setAttribute('src',$source); $script->setAttribute('defer','defer'); $body->appendChild($script); }
    foreach(site_nodes($xp,'//processing-instruction()') as $instruction) $instruction->parentNode->removeChild($instruction);
    site_short_rewrite_html($doc,$xp,$settings);
    site_apply_page_dom($doc,$xp,$settings,$slug,$content);
    site_append_request_form($doc,$settings,$slug);
    $body->setAttribute('data-report-design',$settings['selected_design']);
    require_once __DIR__.'/site-measurement.php';
    site_measurement_context($body,$settings,$slug);
    require_once __DIR__.'/traffic.php';
    traffic_attach_view($body,$preview);
    $result = $doc->saveHTML();
    libxml_clear_errors(); libxml_use_internal_errors($previous);
    return site_central_google_html($result,$preview,['settings_loader'=>static function()use($settings){return $settings;}]);
}
