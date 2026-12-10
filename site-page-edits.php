<?php
require_once __DIR__ . '/site-activities.php';

function site_editable_pages($activityId) {
    $activity=site_activity_definition($activityId);
    if($activity===null)return [];
    $pages=['index'=>'الرئيسية','privacy'=>'سياسة الخصوصية'];
    foreach($activity['groups'] as $id=>$group) {
        if($activityId==='domestic_services')foreach(['month'=>'بالشهر','hour'=>'بالساعة'] as $period=>$label)$pages[$id.'-'.$period]=$group['label'].' '.$label;
        else $pages[$id]=$group['label'];
    }
    return $pages;
}
function site_page_edit_fields() {
    return [
        'title'=>['عنوان الصفحة',240], 'headline'=>['العنوان الرئيسي',300],
        'meta_description'=>['الوصف التعريفي',1000], 'keywords'=>['الكلمات المفتاحية',3000],
        'lead'=>['المقدمة المختصرة',2000], 'about'=>['النص التعريفي',6000],
        'benefit'=>['عنوان الفكرة البارزة',200], 'detail'=>['وصف الفكرة البارزة والتنويه',2000],
        'tasks'=>['نطاق الخدمة والمهام',3000], 'brand_tagline'=>['العبارة أسفل الهوية',300], 'contact_text'=>['وصف قسم التواصل',2000],
        'about_heading'=>['عنوان قسم التعريف',200], 'scope_heading'=>['عنوان نطاق الخدمة',200], 'features_heading'=>['عنوان قسم المزايا',200],
        'steps_heading'=>['عنوان قسم الخطوات',200], 'faq_heading'=>['عنوان الأسئلة',200],
        'services_heading'=>['عنوان الخدمات',200], 'contact_heading'=>['عنوان التواصل',200],
        'call_label'=>['نص زر الاتصال',80], 'whatsapp_label'=>['نص زر واتساب',80],
        'features_text'=>['المزايا',12000], 'steps_text'=>['الخطوات',4000], 'faq_text'=>['الأسئلة والأجوبة',16000],
        'hero_image'=>['رابط الصورة الرئيسية',2000], 'hero_alt'=>['وصف الصورة الرئيسية',300],
        'detail_image'=>['رابط صورة التفاصيل',2000], 'detail_alt'=>['وصف صورة التفاصيل',300],
        'icon_image'=>['رابط الأيقونة',2000], 'footer_note'=>['ملاحظة التذييل',1500],
        'price'=>['المقابل أو السعر',1000], 'availability'=>['التوفر',1000], 'terms'=>['الشروط',3000],
    ];
}
function site_page_sections() {
    return ['request'=>'نموذج طلب واتساب','hero'=>'الواجهة والمقدمة','about'=>'تعريف الخدمة','scope'=>'نطاق الخدمة','features'=>'المزايا','steps'=>'خطوات الطلب',
        'faq'=>'الأسئلة الشائعة','services'=>'قائمة الخدمات','contact'=>'منطقة التواصل','footer'=>'التذييل',
        'hero_image'=>'الصورة الرئيسية','detail_image'=>'صورة التفاصيل','service_details'=>'السعر والتوفر والشروط'];
}
function site_page_image_valid($value) {
    if($value==='')return true;
    if(preg_match('/[\x00-\x20\\\\]/',$value))return false;
    if(strpos($value,'https://')===0) {
        $url=parse_url($value);
        return $url!==false && !empty($url['host']) && !isset($url['user']) && !isset($url['pass']) && filter_var($value,FILTER_VALIDATE_URL)!==false;
    }
    if(!preg_match('~^(assets/|maidweb/image/)[a-zA-Z0-9_./ -]+\.(png|jpe?g|webp|gif|svg)$~i',$value) || strpos($value,'..')!==false)return false;
    $file=realpath(__DIR__.'/'.$value);$root=realpath(__DIR__);
    return $file!==false && $root!==false && is_file($file) && strpos(strtolower(str_replace('\\','/',$file)),strtolower(str_replace('\\','/',$root)).'/')===0;
}
function site_page_text_rows($value,$pairs=false) {
    $rows=[];
    foreach(preg_split('/\r\n|\r|\n/',$value) as $line) {
        $line=trim($line);if($line==='')continue;
        $rows[]=$pairs?array_map('trim',explode('|',$line,2)):$line;
    }
    return $rows;
}
/** Validate only one activity at a time; the caller preserves all other namespaces. */
function site_validate_page_edits($activityId,$pages) {
    $errors=[];$result=[];$allowedPages=site_editable_pages($activityId);$fields=site_page_edit_fields();$sections=site_page_sections();
    if(!$allowedPages)return [[],['نوع النشاط غير صحيح في محرر الصفحات.']];
    if(!is_array($pages) || count($pages)>count($allowedPages))return [[],['بيانات محرر الصفحات غير صحيحة.']];
    foreach($pages as $page=>$edit) {
        if(!is_string($page) || !isset($allowedPages[$page]) || !is_array($edit)){$errors[]='صفحة التحرير لا تتبع النشاط المختار.';continue;}
        $clean=[];
        foreach($edit as $key=>$value) {
            if($key==='hero_gallery') {
                if($activityId!=='event_cooking' || $page==='privacy' || !is_array($value) || array_values($value)!==$value || count($value)>10) {$errors[]='سلايدر الطباخ يقبل حتى 10 صور لصفحات الخدمة فقط.';continue;}
                $slides=[];
                foreach($value as $slide) {
                    if(!is_array($slide) || array_diff(array_keys($slide),['src','alt']) || !is_string($slide['src']??null) || trim($slide['src'])==='' || strlen($slide['src'])>2000 || !site_page_image_valid(trim($slide['src'])) || !is_string($slide['alt']??'') || mb_strlen($slide['alt']??'')>300 || preg_match('/[\x00-\x1F]/',$slide['alt']??'')) {$errors[]='أدخل صورة صحيحة ووصفاً حتى 300 حرف لكل شريحة.';continue;}
                    $slides[]=['src'=>trim($slide['src']),'alt'=>trim($slide['alt']??'')];
                }
                if($slides)$clean['hero_gallery']=$slides;
                continue;
            }
            if($key==='sections') {
                if(!is_array($value)){$errors[]='خيارات إظهار الأقسام غير صحيحة.';continue;}
                foreach($value as $section=>$visible) {
                    if(!isset($sections[$section]) || !is_bool($visible)){$errors[]='اختر حالة صحيحة لقسم معروف.';continue;}
                    if(!$visible)$clean['sections'][$section]=false;
                }
                continue;
            }
            if(!isset($fields[$key]) || !is_string($value)){$errors[]='حقل غير صحيح في محرر الصفحات.';continue;}
            $value=trim($value);
            if(preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/',$value)){$errors[]='أزل المحارف غير النصية من حقل '.$fields[$key][0].'.';continue;}
            if(mb_strlen($value)>$fields[$key][1]){$errors[]='النص طويل في حقل '.$fields[$key][0].'.';continue;}
            if(in_array($key,['hero_image','detail_image','icon_image'],true) && !site_page_image_valid($value)){$errors[]='استخدم صورة محلية معروفة أو رابط HTTPS صالحاً، دون بيانات دخول أو مسار خارجي.';continue;}
            if(in_array($key,['features_text','faq_text','steps_text'],true) && $value!=='') {
                $pairs=$key!=='steps_text';$rows=site_page_text_rows($value,$pairs);
                if(count($rows)>12){$errors[]='استخدم حتى 12 سطراً لكل قسم.';continue;}
                foreach($rows as $row)if($pairs && (count($row)!==2 || $row[0]==='' || $row[1]===''))$errors[]='اكتب كل عنوان ووصف أو سؤال وجواب في سطر يفصل بينهما الرمز |.';
            }
            if($page==='privacy' && in_array($key,['price','availability','terms'],true) && $value!==''){$errors[]='بيانات الخدمة لا تخص صفحة الخصوصية.';continue;}
            if($value!=='')$clean[$key]=$value;
        }
        if($clean)$result[$page]=$clean;
    }
    return [$result,array_values(array_unique($errors))];
}
function site_page_edit($settings,$slug) {
    return $settings['page_edits'][$settings['activity_type']??'domestic_services'][$slug]??[];
}
function site_apply_content_edits($settings,$slug,$content) {
    $edit=site_page_edit($settings,$slug);
    foreach(['title','headline','meta_description','keywords','lead','about','benefit','detail','tasks'] as $field)if(isset($edit[$field]))$content[$field]=$edit[$field];
    if(!isset($edit['features_text']) && isset($content['features'][0])) {
        if(isset($edit['benefit']))$content['features'][0][0]=$edit['benefit'];
        if(isset($edit['detail']))$content['features'][0][1]=$edit['detail'];
        if(isset($edit['tasks']) && isset($content['features'][1]))$content['features'][1][1]=$edit['tasks'];
    }
    foreach(['features_text'=>'features','faq_text'=>'faq','steps_text'=>'steps'] as $field=>$target) {
        if(isset($edit[$field]))$content[$target]=site_page_text_rows($edit[$field],$target!=='steps');
    }
    return $content;
}
