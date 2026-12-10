<?php
/** Replace only the chosen cooking page's hero image; single-image defaults stay intact. */
function site_apply_cooking_gallery($doc,$xp,$settings,$slug,$content) {
    if(($settings['activity_type']??'')!=='event_cooking' || $slug==='privacy')return;
    $edit=site_page_edit($settings,$slug);
    if(($edit['sections']['hero']??true)===false || ($edit['sections']['hero_image']??true)===false)return;
    $slides=$edit['hero_gallery']??[];
    if(!$slides)return;
    $image=$xp->query('//img['.site_class('hero__image').'] | //*['.site_class('intro__media').' or '.site_class('hero-image-wrapper').']//img')->item(0);
    if(!$image)return;
    $classes=$image->getAttribute('class');
    $html='<div class="'.site_escape($classes).' cooking-gallery" role="region" aria-roledescription="عرض شرائح" aria-label="صور '.site_escape($content['service']).'" data-cooking-gallery><div class="cooking-gallery-track" dir="ltr" tabindex="0" aria-label="اسحب لتصفح الصور">';
    foreach($slides as $index=>$slide) {
        $alt=$slide['alt']!==''?$slide['alt']:$content['service'].' — صورة '.($index+1);
        $html.='<div class="cooking-gallery-slide" role="group" aria-roledescription="شريحة" aria-label="'.($index+1).' من '.count($slides).'"><img src="'.site_escape($slide['src']).'" alt="'.site_escape($alt).'" width="1448" height="1086" loading="'.($index===0?'eager':'lazy').'" decoding="async" draggable="false"></div>';
    }
    $html.='</div>';
    if(count($slides)>1){
        $html.='<button type="button" class="cooking-gallery-arrow is-prev" data-gallery-prev aria-label="الصورة السابقة">&#8249;</button><button type="button" class="cooking-gallery-arrow is-next" data-gallery-next aria-label="الصورة التالية">&#8250;</button><div class="cooking-gallery-controls" dir="rtl"><div class="cooking-gallery-dots" aria-label="اختيار الصورة">';
        foreach($slides as $index=>$_)$html.='<button type="button" data-gallery-dot="'.$index.'" aria-label="عرض الصورة '.($index+1).'"'.($index===0?' aria-current="true"':'').'></button>';
        $html.='</div><button type="button" class="cooking-gallery-play" data-gallery-play aria-label="إيقاف التبديل التلقائي">إيقاف</button><span class="cooking-gallery-status" aria-live="polite" aria-atomic="true"></span></div>';
    }
    $html.='</div>';
    $image->parentNode->replaceChild(site_fragment($doc,$html),$image);
    $head=$doc->getElementsByTagName('head')->item(0);
    $css=$doc->createElement('link');$css->setAttribute('rel','stylesheet');$css->setAttribute('href','assets/cooking-gallery.css');$head->appendChild($css);
    $script=$doc->createElement('script');$script->setAttribute('src','assets/cooking-gallery.js');$script->setAttribute('defer','defer');$doc->getElementsByTagName('body')->item(0)->appendChild($script);
}
