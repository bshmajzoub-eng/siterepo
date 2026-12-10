<?php
require_once __DIR__.'/site-private-paths.php';
/** Signed per-installation settings. Trust anchors never live in MySQL. */
function site_store_directory($create = false) {
    $directory = getenv('KHA_SETTINGS_PRIVATE_DIR') ?: site_private_settings_path(__DIR__);
    if ($create && !is_dir($directory)) {
        if(!is_dir(dirname($directory))&&!getenv('KHA_SETTINGS_PRIVATE_DIR')) {
            site_store_outside_public(dirname($directory));
            if(!mkdir(dirname($directory),0700)&&!is_dir(dirname($directory)))throw new RuntimeException('Private parent directory unavailable');
        }
        $parent = realpath(dirname($directory));
        if (!$parent) throw new RuntimeException('Private parent directory missing');
        site_store_outside_public($parent.'/'.basename($directory));
        if (!mkdir($directory, 0700) && !is_dir($directory)) throw new RuntimeException('Private storage unavailable');
    }
    $resolved = realpath($directory);
    if (!$resolved) throw new RuntimeException('Private storage unavailable');
    site_store_outside_public($resolved);
    return $resolved;
}
function site_store_outside_public($path) {
    $path = strtolower(str_replace('\\','/',$path));
    $public = strtolower(str_replace('\\','/',realpath(__DIR__)));
    if ($path === $public || strpos($path,$public.'/') === 0) throw new RuntimeException('Private storage must be outside the web root');
}
function site_store_enabled() {
    // Explicit development fixtures only. Missing files never select file storage.
    return !(getenv('KHA_SETTINGS_STORAGE')==='legacy'&&getenv('KHA_LOCAL_DEV')==='1');
}
function site_store_initialized() {
    if(!site_store_enabled())return true;
    try{$directory=site_store_directory();return is_file($directory.'/key.json')&&is_file($directory.'/state.json');}
    catch(Throwable $e){return false;}
}
function site_store_json($value) {
    return json_encode($value,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
}
function site_store_read_json($file) {
    if (!is_file($file) || filesize($file) > 8388608) throw new RuntimeException('Settings file unavailable');
    $value = json_decode((string)file_get_contents($file),true,512,JSON_THROW_ON_ERROR);
    if (!is_array($value)) throw new RuntimeException('Invalid settings file');
    return $value;
}
function site_store_key() {
    $value = site_store_read_json(site_store_directory().'/key.json');
    if (!is_string($value['key']??null) || !preg_match('/^[a-f0-9]{64}$/D',$value['key'])
        || !is_string($value['installation']??null) || !preg_match('/^[a-f0-9]{32}$/D',$value['installation'])) throw new RuntimeException('Invalid settings key');
    return $value;
}
function site_store_signature($revision,$payload,$key) {
    return hash_hmac('sha256','site-settings-v1|'.$key['installation'].'|'.$revision.'|'.$payload,hex2bin($key['key']));
}
function site_store_verify($record,$key) {
    if (!is_array($record) || !is_numeric($record['revision']??null) || (string)(int)$record['revision'] !== (string)$record['revision']
        || (int)$record['revision'] < 1 || !is_string($record['payload']??null) || strlen($record['payload']) > 4194304
        || !is_string($record['signature']??null) || !hash_equals(site_store_signature($record['revision'],$record['payload'],$key),$record['signature'])) return false;
    $settings = json_decode($record['payload'],true);
    return is_array($settings) ? $settings : false;
}
function site_store_state($key) {
    $state = site_store_read_json(site_store_directory().'/state.json');
    if (site_store_verify($state,$key) === false) throw new RuntimeException('Trusted settings unavailable');
    return $state;
}
function site_store_atomic($file,$value) {
    $temporary = tempnam(dirname($file),'.settings-');
    if ($temporary === false) throw new RuntimeException('Cannot create settings file');
    try {
        @chmod($temporary,0600);
        $json = site_store_json($value);
        if (file_put_contents($temporary,$json,LOCK_EX) !== strlen($json) || !rename($temporary,$file)) throw new RuntimeException('Cannot commit settings file');
    } finally { if (is_file($temporary)) @unlink($temporary); }
}
function site_store_db() {
    ob_start();try{require __DIR__.'/admin_user_pass.php';}finally{ob_end_clean();}
    $db = mysqli_init();
    $db->options(MYSQLI_OPT_CONNECT_TIMEOUT,2);
    $db->options(MYSQLI_OPT_READ_TIMEOUT,2);
    $db->real_connect($servername,$username,$password,$dbname);
    $db->set_charset('utf8mb4');
    return $db;
}
function site_store_schema($db) {
    $db->query('CREATE TABLE IF NOT EXISTS site_settings (id TINYINT UNSIGNED PRIMARY KEY, revision BIGINT UNSIGNED NOT NULL, payload LONGTEXT NOT NULL, signature CHAR(64) NOT NULL, updated_at DATETIME NOT NULL) ENGINE=InnoDB');
    $db->query('CREATE TABLE IF NOT EXISTS site_settings_history (revision BIGINT UNSIGNED PRIMARY KEY, payload LONGTEXT NOT NULL, signature CHAR(64) NOT NULL, changed_at DATETIME NOT NULL, source VARCHAR(20) NOT NULL) ENGINE=InnoDB');
}
function site_store_load() {
    $key = site_store_key();
    $state = site_store_state($key);
    $db = null;
    try {
        $db = site_store_db();
        $row = $db->query('SELECT revision,payload,signature FROM site_settings WHERE id=1')->fetch_assoc();
        $settings = site_store_verify($row,$key);
        if ($settings !== false && (string)$row['revision'] === (string)$state['revision'] && hash_equals($state['signature'],$row['signature'])) {
            $GLOBALS['site_settings_storage_status'] = 'verified';
            return $settings;
        }
        $GLOBALS['site_settings_storage_status'] = 'rejected';
    } catch (Throwable $e) { $GLOBALS['site_settings_storage_status'] = 'unavailable'; }
    finally { if ($db) $db->close(); }
    return site_store_verify($state,$key);
}
function site_store_save($settings,$source='admin',$transform=null) {
    $directory = site_store_directory();
    $lock = fopen($directory.'/write.lock','c');
    if (!$lock) throw new RuntimeException('Cannot lock settings');
    $db = null;
    try {
        if (!flock($lock,LOCK_EX)) throw new RuntimeException('Cannot lock settings');
        $key = site_store_key();
        $state = site_store_state($key);
        $current=json_decode($state['payload'],true,512,JSON_THROW_ON_ERROR);
        if($transform!==null){
            $settings=$transform($current);
            if($settings===null)return false; // No change: no new history revision.
        }elseif($source!=='google-sync'&&isset($current['central_google'])){
            // Admin saves and historical restores cannot roll back central settings.
            $settings['central_google']=$current['central_google'];
        }
        $revision = (int)$state['revision']+1;
        $payload = site_store_json($settings);
        if (strlen($payload)>4194304) throw new RuntimeException('Settings too large');
        $signature = site_store_signature($revision,$payload,$key);
        $db = site_store_db();
        $db->begin_transaction();
        $statement = $db->prepare('INSERT INTO site_settings(id,revision,payload,signature,updated_at) VALUES (1,?,?,?,NOW()) ON DUPLICATE KEY UPDATE revision=VALUES(revision),payload=VALUES(payload),signature=VALUES(signature),updated_at=NOW()');
        $statement->bind_param('iss',$revision,$payload,$signature);$statement->execute();$statement->close();
        $statement = $db->prepare('INSERT INTO site_settings_history(revision,payload,signature,changed_at,source) VALUES (?,?,?,NOW(),?) ON DUPLICATE KEY UPDATE payload=VALUES(payload),signature=VALUES(signature),changed_at=NOW(),source=VALUES(source)');
        $statement->bind_param('isss',$revision,$payload,$signature,$source);$statement->execute();$statement->close();
        $db->commit();
        // Until this atomic replacement, readers keep serving the previous trusted version.
        site_store_atomic($directory.'/state.json',['revision'=>$revision,'payload'=>$payload,'signature'=>$signature]);
        $GLOBALS['site_settings_storage_status'] = 'verified';
        return true;
    } finally { if ($db) $db->close();flock($lock,LOCK_UN);fclose($lock); }
}
function site_store_history($revision=null) {
    $key = site_store_key();$state=site_store_state($key);$db=site_store_db();
    try {
        $query = $revision===null ? 'SELECT revision,payload,signature,changed_at,source FROM site_settings_history ORDER BY revision DESC LIMIT 50' : 'SELECT revision,payload,signature,changed_at,source FROM site_settings_history WHERE revision=?';
        $statement=$db->prepare($query);
        if($revision!==null)$statement->bind_param('i',$revision);
        $statement->execute();$rows=$statement->get_result()->fetch_all(MYSQLI_ASSOC);$statement->close();
        foreach($rows as &$row) { $row['settings']=site_store_verify($row,$key);$row['valid']=$row['settings']!==false && (int)$row['revision'] <= (int)$state['revision']; }
        return $rows;
    } finally { $db->close(); }
}
