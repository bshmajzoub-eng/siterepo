<?php
/** Domain-scoped Google settings. No client request can choose the upstream URL. */
function central_google_endpoint() {
    // The panel the administrator linked in admin-setup.php; no linked panel means no synchronisation.
    require_once __DIR__.'/site-panel-auth.php';
    $link=panel_link();
    return $link===null?'':$link['url'].'/api/v1/google-site-settings';
}
function central_google_domain($host) {
    if(!is_string($host)||strlen($host)>259)return null;
    $host=strtolower($host);
    if(!preg_match('/^([a-z0-9](?:[a-z0-9.-]*[a-z0-9])?)(?::[0-9]{1,5})?$/D',$host,$match))return null;
    $domain=$match[1];if(strlen($domain)>253)return null;
    foreach(explode('.',$domain) as $label)if(!preg_match('/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/D',$label))return null;
    return $domain;
}
function central_google_is_local($domain) {
    return $domain===null || strpos($domain,'.')===false || filter_var($domain,FILTER_VALIDATE_IP)!==false
        || preg_match('/\.(?:localhost|local|test|invalid|internal|example)$/D',$domain);
}
function central_google_values($data) {
    if(!is_array($data))return [];
    $result=[];
    foreach(['google_tag_manager_id'=>'/\AGTM-[A-Z0-9]+\z/','google_analytics_id'=>'/\AG-[A-Z0-9]+\z/','google_site_verification'=>'/\A[A-Za-z0-9_-]+\z/'] as $field=>$pattern) {
        $value=$data[$field]??null;
        if(is_string($value)&&strlen($value)<=($field==='google_site_verification'?255:64)&&preg_match($pattern,$value))$result[$field]=$value;
    }
    return $result;
}
function central_google_log($code) { error_log('[central-google] '.$code); }
function central_google_http($url) {
    if(!function_exists('curl_init')){central_google_log('curl_unavailable');return null;}
    $curl=curl_init($url);$body='';
    curl_setopt_array($curl,[CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>1,CURLOPT_TIMEOUT=>2,
        CURLOPT_PROTOCOLS=>CURLPROTO_HTTP|CURLPROTO_HTTPS,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,
        CURLOPT_HTTPHEADER=>['Accept: application/json'],CURLOPT_USERAGENT=>'SiteCentralGoogle/1.0',
        CURLOPT_WRITEFUNCTION=>static function($handle,$chunk)use(&$body){if(strlen($body)+strlen($chunk)>65536)return 0;$body.=$chunk;return strlen($chunk);}]);
    $success=curl_exec($curl);$status=(int)curl_getinfo($curl,CURLINFO_HTTP_CODE);curl_close($curl);
    if($success===false||$status<200||$status>=300){central_google_log('upstream_unavailable');return null;}
    try {$data=json_decode($body,true,16,JSON_THROW_ON_ERROR);}
    catch(Throwable $error){central_google_log('invalid_json');return null;}
    if(!is_array($data)||array_is_list($data)&&$data!==[]){central_google_log('unexpected_json');return null;}
    return $data;
}
/** Renew at most once per minute; other requests keep their trusted snapshot. */
function central_google_settings($domain,$options=[]) {
    $settings=($options['settings_loader']??'site_load_settings')();
    $stored=$settings['central_google']??[];
    $domain=preg_replace('/^www\./','',$domain);
    $configured=getenv('KHA_CENTRAL_GOOGLE_DOMAIN');
    $expected=$configured?preg_replace('/^www\./','',central_google_domain($configured)??''):($stored['domain']??$domain);
    if($expected!==$domain)return [];
    try{
        require_once __DIR__.'/site-google-sync.php';
        $refresh=$options['refresher']??'site_google_sync';
        $result=$refresh($domain,null,true);
        if($result==='updated'){
            // Renderer loaders hold the pre-refresh snapshot; reload committed data.
            $settings=($options['settings_reloader']??'site_load_settings')();
            $stored=$settings['central_google']??[];
        }
    }catch(Throwable $error){central_google_log('refresh_failed_using_trusted_settings');}
    if(($stored['domain']??null)!==$domain)return [];
    return central_google_complete_values($stored['values']??null)??[];
}
/** All fields must be present; null explicitly disables a field. */
function central_google_complete_values($data) {
    if(!is_array($data))return null;
    $values=[];
    foreach(['google_tag_manager_id','google_analytics_id','google_site_verification'] as $field){
        if(!array_key_exists($field,$data))return null;
        if($data[$field]===null){$values[$field]=null;continue;}
        $clean=central_google_values([$field=>$data[$field]]);
        if(!isset($clean[$field]))return null;
        $values[$field]=$clean[$field];
    }
    return $values;
}
/** Operates on already generated public HTML. Raw HTML from the upstream is never used. */
function central_google_inject($html,$values,$managed=false) {
    $values=central_google_values($values);
    // Opt-in after the actual container has been checked: one GA delivery path.
    $reviewedGtm = getenv('KHA_MEASUREMENT_MODE') === 'reviewed_gtm';
    if ($reviewedGtm && isset($values['google_tag_manager_id'])) unset($values['google_analytics_id']);
    if((!$values&&!$managed)||!preg_match('/<head\b[^>]*>/i',$html)||!preg_match('/<body\b[^>]*>/i',$html))return $html;
    $doc=new DOMDocument('1.0','UTF-8');$previous=libxml_use_internal_errors(true);
    try {
        if(!$doc->loadHTML('<?xml encoding="UTF-8">'.$html,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING))return $html;
        $doc->encoding='UTF-8';$head=$doc->getElementsByTagName('head')->item(0);$body=$doc->getElementsByTagName('body')->item(0);
        if(!$head||!$body)return $html;
        $xp=new DOMXPath($doc);
        if($managed){
            foreach(iterator_to_array($xp->query('//*[@data-central-google] | //meta[translate(@name,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz")="google-site-verification"]')) as $node){
                if($node->parentNode)$node->parentNode->removeChild($node);
            }
        }
        $prefix=$doc->createDocumentFragment();$changed=$managed;$hasGtm=false;$hasGa=false;$hasNoScript=false;$existingGtmId=null;
        if ($reviewedGtm && isset($values['google_tag_manager_id']) && $body->getAttribute('data-measurement-enabled') !== 'true') {
            $body->setAttribute('data-measurement-enabled','true');$changed=true;
        }
        foreach($doc->getElementsByTagName('script') as $script) {
            $src=$script->getAttribute('src');$text=$script->textContent;
            if(preg_match('~(?:^|//)(?:www\.)?googletagmanager\.com/gtm\.js~i',$src)||strpos($text,'googletagmanager.com/gtm.js')!==false||$script->getAttribute('data-central-google')==='gtm') {
                $hasGtm=true;if(preg_match('/GTM-[A-Z0-9]+/',$src.' '.$text,$match))$existingGtmId=$match[0];
            }
            if(preg_match('~(?:^|//)(?:www\.)?googletagmanager\.com/gtag/js~i',$src))$hasGa=true;
        }
        foreach($doc->getElementsByTagName('iframe') as $frame)if(preg_match('~//(?:www\.)?googletagmanager\.com/ns\.html~i',$frame->getAttribute('src')))$hasNoScript=true;
        if(isset($values['google_site_verification'])) {
            $metas=iterator_to_array($xp->query('//meta[translate(@name,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz")="google-site-verification"]'));
            if(count($metas)!==1||$metas[0]->getAttribute('content')!==$values['google_site_verification']) {
                foreach($metas as $meta)$meta->parentNode->removeChild($meta);
                $meta=$doc->createElement('meta');$meta->setAttribute('name','google-site-verification');$meta->setAttribute('content',$values['google_site_verification']);$prefix->appendChild($meta);$changed=true;
            }
        }
        if(isset($values['google_tag_manager_id'])) {
            $id=$values['google_tag_manager_id'];
            if(!$hasGtm) {
                $script=$doc->createElement('script');$script->setAttribute('data-central-google','gtm');
                $script->textContent="window.dataLayer=window.dataLayer||[];window.dataLayer.push({'gtm.start':Date.now(),event:'gtm.js'});(function(){var s=document.createElement('script');s.async=true;s.src='https://www.googletagmanager.com/gtm.js?id=".$id."';document.head.appendChild(s);})();";
                $prefix->appendChild($script);$changed=true;
            }
            if(!$hasNoScript&&(!$hasGtm||$existingGtmId===$id)) {
                $noscript=$doc->createElement('noscript');$noscript->setAttribute('data-central-google','gtm');$frame=$doc->createElement('iframe');
                $frame->setAttribute('src','https://www.googletagmanager.com/ns.html?id='.$id);$frame->setAttribute('height','0');$frame->setAttribute('width','0');$frame->setAttribute('style','display:none;visibility:hidden');$frame->setAttribute('title','Google Tag Manager');$noscript->appendChild($frame);
                $body->insertBefore($noscript,$body->firstChild);$changed=true;
            }
        }
        if(isset($values['google_analytics_id'])&&!$hasGa) {
            $id=$values['google_analytics_id'];$loader=$doc->createElement('script');$loader->setAttribute('async','async');$loader->setAttribute('src','https://www.googletagmanager.com/gtag/js?id='.$id);$loader->setAttribute('data-central-google','ga-loader');$prefix->appendChild($loader);
            $script=$doc->createElement('script');$script->setAttribute('data-central-google','ga-config');$script->textContent="window.dataLayer=window.dataLayer||[];window.gtag=window.gtag||function(){window.dataLayer.push(arguments);};window.gtag('js',new Date());window.gtag('config','".$id."');";$prefix->appendChild($script);$changed=true;
        }
        if(!$changed)return $html;
        if($prefix->hasChildNodes())$head->insertBefore($prefix,$head->firstChild);
        foreach(iterator_to_array($xp->query('//processing-instruction()')) as $node)$node->parentNode->removeChild($node);
        $result=$doc->saveHTML();
        if(!headers_sent()){header_remove('Content-Length');header_remove('ETag');}
        return $result;
    } finally {libxml_clear_errors();libxml_use_internal_errors($previous);}
}
function site_central_google_html($html,$preview=false,$options=[]) {
    $server=$options['server']??$_SERVER;$domain=central_google_domain($server['HTTP_HOST']??null);
    $script=basename($server['SCRIPT_NAME']??'');
    $requestPath=parse_url($server['REQUEST_URI']??($server['SCRIPT_NAME']??''),PHP_URL_PATH)?:'';
    $privatePath=preg_match('~/(?:admin|preview)(?:/|$)~i',($server['SCRIPT_NAME']??'').' '.$requestPath);
    $allowed=$script==='index.php'||$script==='privacy.php'||$script==='service.php'||preg_match('/^(?:khadimat|shghalat|amilat|tabakhat)-(?:month|hour)\.php$/D',$script);
    $local=$options['local_dev']??(getenv('KHA_LOCAL_DEV')==='1');$enabled=$options['enabled']??(getenv('KHA_CENTRAL_GOOGLE_ENABLED')!=='0');
    $status=$options['status']??(http_response_code()?:200);$sapi=$options['sapi']??PHP_SAPI;
    if(!$enabled||$preview||$privatePath||$local||$sapi==='cli'||central_google_is_local($domain)||!$allowed||$status!==200
        ||!in_array($server['REQUEST_METHOD']??'GET',['GET','HEAD'],true)||preg_match('/\bdata-preview\s*=\s*["\x27]true["\x27]/i',$html)
        ||!preg_match('/<head\b[^>]*>/i',$html)||!preg_match('/<body\b[^>]*>/i',$html))return $html;
    foreach(headers_list() as $header)if(stripos($header,'Content-Type:')===0&&!preg_match('/^Content-Type:\s*text\/html(?:;|$)/i',$header))return $html;
    try {$values=central_google_settings($domain,$options);return central_google_inject($html,$values,$values!==[]);}
    catch(Throwable $error){central_google_log('injection_failed');return $html;}
}
