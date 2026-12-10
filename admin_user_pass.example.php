<?php
// انسخ هذا الملف إلى admin_user_pass.php واملأ بيانات قاعدة بيانات هذا الموقع.
// الملف الحقيقي مستثنى من git ولا يُرفع.
if (getenv('KHA_LOCAL_DEV') === '1') {
    ini_set('mysqli.default_port', getenv('KHA_DB_PORT') ?: '3306');
    $servername = getenv('KHA_DB_HOST') ?: '127.0.0.1';
    $username = getenv('KHA_DB_USER') ?: 'root';
    $password = getenv('KHA_DB_PASS') ?: '';
    $dbname = getenv('KHA_DB_NAME') ?: 'kha_local_dev';
    return;
}
$servername = 'localhost';
$username = 'CHANGE_ME';
$password = 'CHANGE_ME';
$dbname = 'CHANGE_ME';
