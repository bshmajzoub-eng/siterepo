<?php
require_once __DIR__.'/site-render.php';

/** Editorial comparisons only; these are not search-engine ranking rules. */
function site_audit_normalize($text) {
    $text=html_entity_decode((string)$text,ENT_QUOTES|ENT_HTML5,'UTF-8');
    $text=preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}\x{200B}-\x{200F}\x{FEFF}]/u','',$text);
    $text=strtr($text,['أ'=>'ا','إ'=>'ا','آ'=>'ا','ٱ'=>'ا','ى'=>'ي','٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9']);
    return trim(preg_replace('/[^\p{L}\p{N}]+/u',' ',mb_strtolower($text,'UTF-8')));
}
function site_content_audit($settings) {
    $pages=['index'=>'الرئيسية']+site_services($settings)+['privacy'=>'سياسة الخصوصية'];
    $issues=[];$seen=[];$reports=[];
    $add=static function($page,$field,$code,$message,$suggestion,$related=[])use(&$issues,$pages){
        $field=['features'=>'features_text','steps'=>'steps_text','faq'=>'faq_text'][$field]??$field;
        $issues[]=['page'=>$page,'label'=>$pages[$page],'field'=>$field,'field_label'=>site_page_edit_fields()[$field][0]??$field,'code'=>$code,'message'=>$message,'suggestion'=>$suggestion,'related_pages'=>$related];
    };
    // Deliberately specific phrases: shared words such as "عقد" or "تنظيف" are not activity leaks.
    $phrases=[
        'domestic_services'=>['خادمات بالشهر','شغالات بالساعة','عاملات منزليات','طباخات بالشهر'],
        'used_furniture'=>['شراء الأثاث المستعمل','شراء العفش المستعمل','بيع الأثاث المستعمل'],
        'custom_kitchens'=>['تفصيل مطابخ','تركيب مطابخ','تجديد المطابخ'],
        'upholstery_curtains'=>['تنجيد الكنب','تنجيد المجالس','تفصيل الستائر'],
        'floor_polishing'=>['جلي الرخام','تلميع الرخام','جلي البلاط'],
        'legal_services'=>['استشارات قانونية','محامي قضايا','تمثيل قضائي']
    ];
    foreach($pages as $slug=>$label) {
        $doc=new DOMDocument('1.0','UTF-8');$previous=libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8">'.site_render($settings,$slug,true),LIBXML_NONET);
        libxml_clear_errors();libxml_use_internal_errors($previous);$xp=new DOMXPath($doc);
        $get=static function($query)use($xp){$node=$xp->query($query)->item(0);return $node?trim($node instanceof DOMAttr?$node->value:$node->textContent):'';};
        $values=['title'=>$get('//title'),'headline'=>$get('//h1'),'meta_description'=>$get('//meta[@name="description"]/@content')];
        $reports[]=['page'=>$slug,'label'=>$label,'title'=>$values['title']];
        foreach($values as $field=>$value) {
            $normalized=site_audit_normalize($value);
            if($normalized==='')$add($slug,$field,'missing','حقل أساسي فارغ: '.(site_page_edit_fields()[$field][0]??$field),'أضف نصاً يعرّف هذه الصفحة وخدمتها.');
            elseif(isset($seen[$field][$normalized])) {
                $other=$seen[$field][$normalized];
                $add($slug,$field,'duplicate','النص مطابق بعد تسوية الكتابة العربية لصفحة «'.$pages[$other].'».','خصّص النص بحسب نطاق الخدمة؛ راجع الصفحتين قبل التعديل.',[$other]);
            } else $seen[$field][$normalized]=$slug;
        }
        if(site_finance_is_design($settings['selected_design']))foreach(['apr','rate','term','fees','example','disclaimer'] as $part)
            if(!$xp->query('//*[@data-finance-box]//*[@data-finance="'.$part.'"]')->length)$add($slug,'terms','missing','صندوق التكلفة والشروط ناقص في الصفحة.','أعد إرسال بيانات القرض من منتشر.');
        if($xp->query('//h1')->length!==1)$add($slug,'headline','heading_count','الصفحة لا تحتوي عنواناً رئيسياً واحداً ظاهراً في بنيتها.','راجع إظهار الواجهة والعنوان في المعاينة.');
        if($slug==='privacy')continue;
        $content=site_content($settings,$slug);$edit=site_page_edit($settings,$slug);
        if(($edit['sections']['about']??true)!==false && site_audit_normalize($content['about']??'')==='')$add($slug,'about','missing','النص التعريفي بالخدمة فارغ.','اشرح نطاق الخدمة وكيفية الاستفسار عنها.');
        // Inspect page-owned text, not shared navigation, contact details, or hidden sections.
        $texts=$values;
        foreach(['lead'=>'hero','about'=>'about','tasks'=>'scope','features'=>'features','steps'=>'steps','faq'=>'faq'] as $field=>$section) {
            if(($edit['sections'][$section]??true)===false)continue;
            $value=$content[$field]??'';
            if(is_array($value))$value=implode(' ',array_map(static function($row){return is_array($row)?implode(' ',$row):$row;},$value));
            $texts[$field]=(string)$value;
        }
        foreach(['price','availability','terms','footer_note'] as $field) {
            $section=$field==='footer_note'?'footer':'service_details';
            if(($edit['sections'][$section]??true)!==false && !empty($edit[$field]))$texts[$field]=$edit[$field];
        }
        $extraSections=['brand_tagline'=>'hero','contact_text'=>'contact','about_heading'=>'about','scope_heading'=>'scope',
            'features_heading'=>'features','steps_heading'=>'steps','faq_heading'=>'faq','services_heading'=>'services','contact_heading'=>'contact',
            'call_label'=>'contact','whatsapp_label'=>'contact','hero_alt'=>'hero_image','detail_alt'=>'detail_image'];
        foreach($extraSections as $field=>$section)if(($edit['sections'][$section]??true)!==false && !empty($edit[$field]))$texts[$field]=$edit[$field];
        foreach($texts as $field=>$text) {
            if(preg_match('/\{\{?\s*[a-z_]+\s*\}?\}|\[(?:اسم|مدينة|خدمة)[^\]]*\]/iu',$text))$add($slug,$field,'placeholder','يوجد متغير أو نص تعبئة غير مستبدل.','استبدله بالمعلومات الفعلية لهذه الصفحة.');
            $normalized=' '.site_audit_normalize($text).' ';
            foreach($phrases as $activity=>$terms) {
                if($activity===$settings['activity_type'])continue;
                foreach($terms as $term)if(strpos($normalized,' '.site_audit_normalize($term).' ')!==false) {
                    $add($slug,$field,'activity_residue','عبارة تحتاج مراجعة من نشاط آخر: «'.$term.'».','تأكد من صلتها بالخدمة الحالية؛ قد يكون ذكرها مقصوداً.');break;
                }
            }
        }
        foreach(['hero'=>'hero_image','detail'=>'detail_image'] as $slot=>$section) {
            if(($edit['sections'][$section]??true)===false)continue;
            foreach(site_nodes($xp,'//img[@data-page-image="'.$slot.'"]') as $image)if(trim($image->getAttribute('alt'))==='')$add($slug,$slot.'_alt','image_alt','صورة خدمة بلا وصف بديل.','أضف وصفاً موجزاً يعبّر عن الصورة.');
        }
    }
    return ['activity'=>$settings['activity_type'],'pages'=>$reports,'issues'=>$issues,'page_count'=>count($reports),'issue_count'=>count($issues)];
}
