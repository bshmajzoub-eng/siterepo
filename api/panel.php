<?php
// Mntsher panel API. Only signed requests are answered; an unlinked site answers 404 to everything.
require_once __DIR__.'/../site-panel-api.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
header('X-Content-Type-Options: nosniff');

$body = (string) file_get_contents('php://input', false, null, 0, PANEL_MAX_BODY + 1);
[$status, $payload] = panel_api_dispatch($_SERVER, $body);
if ($status === 401) usleep(250000); // slows down guessing without blocking real traffic
http_response_code($status);
echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
