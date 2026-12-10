<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);

// لو عندك قيود CORS ممكن تفتحها حسب حاجتك
header('Content-Type: application/json; charset=utf-8');

include('admin_user_pass.php');

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    http_response_code(500);
    die(json_encode(["status" => "error", "message" => "Connection failed: " . $conn->connect_error], JSON_UNESCAPED_UNICODE));
}

// ✅ مهم: تأكد من الترميز لدعم العربي
$conn->set_charset('utf8mb4');
$conn->query("SET NAMES utf8mb4");
$conn->query("SET collation_connection = utf8mb4_general_ci");

if (!is_string($_GET['button_type']??null) || trim($_GET['button_type'])==='' || mb_strlen($_GET['button_type'])>100) {
    http_response_code(400);
    die(json_encode(["status" => "error", "message" => "button_type is missing"], JSON_UNESCAPED_UNICODE));
}

$button_type_raw = trim($_GET['button_type']);

// ✅ خريطة التطبيع (تقبّل عربي/إنجليزي وترجّع عربي)
$map_to_ar = [
    // إنجليزي قديم إلى عربي
    'call'             => 'زر اتصال عادي',
    'whatsapp'         => 'زر واتس عادي',
    'call_normal'      => 'زر اتصال عادي',
    'whatsapp_normal'  => 'زر واتس عادي',
    'call_fab'         => 'زر اتصال عائم',
    'whatsapp_fab'     => 'زر واتس عائم',

    // عربي كما هو
    'زر اتصال عادي'   => 'زر اتصال عادي',
    'زر واتس عادي'    => 'زر واتس عادي',
    'زر اتصال عائم'   => 'زر اتصال عائم',
    'زر واتس عائم'    => 'زر واتس عائم',
];

// خفّض النص الإنكليزي للمطابقة
$lower = mb_strtolower($button_type_raw, 'UTF-8');
$button_type = $map_to_ar[$button_type_raw] 
            ?? $map_to_ar[$lower] 
            ?? $button_type_raw; // لو قيمة جديدة، خزّنها كما هي

require_once __DIR__.'/analytics-click-tracking.php';
try {
    $result=analytics_track_click($conn,$button_type,$_SERVER,$_GET);
    require_once __DIR__.'/traffic.php';
    if(is_string($_GET['traffic_view']??null)) {
        if(session_status()!==PHP_SESSION_ACTIVE)session_start();
        traffic_record_action($conn,$_GET['traffic_view'],$button_type,$result);
    }
    echo json_encode(['status'=>'success','button_type'=>$button_type,'excluded'=>$result['excluded'],'dedup_active'=>$result['dedup_active']],JSON_UNESCAPED_UNICODE);
} catch(Throwable $error) {
    http_response_code(500);echo json_encode(['status'=>'error','message'=>'تعذر تسجيل النقرة.'],JSON_UNESCAPED_UNICODE);
} finally {$conn->close();}
