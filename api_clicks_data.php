<?php
require_once __DIR__.'/report-access.php';reports_require_access();
// الاتصال بقاعدة البيانات
include('admin_user_pass.php');

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

require_once __DIR__.'/analytics-data.php';
[$filters,$errors]=analytics_filters($_GET);
if($errors){http_response_code(422);header('Content-Type: application/json; charset=utf-8');echo json_encode(['error'=>'مرشحات غير صالحة'],JSON_UNESCAPED_UNICODE);exit;}
$counted=analytics_counted_condition($conn);$status=$filters['status'];
$where=$status==='all'?'1=1':($status==='excluded'?($counted==='1=1'?'1=0':'is_excluded=1'):$counted);
$params=[];
if($filters['start_date']){$where.=' AND click_time>=?';$params[]=$filters['start_date'].' 00:00:00';}
if($filters['end_date']){$where.=' AND click_time<DATE_ADD(?,INTERVAL 1 DAY)';$params[]=$filters['end_date'];}
if($filters['type']){$where.=' AND ('.analytics_type_sql().')=?';$params[]=$filters['type'];}
$data=analytics_query($conn,'SELECT button_type,click_time AS click_datetime FROM clicks WHERE '.$where.' ORDER BY click_time ASC',$params);
// إرسال البيانات كـ JSON
header('Content-Type: application/json');
echo json_encode($data);

$conn->close();
?>
