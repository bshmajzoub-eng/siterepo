<?php
$page_slug = 'index';
require __DIR__ . '/site-bootstrap.php';
require __DIR__ . '/site-render.php';
echo site_render($settings, $page_slug);
