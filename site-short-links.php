<?php
/** Stable public names. Route names never depend on the selected design or content. */
function site_short_routes() {
    static $routes=null;if($routes!==null)return $routes;$routes=[];
    foreach(['khadimat','shghalat','amilat','tabakhat'] as $group)foreach(['month','hour'] as $period)$routes[$group.'-'.$period]=['domestic_services',$group.'-'.$period];
    $map=[
        'used_furniture'=>['furniture'=>'used_furniture','household_furniture'=>'used_household_furniture','air_conditioners'=>'used_air_conditioners','restaurant_equipment'=>'used_restaurant_equipment','appliances'=>'used_appliances','used_kitchens'=>'used_kitchens','scrap'=>'used_scrap'],
        'event_cooking'=>['occasions'=>'event_cook','sudanese_mobile'=>'mobile_sudanese_cook'],
        'custom_kitchens'=>['bespoke'=>'custom_kitchens','aluminium'=>'kitchens_aluminium','modern'=>'kitchens_modern','installation'=>'kitchens_installation','renovation'=>'kitchens_renovation','cabinets'=>'kitchen_cabinets'],
        'upholstery_curtains'=>['sofas'=>'sofa_upholstery','majlis'=>'majlis_upholstery','fabrics'=>'sofa_fabrics','renewal'=>'sofa_renewal','custom_curtains'=>'custom_curtains','curtain_installation'=>'curtain_installation'],
        'floor_polishing'=>['tiles'=>'tile_polishing','marble_grinding'=>'marble_grinding','marble_polishing'=>'marble_polishing','floor_cleaning'=>'floor_cleaning','crystallization'=>'floor_crystallization'],
    ];
    foreach(site_activity_catalogue()['legal_services']['groups'] as $group=>$_)$map['legal_services'][$group]='legal_'.$group;
    foreach($map as $activity=>$groups)foreach($groups as $group=>$name){if(isset($routes[$name]))throw new LogicException('Duplicate short route');$routes[$name]=[$activity,$group];}
    return $routes;
}
function site_short_links_enabled() {
    $override=getenv('KHA_SHORT_URLS');
    return $override!==false&&$override!==''?$override==='1':is_file(__DIR__.'/admin/short-links.enabled');
}
function site_short_name($activity,$slug) {
    foreach(site_short_routes() as $name=>$target)if($target===[$activity,$slug])return $name;
    throw new InvalidArgumentException('Unknown short route');
}
function site_short_base_path($server) {
    $directory=rtrim(str_replace('\\','/',dirname($server['SCRIPT_NAME']??'/index.php')),'/');
    return $directory==='.'?'':$directory;
}
/** Pure resolver. Redirects happen before visit counters or measurements are loaded. */
function site_short_resolve($settings,$slug,$server,$query) {
    if(!site_short_links_enabled()||($settings['activity_type']??'')==='custom_service')return ['slug'=>$slug];
    $base=site_short_base_path($server);$path=parse_url($server['REQUEST_URI']??'',PHP_URL_PATH);
    $relative=is_string($path)&&strpos($path,$base.'/')===0?substr($path,strlen($base)+1):'';
    $name=rtrim($relative,'/');$target=site_short_routes()[$name]??null;
    $service=basename($server['SCRIPT_NAME']??'')==='service.php';
    $legacy=false;
    if($target!==null){
        if($target[0]!==$settings['activity_type'] || !isset(site_services($settings)[$target[1]]))return ['status'=>404];
        $slug=$target[1];
        if($relative===$name)return ['slug'=>$slug,'clean'=>true];
    }elseif($service){
        if(!is_string($query['activity']??null)||$query['activity']!==$settings['activity_type']||$settings['activity_type']==='domestic_services'||!isset(site_services($settings)[$slug]))return ['slug'=>''];
        $legacy=true;$name=site_short_name($settings['activity_type'],$slug);
    }elseif($settings['activity_type']==='domestic_services'&&isset(site_services($settings)[$slug])){
        $name=site_short_name('domestic_services',$slug);$legacy=true;
    }else return ['slug'=>$slug];
    // Keep original tracking values and encoding; remove only old routing keys.
    $parts=[];foreach(explode('&',$server['QUERY_STRING']??'') as $part){if($part==='')continue;$key=urldecode(explode('=',$part,2)[0]);if($legacy&&in_array($key,['activity','group'],true))continue;$parts[]=$part;}
    $location=$base.'/'.$name.($parts?'?'.implode('&',$parts):'');
    if(preg_match('/[\r\n]/',$location))return ['status'=>400];
    return ['status'=>301,'location'=>$location];
}
function site_short_rewrite_html($doc,$xp,$settings) {
    if(!site_short_links_enabled()||($settings['activity_type']??'')==='custom_service')return;
    foreach(site_nodes($xp,'//a[@href]') as $a){
        $href=$a->getAttribute('href');
        foreach(site_services($settings) as $slug=>$_)if($href===$slug.'.php'){
            $a->setAttribute('href',site_page_href($settings,$slug));$a->setAttribute('data-preview-group',$slug);break;
        }
    }
}
function site_short_apache_block() {
    return "# BEGIN ALLSERVICES SHORT LINKS\n<IfModule mod_negotiation.c>\nOptions -MultiViews\n</IfModule>\nRewriteEngine On\nRewriteCond %{REQUEST_FILENAME} !-f\nRewriteCond %{REQUEST_FILENAME} !-d\nRewriteRule ^(".implode('|',array_map(static function($name){return preg_quote($name,'~');},array_keys(site_short_routes()))).")/?$ service.php [END]\n# END ALLSERVICES SHORT LINKS\n";
}
function site_short_install() {
    $file=__DIR__.'/.htaccess';$flag=__DIR__.'/admin/short-links.enabled';
    if(is_link($file)||is_link($flag))throw new RuntimeException('راجع مسارات ملفات التفعيل.');
    $old=is_file($file)?file_get_contents($file):'';
    if($old===false||strlen($old)>512000)throw new RuntimeException('تعذر قراءة .htaccess.');
    $begin='# BEGIN ALLSERVICES SHORT LINKS';$end='# END ALLSERVICES SHORT LINKS';
    if(substr_count($old,$begin)!==substr_count($old,$end)||substr_count($old,$begin)>1)throw new RuntimeException('راجع علامات الروابط المختصرة في .htaccess.');
    $block=site_short_apache_block();
    if(strpos($old,$begin)!==false){$new=preg_replace_callback('~'.preg_quote($begin,'~').'[\s\S]*?'.preg_quote($end,'~').'\R?~',static function()use($block){return $block;},$old,1,$count);if($count!==1)throw new RuntimeException('تعذر تحديث قسم الروابط.');}
    else $new=$old.($old!==''?"\n":'').$block;
    // Preserve an exact rollback copy before changing hosting-specific rules.
    $backup=site_store_directory(true).'/short-links.htaccess-backup.txt';
    if(!is_file($backup)&&file_put_contents($backup,$old,LOCK_EX)===false)throw new RuntimeException('تعذر حفظ النسخة الاحتياطية خارج المجلد العام.');
    $temp=tempnam(__DIR__,'.routes-');if($temp===false)throw new RuntimeException('تعذر إنشاء ملف التفعيل.');
    $mode=is_file($file)?(fileperms($file)&0777):0644;
    if(!@chmod($temp,$mode)){@unlink($temp);throw new RuntimeException('تعذر ضبط صلاحيات .htaccess.');}
    if(file_put_contents($temp,$new,LOCK_EX)!==strlen($new)||!rename($temp,$file)){@unlink($temp);throw new RuntimeException('تعذر كتابة .htaccess؛ راجع صلاحيات الاستضافة.');}
    if(file_put_contents($flag,'1',LOCK_EX)===false){file_put_contents($file,$old,LOCK_EX);throw new RuntimeException('تعذر حفظ حالة التفعيل.');}
}
