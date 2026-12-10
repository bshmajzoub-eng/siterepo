<?php
require_once __DIR__.'/report-access.php';reports_require_access();
require_once __DIR__.'/analytics-data.php';
[$chartFilters,$chartErrors]=analytics_filters(['start_date'=>$_GET['date']??date('Y-m-d')]);
if($chartErrors){http_response_code(422);echo 'اختر تاريخاً صحيحاً.';exit;}
// الاتصال بقاعدة البيانات
include('admin_user_pass.php');

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// الحصول على البيانات من GET
$type = $_GET['type'] ?? 'call'; // نوع الزر (call أو whatsapp)، الافتراضي 'call'
$date = $chartFilters['start_date'];

// التحقق من النوع المدخل لتجنب أي هجوم
$allowed_types = ['call', 'whatsapp'];
if (!in_array($type, $allowed_types)) {
    die("Invalid button type.");
}

// جلب بيانات النقرات لليوم المحدد
$category=analytics_type_sql();
$counted=analytics_counted_condition($conn);
$sql = "
    SELECT HOUR(click_time) AS hour, COUNT(*) AS clicks
    FROM clicks
    WHERE click_time >= ? AND click_time < DATE_ADD(?, INTERVAL 1 DAY) AND ($category) = ? AND $counted
    GROUP BY HOUR(click_time)
    ORDER BY HOUR(click_time) ASC
";
$statement=$conn->prepare($sql);$start=$date.' 00:00:00';$mappedType=$type.'_normal';
$statement->bind_param('sss',$start,$date,$mappedType);$statement->execute();$result=$statement->get_result();
$hours = [];
$clicks = [];
while ($row = $result->fetch_assoc()) {
    $hours[] = $row['hour'] . ":00"; // تحويل الساعة إلى تنسيق الوقت
    $clicks[] = $row['clicks'];
}

$statement->close();$conn->close();
?>

<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>مخطط نقرات يوم <?php echo htmlspecialchars($date); ?></title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body {
            font-family: Arial, sans-serif;
            direction: rtl;
            text-align: center;
            margin: 20px;
        }
        h1 {
            margin-bottom: 20px;
        }
        canvas {
            margin: 20px auto;
            max-width: 800px;
            height: 400px;
        }
        button {
            padding: 10px 20px;
            background-color: #4CAF50;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            margin-top: 20px;
        }
        button:hover {
            background-color: #45a049;
        }
    </style>
</head>
<body>
    <h1>مخطط نقرات <?php echo ($type === 'call' ? 'الاتصال' : 'الواتساب'); ?> ليوم <?php echo htmlspecialchars($date); ?></h1>

    <canvas id="dailyChart"></canvas>

    <button onclick="goBack()">العودة إلى الصفحة السابقة</button>

    <script>
        // بيانات المخطط
        const labels = <?php echo json_encode($hours); ?>;
        const data = <?php echo json_encode($clicks); ?>;

        // إنشاء المخطط
        const ctx = document.getElementById('dailyChart').getContext('2d');
        new Chart(ctx, {
            type: 'line', // تغيير نوع المخطط إلى خطي
            data: {
                labels: labels,
                datasets: [{
                    label: 'عدد النقرات',
                    data: data,
                    borderWidth: 2,
                    borderColor: 'blue',
                    backgroundColor: 'rgba(0, 123, 255, 0.1)',
                    fill: true,
                    tension: 0.4 // منحنى سلس
                }]
            },
            options: {
                responsive: true,
                scales: {
                    x: {
                        title: { display: true, text: 'الساعة' },
                    },
                    y: {
                        title: { display: true, text: 'عدد النقرات' },
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1, // عرض الأعداد الصحيحة فقط
                            callback: function(value) {
                                return Number.isInteger(value) ? value : null;
                            }
                        }
                    }
                },
                plugins: {
                    legend: { display: false },
                    title: {
                        display: true,
                        text: 'عدد النقرات لكل ساعة'
                    }
                }
            }
        });

        // وظيفة العودة إلى الصفحة السابقة
        function goBack() {
            window.history.back();
        }
    </script>
</body>
</html>
