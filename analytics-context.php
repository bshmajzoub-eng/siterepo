<?php
function analytics_client_ip($server) {
    $ip=$server['REMOTE_ADDR']??null;
    return is_string($ip)&&filter_var($ip,FILTER_VALIDATE_IP)!==false?$ip:null;
}
/** Optional metadata: never store contact messages, arbitrary query strings or full URLs. */
function analytics_context($input) {
    $result=['page_path'=>null,'button_location'=>null,'design'=>null];
    $path=$input['page_path']??null;
    if(is_string($path)) {
        $pieces=explode('?',$path,2);
        if(preg_match('~^/(?:[a-zA-Z0-9_-]+/)*$~D',$pieces[0]))$path=$pieces[0].'index.php'.(isset($pieces[1])?'?'.$pieces[1]:'');
    }
    if(is_string($path)&&strlen($path)<=500&&preg_match('~^/(?:[a-zA-Z0-9_-]+/)*(?:index|privacy|service|(?:khadimat|shghalat|amilat|tabakhat)-(?:month|hour))\.php(?:\?[^#]*)?$~D',$path)) {
        $parts=parse_url($path);$query=[];
        if(isset($parts['query']))parse_str($parts['query'],$query);
        $safe=[];
        foreach(['activity','group'] as $key)if(isset($query[$key])&&is_string($query[$key])&&preg_match('/^[a-z_]{1,60}$/D',$query[$key]))$safe[$key]=$query[$key];
        $result['page_path']=$parts['path'].($safe?'?'.http_build_query($safe):'');
    }
    if(in_array($input['button_location']??null,['inline','floating','request_form'],true))$result['button_location']=$input['button_location'];
    if(in_array($input['design']??null,['newdesign','khadimat2','khadimat3','legacy.php'],true))$result['design']=$input['design'];
    return $result;
}
function analytics_insert_event($db,$table,$base,$context) {
    // Fixed caller-owned table/column names; older databases keep the original insert.
    if(!in_array($table,['clicks','page_visits'],true))throw new InvalidArgumentException('Invalid event table');
    $columns=array_column($db->query('SHOW COLUMNS FROM `'.$table.'`')->fetch_all(MYSQLI_ASSOC),'Field');
    foreach($context as $key=>$value)if(in_array($key,['page_path','button_location','design','visitor_ip'],true)&&in_array($key,$columns,true))$base[$key]=$value;
    $names=array_keys($base);$sql='INSERT INTO `'.$table.'` (`'.implode('`,`',$names).'`) VALUES ('.implode(',',array_fill(0,count($base),'?')).')';
    $stmt=$db->prepare($sql);$values=array_values($base);$stmt->bind_param(str_repeat('s',count($values)),...$values);$stmt->execute();$id=$db->insert_id;$stmt->close();return $id;
}
function analytics_upgrade_schema($db) {
    foreach(['clicks','page_visits'] as $table) {
        $columns=array_column($db->query('SHOW COLUMNS FROM `'.$table.'`')->fetch_all(MYSQLI_ASSOC),'Field');
        foreach(['page_path'=>'VARCHAR(500)','button_location'=>'VARCHAR(30)','design'=>'VARCHAR(40)','visitor_ip'=>'VARCHAR(45)'] as $name=>$type) {
            if($table==='page_visits'&&in_array($name,['button_location','visitor_ip'],true))continue;
            if(!in_array($name,$columns,true))$db->query("ALTER TABLE `$table` ADD COLUMN `$name` $type NULL DEFAULT NULL");
        }
    }
    $columns=array_column($db->query('SHOW COLUMNS FROM clicks')->fetch_all(MYSQLI_ASSOC),'Field');
    foreach(['is_excluded'=>'TINYINT UNSIGNED NOT NULL DEFAULT 0','exclusion_reason'=>'VARCHAR(40) NULL DEFAULT NULL','duplicate_of'=>'BIGINT NULL DEFAULT NULL','dedup_checked'=>'TINYINT UNSIGNED NOT NULL DEFAULT 0'] as $column=>$type)
        if(!in_array($column,$columns,true))$db->query("ALTER TABLE clicks ADD COLUMN `$column` $type");
    $db->query('CREATE TABLE IF NOT EXISTS click_dedup_windows (window_key CHAR(64) PRIMARY KEY,last_counted_at DATETIME NULL,last_counted_id BIGINT NULL) ENGINE=InnoDB');
    $engines=(int)$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('clicks','daily_clicks','click_dedup_windows') AND ENGINE='InnoDB'")->fetch_row()[0];
    if($engines!==3)throw new RuntimeException('Click exclusion requires InnoDB clicks, daily_clicks and click_dedup_windows tables');
}
