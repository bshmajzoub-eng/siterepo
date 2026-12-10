<?php
require_once __DIR__.'/site-settings.php';
require_once __DIR__.'/site-central-google.php';
/** Shared by automatic public refresh and the optional CLI command. */
function site_google_sync($domain,$transport=null,$refresh=false,$now=null) {
    $domain=central_google_domain($domain);
    if(central_google_is_local($domain))throw new RuntimeException('Configure a public domain without a scheme or path');
    $domain=preg_replace('/^www\./','',$domain);
    if(!site_store_enabled())throw new RuntimeException('Signed settings must be initialized first');
    $directory=site_store_directory();$lock=fopen($directory.'/google-sync.lock','c');
    if(!$lock)throw new RuntimeException('Cannot lock Google synchronization');
    try{
        if(!flock($lock,LOCK_EX|LOCK_NB))return 'busy';
        if($refresh){
            $now=$now??time();$file=$directory.'/google-refresh.json';
            $attempt=is_file($file)?json_decode((string)@file_get_contents($file),true):null;
            if(is_array($attempt)&&($attempt['domain']??null)===$domain&&is_int($attempt['attempted_at']??null)
                &&$attempt['attempted_at']<=$now&&$attempt['attempted_at']>$now-60)return 'cached';
            // Throttle failed requests too, without adding signed history revisions.
            site_store_atomic($file,['domain'=>$domain,'attempted_at'=>$now]);
        }
        site_store_load();
        if(($GLOBALS['site_settings_storage_status']??'')!=='verified')throw new RuntimeException('Settings database is not verified');
        $endpoint=central_google_endpoint();
        if($endpoint==='')throw new RuntimeException('Site is not linked to the Mntsher panel');
        $response=($transport??'central_google_http')($endpoint.'?domain='.rawurlencode($domain));
        $values=central_google_complete_values($response);
        if($values===null)throw new RuntimeException('Panel unavailable or invalid response; previous settings retained');
        $changed=site_store_save(null,'google-sync',static function($current)use($domain,$values){
            $stored=$current['central_google']??[];
            if(($stored['domain']??null)===$domain&&($stored['values']??null)===$values)return null;
            $current['central_google']=['domain'=>$domain,'values'=>$values,'synced_at'=>gmdate('c')];
            return $current;
        });
        return $changed?'updated':'unchanged';
    }finally{flock($lock,LOCK_UN);fclose($lock);}
}
