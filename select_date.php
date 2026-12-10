<?php
require_once __DIR__.'/report-access.php';reports_require_access();
// الاتصال بقاعدة البيانات
include('admin_user_pass.php');

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// جلب جميع التواريخ المتوفرة في قاعدة البيانات
$sql_dates = "SELECT DISTINCT click_date FROM daily_clicks ORDER BY click_date ASC";
$result_dates = $conn->query($sql_dates);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>اختيار التاريخ</title>
	 <link rel="stylesheet" href="css/styles.css"> <!-- رابط ملف CSS -->
</head>
<body>
    <h1>النقرات اليومية - اختيار التاريخ</h1>
    <div>
        <?php
        if ($result_dates->num_rows > 0) {
            while ($row = $result_dates->fetch_assoc()) {
                $date = $row['click_date'];
                echo "<button style='margin: 10px;'>
                        <a href='daily_clicks.php?date=$date' style='text-decoration: none; color: black;'>$date</a>
                      </button>";
            }
        } else {
            echo "<p>لا يوجد نقرات.</p>";
        }
        ?>
    </div>
</body>
</html>

<?php
$conn->close();
?>
