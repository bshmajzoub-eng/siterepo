<?php
/** Apply page-specific changes after the established design renderer has populated its slots. */
function site_apply_page_dom($doc,$xp,$settings,$slug,$content) {
    $activity=$settings['activity_type']??'domestic_services';
    if(empty($settings['page_edits'][$activity]))return;
    $edit=site_page_edit($settings,$slug);$main=$doc->getElementsByTagName('main')->item(0);
    // A group's icon may appear on a sibling page, but its text and layout do not propagate.
    foreach(site_nodes($xp,'//a[@data-preview-group]//img') as $image) {
        $anchor=$image->parentNode;
        while($anchor && !($anchor instanceof DOMElement && $anchor->tagName==='a'))$anchor=$anchor->parentNode;
        if(!$anchor)continue;
        $cardEdit=site_page_edit($settings,$anchor->getAttribute('data-preview-group'));
        if(isset($cardEdit['icon_image']))$image->setAttribute('src',$cardEdit['icon_image']);
    }
    if(!$edit)return;
    foreach(['title'=>'//title | //meta[@property="og:title"]','meta_description'=>'//meta[@name="description" or @property="og:description"]','keywords'=>'//meta[@name="keywords"]'] as $field=>$query) {
        if(!isset($edit[$field]))continue;
        foreach(site_nodes($xp,$query) as $node) {
            if($node->tagName==='meta')$node->setAttribute('content',$edit[$field]);else $node->textContent=$edit[$field];
        }
        if(!$xp->query('//meta[@name="keywords"]')->length && $field==='keywords') {
            $meta=$doc->createElement('meta');$meta->setAttribute('name','keywords');$meta->setAttribute('content',$edit[$field]);$doc->getElementsByTagName('head')->item(0)->appendChild($meta);
        }
    }
    if(isset($edit['meta_description']))foreach(site_nodes($xp,'//script[@type="application/ld+json"]') as $script) {
        $schema=json_decode($script->textContent,true);
        if(is_array($schema)){$schema['description']=$edit['meta_description'];$script->textContent=json_encode($schema,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT);}
    }
    if(isset($edit['headline']))site_text($xp,'//h1 | //*['.site_class('hero__title').' or '.site_class('intro__title').']',$edit['headline']);
    $headingQueries=[
        'about_heading'=>'//section['.site_class('about').' or '.site_class('seo-content-block').']//h2 | //section['.site_class('site-overview').']/h2 | //section['.site_class('main-card').'][1]/*['.site_class('main-title').']',
        'features_heading'=>'//section['.site_class('features-section').']/h2 | //*['.site_class('features-section-title').'] | //section[.//*[@class="activity-features"]]/h2',
        'steps_heading'=>'//section['.site_class('steps').' or '.site_class('how-it-works-section').']/h2 | //section[./ol['.site_class('activity-steps').']]/h2',
        'faq_heading'=>'//section[@id="faq" or '.site_class('faq').' or '.site_class('faq-section').']/h2',
        'services_heading'=>'//section['.site_class('pricing-section').']/h2 | //nav['.site_class('more').']/h2',
        'contact_heading'=>'//section['.site_class('contact-section').' or '.site_class('final').' or '.site_class('final-cta-section').']//h2',
    ];
    foreach($headingQueries as $field=>$query)if(isset($edit[$field]))site_text($xp,$query,$edit[$field]);
    if(isset($edit['contact_text']))site_text($xp,'//*['.site_class('contact-subtitle').' or '.site_class('final-cta-desc').'] | //section['.site_class('final').']/p',$edit['contact_text']);
    if(isset($edit['brand_tagline']))site_text($xp,'//*['.site_class('logo__text').' or '.site_class('brand__sub').' or '.site_class('logo-subtitle').']',$edit['brand_tagline']);
    if((isset($edit['tasks']) || isset($edit['scope_heading'])) && $main) {
        $scopeHtml='<h2 class="section-title">'.site_escape($edit['scope_heading']??'نطاق الخدمة').'</h2><p>'.site_escape($content['tasks']??'').'</p>';
        if($xp->query('//*['.site_class('services__body').']')->length)site_replace_inner($doc,$xp,'//*['.site_class('services__body').']',$scopeHtml);
        else site_page_append($main,site_fragment($doc,'<section class="site-overview" data-page-section="scope">'.$scopeHtml.'</section>'));
    }
    if(isset($edit['features_text']))foreach(site_nodes($xp,'//section['.site_class('features-section').' or '.site_class('perks').'] | //*['.site_class('activity-features').']') as $section) {
        $cards=site_nodes($xp,'.//*['.site_class('feature-item').' or '.site_class('feature-card').' or '.site_class('perk').'] | ./article',$section);
        if(!$cards)continue;$template=$cards[0]->cloneNode(true);$parent=$cards[0]->parentNode;
        foreach($cards as $card)if($card->parentNode)$card->parentNode->removeChild($card);
        foreach($content['features'] as [$title,$description]){$card=$template->cloneNode(true);site_text($xp,'.//h3',$title,$card);site_text($xp,'.//p',$description,$card);$parent->appendChild($card);}
    }
    if(isset($edit['steps_text']))foreach(site_nodes($xp,'//ol['.site_class('steps__list').' or '.site_class('activity-steps').'] | //*['.site_class('steps-grid').']') as $list) {
        $children=site_nodes($xp,'./li | ./*['.site_class('step-card').']',$list);
        if(!$children)continue;$template=$children[0]->cloneNode(true);
        foreach($children as $child)$child->parentNode->removeChild($child);
        foreach($content['steps'] as $index=>$description){$child=$template->cloneNode(true);
            if($child->tagName==='li' && !$xp->query('.//h3',$child)->length)$child->textContent=$description;
            else {site_text($xp,'.//h3','الخطوة '.($index+1),$child);site_text($xp,'.//p',$description,$child);site_text($xp,'.//*['.site_class('steps__num').' or '.site_class('step-num').']',(string)($index+1),$child);}
            $list->appendChild($child);
        }
    }
    if(isset($edit['features_heading']))foreach(site_nodes($xp,'//section['.site_class('features-section').']') as $section) {
        if(!$xp->query('./h2',$section)->length){$h=$doc->createElement('h2');$h->textContent=$edit['features_heading'];$section->insertBefore($h,$section->firstChild);}
    }
    if(isset($edit['services_heading']))foreach(site_nodes($xp,'//main//*['.site_class('site-services').']') as $grid) {
        $h=$doc->createElement('h2');$h->textContent=$edit['services_heading'];$h->setAttribute('class','page-services-heading');$grid->parentNode->insertBefore($h,$grid);
    }
    if(isset($edit['contact_heading']) && !$xp->query($headingQueries['contact_heading'])->length) {
        $contact=$xp->query('//main//*['.site_class('site-contact-options').']')->item(0);
        if($contact){$h=$doc->createElement('h2');$h->textContent=$edit['contact_heading'];$h->setAttribute('class','page-contact-heading');$contact->parentNode->insertBefore($h,$contact);}
    }
    // Add section content where a legacy template did not contain that section at all.
    $sectionsToAdd=[
        'features_text'=>['//section['.site_class('features-section').' or '.site_class('perks').'] | //*['.site_class('activity-features').']','features'],
        'steps_text'=>['//section['.site_class('steps').' or '.site_class('how-it-works-section').'] | //*['.site_class('activity-steps').']','steps'],
        'faq_text'=>['//section[@id="faq" or '.site_class('faq').' or '.site_class('faq-section').']','faq'],
    ];
    foreach($sectionsToAdd as $field=>[$query,$key])if(isset($edit[$field]) && !$xp->query($query)->length && $main) {
        $html='<section class="site-overview" data-page-section="'.$key.'"><h2>'.site_escape($edit[$key.'_heading']??['features'=>'المزايا','steps'=>'خطوات الطلب','faq'=>'الأسئلة الشائعة'][$key]).'</h2>';
        foreach($content[$key] as $row) {
            if($key==='steps')$html.='<p>'.site_escape($row).'</p>';
            elseif($key==='faq')$html.='<details class="faq-item"><summary>'.site_escape($row[0]).'</summary><p>'.site_escape($row[1]).'</p></details>';
            else $html.='<h3>'.site_escape($row[0]).'</h3><p>'.site_escape($row[1]).'</p>';
        }
        site_page_append($main,site_fragment($doc,$html.'</section>'));
    }
    if($slug==='privacy' && $main) {
        if(isset($edit['about'])) {
            site_remove($xp,'//main//section['.site_class('site-overview').']/p');
            $section=$xp->query('//main//section['.site_class('site-overview').']')->item(0);
            if($section){$paragraph=$doc->createElement('p');$paragraph->textContent=$edit['about'];$section->appendChild($paragraph);}
        }
        if(isset($edit['lead'])){$paragraph=$doc->createElement('p');$paragraph->textContent=$edit['lead'];$main->appendChild($paragraph);}
    }
    foreach(['call_label'=>'//a[starts-with(@href,"tel:")]','whatsapp_label'=>'//a[contains(@href,"wa.me/")]'] as $field=>$query)if(isset($edit[$field])) {
        foreach(site_nodes($xp,$query) as $a)site_page_button_label($doc,$a,$edit[$field]);
    }
    $heroQuery='//img['.site_class('hero__image').'] | //*['.site_class('intro__media').' or '.site_class('hero-image-wrapper').']//img';
    $detailQuery='//img['.site_class('window-image').' or '.site_class('page-detail-image').'] | //*['.site_class('services__media').']//img';
    foreach(['hero'=>[$heroQuery,'hero_image','hero_alt'],'detail'=>[$detailQuery,'detail_image','detail_alt']] as $kind=>[$query,$field,$alt]) {
        $images=site_nodes($xp,$query);
        if($kind==='detail' && !$images && isset($edit[$field]) && $main) {
            $figure=$doc->createElement('figure');$figure->setAttribute('class','page-image-frame');
            $image=$doc->createElement('img');$image->setAttribute('class','page-detail-image');$image->setAttribute('width','640');$image->setAttribute('height','480');$image->setAttribute('alt',$content['service']??'');$figure->appendChild($image);
            site_page_append($main,$figure);$images=[$image];
        }
        foreach($images as $image) {
            if(isset($edit[$field])){$image->setAttribute('src',$edit[$field]);$image->removeAttribute('srcset');}
            if(isset($edit[$alt]))$image->setAttribute('alt',$edit[$alt]);
            $image->setAttribute('data-page-image',$kind);
        }
    }
    if(isset($edit['icon_image']))foreach(site_nodes($xp,'//img['.site_class('activity-mark').'] | //*['.site_class('feature-icon').' or '.site_class('perk__icon').']//img') as $image)$image->setAttribute('src',$edit['icon_image']);
    if(isset($edit['icon_image'])) {
        $favicon=$xp->query('//link[@rel="icon"]')->item(0);
        if(!$favicon){$favicon=$doc->createElement('link');$favicon->setAttribute('rel','icon');$doc->getElementsByTagName('head')->item(0)->appendChild($favicon);}
        $favicon->setAttribute('href',$edit['icon_image']);$favicon->removeAttribute('type');
    }
    if(isset($edit['footer_note']) && !$xp->query('//footer')->length && $main){$footer=$doc->createElement('footer');$main->appendChild($footer);}
    if(isset($edit['footer_note']))foreach(site_nodes($xp,'//footer') as $footer) {$p=$doc->createElement('p');$p->setAttribute('class','page-footer-note');$p->textContent=$edit['footer_note'];$footer->appendChild($p);}
    if($slug!=='privacy' && $main) {
        $labels=['price'=>$activity==='used_furniture' && ($settings['activity_options']['ad_intent']??'buy')==='buy'?'التقييم والمقابل':'السعر أو المقابل','availability'=>'التوفر','terms'=>'الشروط'];
        $rows='';foreach($labels as $field=>$label)if(isset($edit[$field]))$rows.='<dt>'.site_escape($label).'</dt><dd>'.site_escape($edit[$field]).'</dd>';
        if($rows){$block='<section class="site-overview page-service-details" data-page-section="service_details"><h2>تفاصيل الخدمة</h2><dl>'.$rows.'</dl></section>';site_page_append($main,site_fragment($doc,$block));}
    }
    $sectionQueries=[
        'hero'=>'//header['.site_class('hero').'] | //section[@id="hero" or '.site_class('intro').']',
        'about'=>'//section['.site_class('about').' or '.site_class('seo-content-block').'] | //*[@data-page-section="about"] | //section['.site_class('site-overview').'][not(@data-page-section)]/h2 | //section['.site_class('site-overview').'][not(@data-page-section)]/p | //section['.site_class('main-card').'][1]/p | //section['.site_class('main-card').'][1]/h2',
        'scope'=>'//section['.site_class('services').'] | //*[@data-page-section="scope"]',
        'features'=>'//section['.site_class('features-section').' or '.site_class('perks').'] | //section[./div['.site_class('activity-features').']] | //*[@data-page-section="features"]',
        'steps'=>'//section['.site_class('steps').' or '.site_class('how-it-works-section').'] | //section[./ol['.site_class('activity-steps').']] | //*[@data-page-section="steps"]',
        'faq'=>'//section[@id="faq" or '.site_class('faq').' or '.site_class('faq-section').'] | //*[@data-page-section="faq"]',
        'services'=>'//*['.site_class('site-services').' or '.site_class('hub-grid').' or '.site_class('seo-grid').' or '.site_class('more').' or '.site_class('page-services-heading').'] | //section['.site_class('pricing-section').']',
        'contact'=>'//section['.site_class('contact-section').' or '.site_class('final').' or '.site_class('final-cta-section').'] | //*['.site_class('site-contact-options').' or '.site_class('page-contact-heading').']',
        'footer'=>'//footer','hero_image'=>$heroQuery,'detail_image'=>$detailQuery,
        'service_details'=>'//*[@data-page-section="service_details"]',
    ];
    foreach(($edit['sections']??[]) as $key=>$visible)if(!$visible && isset($sectionQueries[$key]))site_remove($xp,$sectionQueries[$key]);
    // Hiding a hero never removes the sole page heading or leaves multiple H1s.
    if($main && !$xp->query('//h1')->length) {
        $h=$doc->createElement('h1');$h->setAttribute('class','page-fallback-title');$h->textContent=$edit['headline']??($slug==='privacy'?'سياسة الخصوصية':$content['headline']);$main->insertBefore($h,$main->firstChild);
    }
    $css=$doc->createElement('link');$css->setAttribute('rel','stylesheet');$css->setAttribute('href','assets/page-content.css');$doc->getElementsByTagName('head')->item(0)->appendChild($css);
}
function site_page_append($main,$node) {
    $footer=$main->getElementsByTagName('footer')->item(0);
    if($footer){while($footer->parentNode!==$main)$footer=$footer->parentNode;$main->insertBefore($node,$footer);}
    else $main->appendChild($node);
}
function site_page_button_label($doc,$anchor,$label) {
    $xp=new DOMXPath($doc);$assigned=false;
    foreach(site_nodes($xp,'.//text()[not(ancestor::svg) and not(ancestor::i)]',$anchor) as $text) {
        $value=trim($text->nodeValue);
        if($value==='' || preg_match('/^\+?[\d\s]+$/',$value))continue;
        $text->nodeValue=$assigned?'':$label.' ';$assigned=true;
    }
    $anchor->setAttribute('aria-label',$label);
    if(!$assigned && !preg_match('/floating-btn|fab|dock__btn/',$anchor->getAttribute('class'))) {$span=$doc->createElement('span');$span->textContent=$label;$anchor->appendChild($span);}
}
