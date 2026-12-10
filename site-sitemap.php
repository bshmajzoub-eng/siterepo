<?php
require_once __DIR__.'/site-settings.php';

/** Match the public pages' canonical scheme, host and installation directory. */
function site_sitemap_base_url($server) {
    $host=$server['HTTP_HOST']??'';
    if(!is_string($host) || !preg_match('/^(?:[a-zA-Z0-9](?:[a-zA-Z0-9.-]*[a-zA-Z0-9])?)(?::[0-9]{1,5})?$/D',$host))throw new InvalidArgumentException('Invalid site host.');
    $directory=rtrim(str_replace('\\','/',dirname($server['SCRIPT_NAME']??'/sitemap.php')),'/');
    if($directory==='.')$directory='';
    if(($directory!=='' && $directory[0]!=='/') || preg_match('/[\x00-\x20?#\\\\]/',$directory) || preg_match('~(?:^|/)\.\.(?:/|$)~',$directory))throw new InvalidArgumentException('Invalid site directory.');
    $scheme=!empty($server['HTTPS']) && $server['HTTPS']!=='off'?'https':'http';
    return $scheme.'://'.$host.$directory.'/';
}

function site_sitemap_urls($settings,$base) {
    $pages=array_merge(['index','privacy'],array_keys(site_services($settings)));
    return array_values(array_unique(array_map(static function($slug)use($settings,$base){return $base.site_page_href($settings,$slug);},$pages)));
}

function site_sitemap_xml($settings,$base) {
    $doc=new DOMDocument('1.0','UTF-8');$doc->formatOutput=true;
    $namespace='http://www.sitemaps.org/schemas/sitemap/0.9';
    $root=$doc->createElementNS($namespace,'urlset');$doc->appendChild($root);
    foreach(site_sitemap_urls($settings,$base) as $href){
        $url=$doc->createElementNS($namespace,'url');$loc=$doc->createElementNS($namespace,'loc');
        $loc->appendChild($doc->createTextNode($href));$url->appendChild($loc);$root->appendChild($url);
    }
    // No guessed lastmod, frequency, priority, query tracking or manual page list.
    return $doc->saveXML();
}

/** Manage only our own marker block; all existing crawler rules remain verbatim. */
function site_sitemap_robots_text($existing,$sitemap) {
    $begin='# BEGIN ALLSERVICES SITEMAP';$end='# END ALLSERVICES SITEMAP';
    $start=substr_count($existing,$begin);$finish=substr_count($existing,$end);
    if($start!==$finish || $start>1)throw new RuntimeException('راجع علامات Sitemap غير المكتملة في robots.txt قبل إعادة المحاولة.');
    $block=$begin."\nSitemap: ".$sitemap."\n".$end;
    if($start===1){
        $pattern='~'.preg_quote($begin,'~').'[^\r\n]*\R[\s\S]*?'.preg_quote($end,'~').'~';
        $result=preg_replace_callback($pattern,static function()use($block){return $block;},$existing,1,$replaced);
        if($replaced!==1)throw new RuntimeException('راجع ترتيب علامات Sitemap في robots.txt.');
        return $result;
    }
    return $existing.($existing!=='' && !preg_match('/\R$/',$existing)?"\n":'').($existing!==''?"\n":'').$block."\n";
}

function site_sitemap_save_robots($base,$directory) {
    // robots.txt is meaningful only at the host root. Do not write above this app.
    if(parse_url($base,PHP_URL_PATH)!=='/')throw new RuntimeException('الموقع داخل مجلد فرعي: أضف سطر Sitemap المعروض إلى robots.txt في جذر الدومين، أو أرسل الخريطة مباشرة عبر Search Console.');
    $file=$directory.'/robots.txt';
    if(is_link($file) || (file_exists($file) && (!is_file($file)||filesize($file)>512000)))throw new RuntimeException('تعذر تعديل robots.txt؛ راجع نوع الملف وحجمه وصلاحياته.');
    $handle=@fopen($file,'c+b');
    if(!$handle)throw new RuntimeException('تعذر كتابة robots.txt. امنح PHP صلاحية كتابة هذا الملف أو أضف سطر Sitemap المعروض يدوياً.');
    try{
        if(!flock($handle,LOCK_EX))throw new RuntimeException('تعذر قفل ملف robots.txt.');
        $existing=stream_get_contents($handle);
        if($existing===false || strlen($existing)>512000)throw new RuntimeException('تعذر قراءة robots.txt.');
        $text=site_sitemap_robots_text($existing,$base.'sitemap.php');
        rewind($handle);
        if(fwrite($handle,$text)!==strlen($text) || !ftruncate($handle,strlen($text)) || !fflush($handle))throw new RuntimeException('تعذر إكمال حفظ robots.txt؛ راجع الملف قبل إعادة المحاولة.');
    }finally{flock($handle,LOCK_UN);fclose($handle);}
}
