<?php
/**
 * Handlers for the Mntsher panel API (entry point: api/panel.php). Every handler returns [status, payload]; nothing
 * here prints or exits, so the same code is exercised by tests/run.php.
 *
 *   GET  ?r=status      code and settings revision, who wrote it last, storage health
 *   GET  ?r=catalogue   activities, groups, editable pages and fields the panel may fill in
 *   PUT  ?r=settings    replaces the site's settings (validated by the same rules as the admin form)
 *   GET  ?r=stats&from=&to=   visits and call/WhatsApp taps per UTC hour
 *   POST ?r=login       a one-time token that signs the panel's owner into the admin pages (admin-magic.php)
 */
require_once __DIR__.'/site-settings.php';
require_once __DIR__.'/site-panel-auth.php';
require_once __DIR__.'/admin-auth.php';

const PANEL_API_VERSION = 1;
const PANEL_MAX_BODY = 1048576;
const PANEL_MAX_RANGE_DAYS = 62;

function panel_code_version() {
    $file = __DIR__.'/VERSION';
    return is_file($file) ? trim((string) file_get_contents($file)) : 'unknown';
}

function panel_error($status, $code, $message = '', $extra = []) {
    return [$status, ['error' => $code, 'message' => $message] + $extra];
}

/** @return array{0:int,1:array} */
function panel_api_dispatch($server, $body, $now = null) {
    if (strlen($body) > PANEL_MAX_BODY) return panel_error(413, 'too_large');
    [$status, $code] = panel_authenticate($server, $body, $now);
    if ($status !== 200) return panel_error($status, $code);
    $method = strtoupper($server['REQUEST_METHOD'] ?? 'GET');
    parse_str((string) ($server['QUERY_STRING'] ?? ''), $query);
    $route = is_string($query['r'] ?? null) ? $query['r'] : '';
    try {
        if ($route === 'status' && $method === 'GET') return panel_handle_status();
        if ($route === 'catalogue' && $method === 'GET') return panel_handle_catalogue();
        if ($route === 'settings' && $method === 'PUT') return panel_handle_settings($body, $server);
        if ($route === 'stats' && $method === 'GET') return panel_handle_stats($query);
        if ($route === 'login' && $method === 'POST') return panel_handle_login();
    } catch (Throwable $error) {
        error_log('[panel] '.$route.' failed: '.get_class($error));
        return panel_error(500, 'internal_error');
    }
    return panel_error(404, 'unknown_route');
}

function panel_state() {
    $key = site_store_key();
    return site_store_state($key);
}

function panel_last_source($revision) {
    try {
        $db = site_store_db();
        try {
            $stmt = $db->prepare('SELECT source FROM site_settings_history WHERE revision = ?');
            $stmt->bind_param('i', $revision);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            return is_array($row) ? (string) $row['source'] : null;
        } finally { $db->close(); }
    } catch (Throwable $error) { return null; }
}

function panel_handle_status() {
    $settings = site_load_settings();
    $state = panel_state();
    $revision = (int) $state['revision'];
    return [200, [
        'api_version' => PANEL_API_VERSION,
        'code_version' => panel_code_version(),
        'revision' => $revision,
        'last_source' => panel_last_source($revision),
        'storage' => $GLOBALS['site_settings_storage_status'] ?? 'unknown',
        'activity_type' => $settings['activity_type'],
        'client_name' => $settings['client_name'],
        'host' => (string) ($_SERVER['HTTP_HOST'] ?? ''),
        'time' => gmdate('c'),
    ]];
}

function panel_handle_catalogue() {
    $activities = [];
    foreach (site_activity_catalogue() as $id => $activity) {
        $groups = [];
        foreach ($activity['groups'] as $groupId => $group) $groups[] = ['id' => $groupId, 'label' => $group['label'], 'keywords' => $group['keywords']];
        $options = [];
        foreach ($activity['options'] as $key => $option) $options[$key] = ['label' => $option['label'], 'type' => $option['type'], 'choices' => $option['choices'] ?? null, 'default' => $option['default']];
        $activities[] = [
            'id' => $id, 'label' => $activity['label'], 'dynamic_groups' => $id === 'custom_service',
            'groups' => $groups, 'options' => $options, 'pages' => site_editable_pages($id),
        ];
    }
    $fields = [];
    foreach (site_page_edit_fields() as $key => [$label, $max]) $fields[$key] = ['label' => $label, 'max' => $max];
    return [200, [
        'api_version' => PANEL_API_VERSION, 'activities' => $activities, 'page_fields' => $fields,
        'sections' => site_page_sections(),
        'designs' => array_merge(['newdesign', 'khadimat2', 'khadimat3', 'legacy.php'], array_keys(site_finance_designs())),
        'colors' => ['brown', 'purple', 'blue', 'green', 'red', 'pink'],
        'finance_designs' => array_map(static fn ($design) => array_keys($design['colors']), site_finance_designs()),
    ]];
}

