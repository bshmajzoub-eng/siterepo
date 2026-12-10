<?php
require_once __DIR__.'/report-access.php';reports_require_access();
require_once __DIR__.'/analytics-data.php';
[$filters,$errors]=analytics_filters(['start_date'=>$_GET['start_date']??date('Y-m-d',strtotime('-30 days')),'end_date'=>$_GET['end_date']??date('Y-m-d')]);
if($errors){http_response_code(422);echo 'اختر فترة صحيحة.';exit;}
include __DIR__.'/admin_user_pass.php';
$conn=new mysqli($servername,$username,$password,$dbname);$conn->set_charset('utf8mb4');
$start_date=$filters['start_date'];$end_date=$filters['end_date'];$category=analytics_type_sql();$counted=analytics_counted_condition($conn);
function chart_daily_rows($db,$category,$counted,$start,$end,$type){return analytics_query($db,"SELECT DATE(click_time) AS date,COUNT(*) AS clicks FROM clicks WHERE click_time>=? AND click_time<DATE_ADD(?,INTERVAL 1 DAY) AND ($category)=? AND $counted GROUP BY DATE(click_time) ORDER BY date",[$start.' 00:00:00',$end,$type]);}
$call=chart_daily_rows($conn,$category,$counted,$start_date,$end_date,'call_normal');$whatsapp=chart_daily_rows($conn,$category,$counted,$start_date,$end_date,'whatsapp_normal');
$call_labels=array_column($call,'date');$call_clicks=array_column($call,'clicks');$whatsapp_labels=array_column($whatsapp,'date');$whatsapp_clicks=array_column($whatsapp,'clicks');
$call_dates=array_column(analytics_query($conn,"SELECT DISTINCT DATE(click_time) AS date FROM clicks WHERE ($category)='call_normal' AND $counted ORDER BY date"),'date');
$whatsapp_dates=array_column(analytics_query($conn,"SELECT DISTINCT DATE(click_time) AS date FROM clicks WHERE ($category)='whatsapp_normal' AND $counted ORDER BY date"),'date');
$conn->close();?>

<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>مخطط النقرات اليومية</title>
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
            max-width: 1200px;
            height: 400px;
        }
        form, .dropdowns {
            margin-bottom: 20px;
        }
        select, button, input[type="date"] {
            padding: 8px;
            margin: 5px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }
        button {
            background-color: #4CAF50;
            color: white;
            cursor: pointer;
        }
        button:hover {
            background-color: #45a049;
        }
    </style>
</head>
<body>
    <h1>مخطط النقرات للفترة من <?php echo htmlspecialchars($start_date); ?> إلى <?php echo htmlspecialchars($end_date); ?></h1>

    <!-- نموذج لاختيار التواريخ -->
    <form method="GET">
        <label for="start_date">من تاريخ:</label>
        <input type="date" id="start_date" name="start_date" value="<?php echo htmlspecialchars($start_date); ?>" required>
        <label for="end_date">إلى تاريخ:</label>
        <input type="date" id="end_date" name="end_date" value="<?php echo htmlspecialchars($end_date); ?>" required>
        <button type="submit">عرض المخططات</button>
    </form>

    <!-- القوائم المنسدلة -->
    <div class="dropdowns">
        <label for="callDates">تواريخ الاتصال:</label>
        <select id="callDates" onchange="redirectToDate('call')">
            <option value="">اختر تاريخ</option>
            <?php foreach ($call_dates as $date): ?>
                <option value="<?php echo $date; ?>"><?php echo $date; ?></option>
            <?php endforeach; ?>
        </select>

        <label for="whatsappDates">تواريخ الواتساب:</label>
        <select id="whatsappDates" onchange="redirectToDate('whatsapp')">
            <option value="">اختر تاريخ</option>
            <?php foreach ($whatsapp_dates as $date): ?>
                <option value="<?php echo $date; ?>"><?php echo $date; ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <canvas id="callChart"></canvas>
    <canvas id="whatsappChart"></canvas>

    <script>
        function redirectToDate(type) {
            const selectedDate = type === 'call'
                ? document.getElementById('callDates').value
                : document.getElementById('whatsappDates').value;

            if (selectedDate) {
                window.location.href = `daily_chart.php?date=${selectedDate}&type=${type}`;
            }
        }

        // بيانات Call
        const callLabels = <?php echo json_encode($call_labels); ?>;
        const callClicks = <?php echo json_encode($call_clicks); ?>;

        // بيانات WhatsApp
        const whatsappLabels = <?php echo json_encode($whatsapp_labels); ?>;
        const whatsappClicks = <?php echo json_encode($whatsapp_clicks); ?>;

        // إنشاء مخطط Call
        const callCtx = document.getElementById('callChart').getContext('2d');
        new Chart(callCtx, {
            type: 'line',
            data: {
                labels: callLabels,
                datasets: [{
                    label: 'نقرات الاتصال (Call)',
                    data: callClicks,
                    borderWidth: 2,
                    borderColor: 'red',
                    backgroundColor: 'rgba(255, 0, 0, 0.1)',
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                scales: {
                    x: {
                        title: { display: true, text: 'التاريخ' },
                        ticks: {
                            autoSkip: true,
                            maxRotation: 45,
                            minRotation: 0
                        }
                    },
                    y: {
                        title: { display: true, text: 'عدد النقرات' },
                        ticks: {
                            stepSize: 1
                        }
                    }
                },
                plugins: {
                    legend: { position: 'top' },
                    title: {
                        display: true,
                        text: 'نقرات الاتصال حسب التاريخ'
                    }
                }
            }
        });

        // إنشاء مخطط WhatsApp
        const whatsappCtx = document.getElementById('whatsappChart').getContext('2d');
        new Chart(whatsappCtx, {
            type: 'line',
            data: {
                labels: whatsappLabels,
                datasets: [{
                    label: 'نقرات الواتساب (WhatsApp)',
                    data: whatsappClicks,
                    borderWidth: 2,
                    borderColor: 'green',
                    backgroundColor: 'rgba(0, 255, 0, 0.1)',
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                scales: {
                    x: {
                        title: { display: true, text: 'التاريخ' },
                        ticks: {
                            autoSkip: true,
                            maxRotation: 45,
                            minRotation: 0
                        }
                    },
                    y: {
                        title: { display: true, text: 'عدد النقرات' },
                        ticks: {
                            stepSize: 1
                        }
                    }
                },
                plugins: {
                    legend: { position: 'top' },
                    title: {
                        display: true,
                        text: 'نقرات الواتساب حسب التاريخ'
                    }
                }
            }
        });
    </script>
</body>
</html>
