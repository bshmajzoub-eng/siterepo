<?php
require_once __DIR__.'/analytics-context.php';
function traffic_db() {
    ob_start();try{require __DIR__.'/admin_user_pass.php';}finally{ob_end_clean();}
    $db=mysqli_init();$db->options(MYSQLI_OPT_CONNECT_TIMEOUT,2);$db->options(MYSQLI_OPT_READ_TIMEOUT,2);
    $db->real_connect($servername,$username,$password,$dbname);$db->set_charset('utf8mb4');return $db;
}
function traffic_schema($db) {
    $db->query("CREATE TABLE IF NOT EXISTS traffic_visits (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,visited_at DATETIME NOT NULL,visitor_ip VARCHAR(45) NOT NULL,session_key CHAR(64) NOT NULL,view_token_hash CHAR(64) NOT NULL UNIQUE,click_id VARCHAR(255) NOT NULL DEFAULT '',click_kind VARCHAR(12) NOT NULL DEFAULT '',user_agent VARCHAR(512) NOT NULL DEFAULT '',landing_path VARCHAR(500) NOT NULL DEFAULT '',referrer_host VARCHAR(255) NOT NULL DEFAULT '',INDEX ip_time(visitor_ip,visited_at),INDEX time_id(visited_at,id),INDEX session_time(session_key,visited_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $db->query('CREATE TABLE IF NOT EXISTS traffic_actions (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,visit_id BIGINT UNSIGNED NOT NULL,click_record_id BIGINT NOT NULL UNIQUE,action_type VARCHAR(30) NOT NULL,clicked_at DATETIME NOT NULL,is_excluded TINYINT UNSIGNED NOT NULL DEFAULT 0,INDEX visit_action(visit_id,clicked_at),INDEX action_time(clicked_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    // Upgrade the supplied reference schema without inventing links for historical records.
    foreach(['traffic_visits'=>['view_token_hash'=>'CHAR(64) NULL DEFAULT NULL'],'traffic_actions'=>['click_record_id'=>'BIGINT NULL DEFAULT NULL','is_excluded'=>'TINYINT UNSIGNED NOT NULL DEFAULT 0']] as $table=>$additions){
        $columns=array_column($db->query('SHOW COLUMNS FROM '.$table)->fetch_all(MYSQLI_ASSOC),'Field');
        foreach($additions as $column=>$type)if(!in_array($column,$columns,true))$db->query("ALTER TABLE $table ADD COLUMN $column $type");
    }
    foreach(['traffic_visits'=>'view_token_hash','traffic_actions'=>'click_record_id'] as $table=>$column){
        $indexes=$db->query('SHOW INDEX FROM '.$table)->fetch_all(MYSQLI_ASSOC);$unique=false;
        foreach($indexes as $index)if($index['Column_name']===$column&&(int)$index['Non_unique']===0)$unique=true;
        if(!$unique)$db->query("ALTER TABLE $table ADD UNIQUE KEY ($column)");
    }
}
function traffic_session_key() {
    return session_status()===PHP_SESSION_ACTIVE&&session_id()!==''?hash('sha256',session_id()):null;
}
function traffic_visit_data($server,$input) {
    $ip=analytics_client_ip($server);if($ip===null)return null;
    $ip=inet_ntop(inet_pton($ip));$kind='';$click='';
    foreach(['gclid','gbraid','wbraid'] as $key)if(is_string($input[$key]??null)&&preg_match('/^[A-Za-z0-9._~-]{1,255}$/D',$input[$key])){$kind=$key;$click=$input[$key];break;}
    $path=analytics_context(['page_path'=>$server['REQUEST_URI']??'/'])['page_path']??'';
    $ref=parse_url(is_string($server['HTTP_REFERER']??null)?$server['HTTP_REFERER']:'',PHP_URL_HOST);
    $ref=is_string($ref)&&preg_match('/^[a-z0-9.-]{1,253}$/iD',$ref)?strtolower($ref):'';
    $ua=mb_strcut(is_string($server['HTTP_USER_AGENT']??null)?$server['HTTP_USER_AGENT']:'',0,512,'UTF-8');
    $ua=preg_replace('/[\x00-\x1f\x7f]/','',$ua);
    return compact('ip','kind','click','path','ref','ua');
}
function traffic_record_visit($server,$input) {
    if(getenv('KHA_TRAFFIC_ENABLED')==='0'||($server['REQUEST_METHOD']??'GET')!=='GET')return null;
    $db=null;
    try {
        $session=traffic_session_key();$data=traffic_visit_data($server,$input);if($session===null||$data===null)return null;
        $db=traffic_db();$token=bin2hex(random_bytes(32));$hash=hash('sha256',$token);
        $stmt=$db->prepare('INSERT INTO traffic_visits(visited_at,visitor_ip,session_key,view_token_hash,click_id,click_kind,user_agent,landing_path,referrer_host) VALUES(UTC_TIMESTAMP(),?,?,?,?,?,?,?,?)');
        $stmt->bind_param('ssssssss',$data['ip'],$session,$hash,$data['click'],$data['kind'],$data['ua'],$data['path'],$data['ref']);$stmt->execute();$stmt->close();return $token;
    }catch(Throwable $e){error_log('[traffic] visit_unavailable');return null;}
    finally{if($db)$db->close();}
}
function traffic_attach_view($body,$preview=false) {
    if(!$preview&&is_string($GLOBALS['traffic_view_token']??null))$body->setAttribute('data-traffic-view',$GLOBALS['traffic_view_token']);
}
function traffic_record_action($db,$token,$type,$click) {
    if(getenv('KHA_TRAFFIC_ENABLED')==='0'||!is_string($token)||!preg_match('/^[a-f0-9]{64}$/D',$token))return false;
    $session=traffic_session_key();if($session===null)return false;
    $aliases=['زر اتصال عادي'=>'call_normal','زر اتصال عائم'=>'call_fab','زر واتس عادي'=>'whatsapp_normal','زر واتس عائم'=>'whatsapp_fab','call'=>'call_normal','whatsapp'=>'whatsapp_normal'];
    $type=$aliases[$type]??$type;if(!in_array($type,['call_normal','call_fab','whatsapp_normal','whatsapp_fab'],true))return false;
    try {
        $hash=hash('sha256',$token);$id=(int)$click['id'];$excluded=$click['excluded']?1:0;
        $stmt=$db->prepare('INSERT IGNORE INTO traffic_actions(visit_id,click_record_id,action_type,clicked_at,is_excluded) SELECT id,?,?,UTC_TIMESTAMP(),? FROM traffic_visits WHERE view_token_hash=? AND session_key=? AND visited_at>=UTC_TIMESTAMP()-INTERVAL 24 HOUR');
        $stmt->bind_param('isiss',$id,$type,$excluded,$hash,$session);$stmt->execute();$inserted=$stmt->affected_rows===1;$stmt->close();return $inserted;
    }catch(Throwable $e){error_log('[traffic] action_unavailable');return false;}
}
function traffic_assess($views,$ids,$agents) {
    $score=0;$reasons=[];
    foreach([[$views>=15,30,'15 مشاهدة أو أكثر خلال ساعة'],[$ids>=5,40,'5 معرّفات مختلفة أو أكثر خلال ساعة'],[$agents>=5,20,'5 قيم مختلفة لمعلومات المتصفح خلال ساعة']] as [$matches,$points,$reason])if($matches){$score+=$points;$reasons[]=$reason;}
    return [$score,$reasons];
}