/** Audit findings that make a page unusable as an ad landing page; the rest are reported as warnings. */
function panel_blocking_issue($issue) {
    return in_array($issue['code'] ?? '', ['missing', 'placeholder', 'heading_count'], true);
}

function panel_handle_settings($body, $server) {
    try { $payload = json_decode($body, true, 32, JSON_THROW_ON_ERROR); }
    catch (Throwable $error) { return panel_error(400, 'invalid_json'); }
    if (!is_array($payload) || array_is_list($payload)) return panel_error(400, 'invalid_json');

    $current = site_load_settings();
    $state = panel_state();
    $expected = $payload['expected_revision'] ?? null;
    if ($expected !== null && (!is_int($expected) || $expected !== (int) $state['revision'])) {
        return panel_error(409, 'revision_conflict', 'الموقع تغيّر منذ آخر إرسال.', ['revision' => (int) $state['revision'], 'last_source' => panel_last_source((int) $state['revision'])]);
    }

    $strings = ['client_name', 'phone_number', 'phone_number2', 'additional_phone_number', 'additional_whatsapp_number', 'about', 'address', 'meta_name'];
    $keep = ['verification', 'business_address', 'working_hours', 'license_number', 'selected_design', 'colorpage', 'service_period', 'nationality', 'worker_label', 'service_kind'];
    $input = ['group_selection_explicit' => '1', 'content_selection' => 'auto', 'content_mode' => is_string($payload['content_mode'] ?? null) ? $payload['content_mode'] : 'manual'];
    foreach (['activity_type', 'primary_group'] as $key) $input[$key] = $payload[$key] ?? null;
    $input['selected_groups'] = $payload['selected_groups'] ?? null;
    $input['activity_options'] = $payload['activity_options'] ?? [];
    foreach ($strings as $key) $input[$key] = $payload[$key] ?? '';
    foreach ($keep as $key) $input[$key] = $payload[$key] ?? $current[$key];
    $input['cities'] = $payload['cities'] ?? [];
    if (!empty($payload['all_cities'])) $input['all_cities'] = '1';
    $input['custom_groups'] = $payload['custom_groups'] ?? [];
    if (array_key_exists('finance', $payload)) $input['finance'] = $payload['finance'];
    if (array_key_exists('page_edits', $payload)) {
        if (!is_array($payload['page_edits'])) return panel_error(422, 'invalid_settings', '', ['errors' => ['بيانات الصفحات غير صحيحة.']]);
        $input['page_edits_json'] = json_encode((object) $payload['page_edits'], JSON_UNESCAPED_UNICODE);
    }

    [$settings, $errors] = site_validate_settings($input, $current);
    if ($errors) return panel_error(422, 'invalid_settings', '', ['errors' => $errors]);

    // A site is only worth publishing when every page has its own, complete text.
    require_once __DIR__.'/site-content-audit.php';
    $audit = site_content_audit($settings);
    $blocking = array_values(array_filter($audit['issues'], 'panel_blocking_issue'));
    $report = ['issue_count' => $audit['issue_count'], 'issues' => $audit['issues']];
    if ($blocking) return panel_error(422, 'content_audit_failed', 'الصفحات فيها نقص يمنع نشرها.', ['audit' => $report]);

    $GLOBALS['site_settings_save_source'] = 'panel';
    if (!site_save_settings($settings)) return panel_error(503, 'save_failed', 'تعذر حفظ الإعدادات.');
    $saved = panel_state();

    $host = (string) ($server['HTTP_HOST'] ?? '');
    $pages = [['slug' => 'index', 'path' => 'index.php']];
    foreach (site_services($settings) as $slug => $label) $pages[] = ['slug' => $slug, 'label' => $label, 'path' => site_page_href($settings, $slug)];
    $pages[] = ['slug' => 'privacy', 'path' => 'privacy.php'];
    return [200, ['revision' => (int) $saved['revision'], 'host' => $host, 'pages' => $pages, 'audit' => $report]];
}

