<?php
require_once __DIR__ . '/site-settings.php';
require_once __DIR__ . '/site-content.php';
$settings = site_load_settings();
$route=site_short_resolve($settings,$page_slug,$_SERVER,$_GET);
if(isset($route['status'])){
    http_response_code($route['status']);
    if(isset($route['location']))header('Location: '.$route['location'],true,301);
    else{header('Content-Type: text/html; charset=UTF-8');echo '<!doctype html><html lang="ar" dir="rtl"><meta charset="utf-8"><title>الصفحة غير متاحة</title><h1>هذه الخدمة غير متاحة</h1><a href="index.php">الرئيسية</a></html>';}
    exit;
}
$page_slug=$route['slug'];
if (basename($_SERVER['SCRIPT_NAME'] ?? '') === 'service.php' && empty($route['clean'])) {
    if (!is_string($_GET['activity'] ?? null) || $_GET['activity'] !== $settings['activity_type'] || $settings['activity_type']==='domestic_services' || !isset(site_services($settings)[$page_slug])) $page_slug = '';
}
if ($page_slug !== 'index' && $page_slug !== 'privacy' && !isset(site_services($settings)[$page_slug])) {
    header('Location: index.php', true, 302);
    exit;
}
require_once __DIR__ . '/visits-config.php';
require_once __DIR__.'/traffic.php';
$GLOBALS['traffic_view_token']=traffic_record_visit($_SERVER,$_GET);
