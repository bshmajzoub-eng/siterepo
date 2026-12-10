<?php
/**
 * Reports contain visitor addresses and click details, so they need the administrator's login.
 * Set KHA_PUBLIC_REPORTS=1 in the server environment to keep them open to anyone with the link.
 * The Mntsher panel reads the same numbers through the signed API (api/panel.php), not through these pages.
 */
function report_access_headers() {
    header('Cache-Control: private, no-store');
    header('Referrer-Policy: no-referrer');
    header('X-Robots-Tag: noindex, nofollow, noarchive');
}
function reports_require_access() {
    report_access_headers();
    if (getenv('KHA_PUBLIC_REPORTS') === '1') return;
    require_once __DIR__.'/admin-auth.php';
    admin_require_login();
}
