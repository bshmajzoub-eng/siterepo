<?php
$page_slug = is_string($_GET['group'] ?? null) ? $_GET['group'] : '';
require __DIR__ . '/site-bootstrap.php';
require_once __DIR__ . '/site-render.php';
echo site_render($settings,$page_slug);
