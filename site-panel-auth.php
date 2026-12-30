<?php
/**
 * Link to the Mntsher panel and request signing.
 *
 * The link token the administrator pastes in admin-setup.php is "mntsher." + base64url(JSON {u: panel URL, k: 64-hex key}).
 * The key never leaves .private/ (next to the signed settings key). Every API request carries:
 *   X-Mntsher-Timestamp  unix seconds, accepted within 300 s
 *   X-Mntsher-Nonce      32 hex characters, accepted once
 *   X-Mntsher-Signature  hex HMAC-SHA256(key, "mntsher-v1\nMETHOD\nQUERY\nTIMESTAMP\nNONCE\nsha256(body)")
 */
require_once __DIR__.'/site-settings-store.php';
require_once __DIR__.'/traffic.php';

const PANEL_SIGNATURE_WINDOW = 300;
const PANEL_NONCE_KEEP = 600;
const PANEL_LOGIN_SECONDS = 60;

function panel_link_path() {
    return site_store_directory().'/panel.json';
}

/** @return array{url:string,key:string}|null */
function panel_link() {
    try {
        $file = panel_link_path();
        if (!is_file($file)) return null;
        $data = site_store_read_json($file);
    } catch (Throwable $error) { return null; }
    $key = $data['key'] ?? null;
    $url = $data['url'] ?? null;
    if (!is_string($key) || !preg_match('/^[a-f0-9]{64}$/D', $key) || !is_string($url) || panel_url_valid($url) === false) return null;
    return ['url' => $url, 'key' => $key];
}

function panel_url_valid($url) {
    $parts = parse_url($url);
    if ($parts === false || empty($parts['host']) || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) return false;
    $scheme = $parts['scheme'] ?? '';
    return $scheme === 'https' || ($scheme === 'http' && getenv('KHA_LOCAL_DEV') === '1');
}

/** Parses the pasted token. Returns [link|null, error message|null]. */
function panel_parse_link_token($token) {
    $token = trim((string) $token);
    if (strpos($token, 'mntsher.') !== 0) return [null, 'الرمز غير صحيح: يجب أن يبدأ بـ mntsher.'];
    $json = base64_decode(strtr(substr($token, 8), '-_', '+/'), true);
    $data = $json === false ? null : json_decode($json, true);
    if (!is_array($data) || !is_string($data['u'] ?? null) || !is_string($data['k'] ?? null)) return [null, 'الرمز غير صحيح أو ناقص.'];
    $key = strtolower($data['k']);
    $url = rtrim($data['u'], '/');
    if (!preg_match('/^[a-f0-9]{64}$/D', $key)) return [null, 'مفتاح الربط غير صحيح.'];
    if (!panel_url_valid($url)) return [null, 'عنوان منتشر يجب أن يكون https.'];
    return [['url' => $url, 'key' => $key], null];
}

function panel_link_save($link) {
    $directory = site_store_directory();
    site_store_atomic($directory.'/panel.json', ['url' => $link['url'], 'key' => $link['key'], 'linked_at' => gmdate('c')]);
    @chmod($directory.'/panel.json', 0600);
}

function panel_signature($key, $method, $query, $timestamp, $nonce, $body) {
    return hash_hmac('sha256', implode("\n", ['mntsher-v1', strtoupper($method), $query, $timestamp, $nonce, hash('sha256', $body)]), $key);
}

function panel_nonce_db() {
    $db = traffic_db();
    $db->query('CREATE TABLE IF NOT EXISTS panel_nonces (nonce CHAR(32) PRIMARY KEY, seen_at INT UNSIGNED NOT NULL, KEY seen_idx (seen_at)) ENGINE=InnoDB');
    return $db;
}

/**
 * @param array $server $_SERVER-like
 * @return array{0:int,1:string} HTTP status and a short machine code; 200 means the request is authentic and new
 */