function panel_handle_login() {
    if (admin_auth_credentials() === null) return panel_error(409, 'no_admin_login', 'دخول المسؤول غير مهيأ على هذا الموقع.');
    return [200, ['token' => panel_login_issue(), 'expires_in' => PANEL_LOGIN_SECONDS]];
}

function panel_parse_utc($value) {
    if (!is_string($value)) return null;
    $time = date_create_immutable($value, new DateTimeZone('UTC'));
    return $time === false ? null : $time->setTimezone(new DateTimeZone('UTC'));
}

function panel_handle_stats($query) {
    $from = panel_parse_utc($query['from'] ?? null);
    $to = panel_parse_utc($query['to'] ?? null);
    if ($from === null || $to === null || $to <= $from) return panel_error(422, 'invalid_range');
    if ($to->getTimestamp() - $from->getTimestamp() > PANEL_MAX_RANGE_DAYS * 86400) return panel_error(422, 'range_too_long');
    $start = $from->format('Y-m-d H:i:s');
    $end = $to->format('Y-m-d H:i:s');
    $rows = [];
    $db = null;
    try {
        $db = traffic_db();
        $stmt = $db->prepare("SELECT DATE_FORMAT(visited_at,'%Y-%m-%d %H:00:00') AS h, COUNT(*) AS visits, SUM(COALESCE(click_id,'')<>'') AS with_click_id FROM traffic_visits WHERE visited_at >= ? AND visited_at < ? GROUP BY h");
        $stmt->bind_param('ss', $start, $end);
        $stmt->execute();
        foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
            $rows[$row['h']] = ['hour' => $row['h'], 'visits' => (int) $row['visits'], 'visits_with_click_id' => (int) $row['with_click_id'], 'calls' => 0, 'whatsapp' => 0, 'excluded' => 0, 'taps_with_click_id' => 0];
        }
        $stmt->close();
        $stmt = $db->prepare("SELECT DATE_FORMAT(a.clicked_at,'%Y-%m-%d %H:00:00') AS h,
                SUM(a.is_excluded=0 AND a.action_type LIKE 'call%') AS calls,
                SUM(a.is_excluded=0 AND a.action_type LIKE 'whatsapp%') AS whatsapp,
                SUM(a.is_excluded=1) AS excluded,
                SUM(a.is_excluded=0 AND COALESCE(v.click_id,'')<>'') AS with_click_id
            FROM traffic_actions a JOIN traffic_visits v ON v.id = a.visit_id
            WHERE a.clicked_at >= ? AND a.clicked_at < ? GROUP BY h");
        $stmt->bind_param('ss', $start, $end);
        $stmt->execute();
        foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
            $rows[$row['h']] ??= ['hour' => $row['h'], 'visits' => 0, 'visits_with_click_id' => 0, 'calls' => 0, 'whatsapp' => 0, 'excluded' => 0, 'taps_with_click_id' => 0];
            $rows[$row['h']]['calls'] = (int) $row['calls'];
            $rows[$row['h']]['whatsapp'] = (int) $row['whatsapp'];
            $rows[$row['h']]['excluded'] = (int) $row['excluded'];
            $rows[$row['h']]['taps_with_click_id'] = (int) $row['with_click_id'];
        }
        $stmt->close();
    } catch (Throwable $error) {
        error_log('[panel] stats_unavailable');
        return panel_error(503, 'stats_unavailable');
    } finally {
        if ($db instanceof mysqli) $db->close();
    }
    ksort($rows);
    $rows = array_values($rows);
    $totals = ['visits' => 0, 'calls' => 0, 'whatsapp' => 0];
    foreach ($rows as $row) foreach ($totals as $key => $_) $totals[$key] += $row[$key];
    return [200, ['from' => $from->format('c'), 'to' => $to->format('c'), 'rows' => $rows, 'totals' => $totals]];
}
