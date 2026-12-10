<?php
// الاتصال بقاعدة البيانات
include('admin_user_pass.php');

$conn = new mysqli($servername, $username, $password, $dbname);
date_default_timezone_set('Asia/Riyadh');

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// التحقق إذا كانت الزيارة جديدة باستخدام الـ IP والجلسة
session_start();
$visitor_ip = $_SERVER['REMOTE_ADDR'];
$visit_time = date('Y-m-d H:i:s');

// التحقق من زيارات IP خلال آخر ساعتين
$two_hours_ago = date('Y-m-d H:i:s', strtotime('-2 hours'));
$stmt_check_ip = $conn->prepare('SELECT COUNT(*) AS visit_count FROM page_visits WHERE visitor_ip = ? AND visit_time >= ?');
$stmt_check_ip->bind_param('ss', $visitor_ip, $two_hours_ago);
$stmt_check_ip->execute();
$row = $stmt_check_ip->get_result()->fetch_assoc();
$stmt_check_ip->close();

// إذا لم يتم تسجيل زيارة خلال آخر ساعتين
if ($row['visit_count'] == 0) {
    require_once __DIR__.'/analytics-context.php';
    $context=analytics_context(['page_path'=>$_SERVER['REQUEST_URI']??'', 'design'=>$settings['selected_design']??null]);
    analytics_insert_event($conn,'page_visits',['visit_time'=>$visit_time,'visitor_ip'=>$visitor_ip],$context);
    $_SESSION['visited'] = true; // تحديد الزيارة في الجلسة
}

// التحقق من الجلسة لمنع التكرار اليومي
if (!isset($_SESSION['daily_visited'])) {
    $current_date = date('Y-m-d');

    // تحديث عدد الزيارات اليومية أو إدخال سجل جديد
    $stmt_daily = $conn->prepare('INSERT INTO daily_visits (visit_date, visit_count) VALUES (?, 1) ON DUPLICATE KEY UPDATE visit_count = visit_count + 1');
    $stmt_daily->bind_param('s', $current_date);
    if ($stmt_daily->execute()) {
        $_SESSION['daily_visited'] = true;
    }
    $stmt_daily->close();
}

$conn->close();
?>