function panel_authenticate($server, $body, $now = null, $db = null) {
    $link = panel_link();
    if ($link === null) return [404, 'not_linked'];
    $now = $now ?? time();
    $timestamp = $server['HTTP_X_MNTSHER_TIMESTAMP'] ?? '';
    $nonce = $server['HTTP_X_MNTSHER_NONCE'] ?? '';
    $signature = $server['HTTP_X_MNTSHER_SIGNATURE'] ?? '';
    if (!is_string($timestamp) || !preg_match('/^\d{10}$/D', $timestamp)) return [401, 'bad_timestamp'];
    if (!is_string($nonce) || !preg_match('/^[a-f0-9]{32}$/D', $nonce)) return [401, 'bad_nonce'];
    if (!is_string($signature) || !preg_match('/^[a-f0-9]{64}$/D', $signature)) return [401, 'bad_signature'];
    if (abs($now - (int) $timestamp) > PANEL_SIGNATURE_WINDOW) return [401, 'expired'];
    $expected = panel_signature($link['key'], $server['REQUEST_METHOD'] ?? 'GET', (string) ($server['QUERY_STRING'] ?? ''), $timestamp, $nonce, $body);
    if (!hash_equals($expected, $signature)) return [401, 'bad_signature'];
    // Only a request with a valid signature may spend a nonce, so strangers cannot fill the table.
    $own = $db === null;
    try {
        $db = $db ?? panel_nonce_db();
        $stmt = $db->prepare('DELETE FROM panel_nonces WHERE seen_at < ?');
        $cutoff = $now - PANEL_NONCE_KEEP;
        $stmt->bind_param('i', $cutoff);
        $stmt->execute();
        $stmt->close();
        $stmt = $db->prepare('INSERT IGNORE INTO panel_nonces(nonce, seen_at) VALUES (?, ?)');
        $stmt->bind_param('si', $nonce, $now);
        $stmt->execute();
        $fresh = $stmt->affected_rows === 1;
        $stmt->close();
    } catch (Throwable $error) {
        error_log('[panel] nonce_store_unavailable');
        return [503, 'nonce_store_unavailable'];
    } finally {
        if ($own && $db instanceof mysqli) $db->close();
    }
    return $fresh ? [200, 'ok'] : [401, 'replayed'];
}

function panel_login_db() {
    $db = traffic_db();
    $db->query('CREATE TABLE IF NOT EXISTS panel_logins (token_hash CHAR(64) PRIMARY KEY, expires_at INT UNSIGNED NOT NULL) ENGINE=InnoDB');
    return $db;
}

/** A one-time sign-in token for the panel. Only its hash is kept, so reading the table does not sign anyone in. */
function panel_login_issue($now = null) {
    $now = $now ?? time();
    $token = bin2hex(random_bytes(32));
    $hash = hash('sha256', $token);
    $expires = $now + PANEL_LOGIN_SECONDS;
    $db = panel_login_db();
    try {
        $stmt = $db->prepare('DELETE FROM panel_logins WHERE expires_at < ?');
        $stmt->bind_param('i', $now);
        $stmt->execute();
        $stmt->close();
        $stmt = $db->prepare('INSERT INTO panel_logins(token_hash, expires_at) VALUES (?, ?)');
        $stmt->bind_param('si', $hash, $expires);
        $stmt->execute();
        $stmt->close();
    } finally { $db->close(); }
    return $token;
}

/** True once per token: the row is deleted by the same statement that finds it. */
function panel_login_consume($token, $now = null) {
    if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/D', $token)) return false;
    $now = $now ?? time();
    $hash = hash('sha256', $token);
    try {
        $db = panel_login_db();
        try {
            $stmt = $db->prepare('DELETE FROM panel_logins WHERE token_hash = ? AND expires_at >= ?');
            $stmt->bind_param('si', $hash, $now);
            $stmt->execute();
            $used = $stmt->affected_rows === 1;
            $stmt->close();
            return $used;
        } finally { $db->close(); }
    } catch (Throwable $error) {
        error_log('[panel] login_store_unavailable');
        return false;
    }
}
