<?php
// Compatibility for the former management link; no key creation remains.
require_once __DIR__.'/admin-auth.php';
admin_require_login();
header('Location: view_clicks.php', true, 303);
exit;