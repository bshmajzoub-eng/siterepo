<?php
// Never expose a web endpoint that can change settings.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/site-google-sync.php';
$options=getopt('',['domain:']);
$domain=$options['domain']??getenv('KHA_CENTRAL_GOOGLE_DOMAIN');
try{
    if(!is_string($domain)||$domain==='')throw new RuntimeException('Use --domain=your-domain.com or KHA_CENTRAL_GOOGLE_DOMAIN');
    echo 'Google sync: '.site_google_sync($domain).PHP_EOL;
}catch(Throwable $error){
    // Details may include SQL/connection credentials; keep output controlled.
    fwrite(STDERR,"Google sync failed. Check the configured domain, panel response, initialized private settings and database access. Previous trusted settings remain in use.\n");
    exit(1);
}
