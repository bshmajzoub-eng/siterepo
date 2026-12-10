<?php
require_once __DIR__.'/site-sitemap.php';
$method=$_SERVER['REQUEST_METHOD']??'GET';
if(!in_array($method,['GET','HEAD'],true)){http_response_code(405);header('Allow: GET, HEAD');exit;}
try{$base=site_sitemap_base_url($_SERVER);}
catch(InvalidArgumentException $e){http_response_code(400);header('Content-Type: text/plain; charset=UTF-8');exit('Invalid site URL.');}
$settings=site_load_settings();
$xml=site_sitemap_xml($settings,$base);
header('Content-Type: application/xml; charset=UTF-8');
header('Cache-Control: no-cache');
header('X-Content-Type-Options: nosniff');
if($method!=='HEAD')echo $xml;
