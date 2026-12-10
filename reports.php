<?php
require_once __DIR__.'/report-access.php';
report_access_headers();
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') { http_response_code(405); header('Allow: GET'); exit; }
header('Location: view_clicks.php', true, 303);
exit;