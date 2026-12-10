<?php
require_once __DIR__.'/analytics-context.php';
function analytics_click_category($type) {
    $aliases=['call'=>'call_normal','زر اتصال عادي'=>'call_normal','زر اتصال عائم'=>'call_fab','whatsapp'=>'whatsapp_normal','زر واتس عادي'=>'whatsapp_normal','زر واتس عائم'=>'whatsapp_fab'];
    return $aliases[$type]??$type;
}
function analytics_click_dedup_ready($db) {
    $columns=array_column($db->query('SHOW COLUMNS FROM clicks')->fetch_all(MYSQLI_ASSOC),'Field');
    if(array_diff(['id','visitor_ip','is_excluded','exclusion_reason','duplicate_of','dedup_checked'],$columns))return false;
    return (int)$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('clicks','daily_clicks','click_dedup_windows') AND ENGINE='InnoDB'")->fetch_row()[0]===3;
}
/** $testTime is internal test input only. HTTP callers always use the database clock. */
function analytics_track_click($db,$type,$server,$input,$testTime=null) {
    $ready=analytics_click_dedup_ready($db);$ip=analytics_client_ip($server);$excluded=false;$duplicateOf=null;$windowKey=null;
    $db->begin_transaction();
    try {
        if($ready&&$ip!==null) {
            $canonicalIp=inet_ntop(inet_pton($ip));
            $windowKey=hash('sha256',$canonicalIp.'|'.analytics_click_category($type));
            $stmt=$db->prepare('INSERT INTO click_dedup_windows(window_key) VALUES (?) ON DUPLICATE KEY UPDATE window_key=VALUES(window_key)');$stmt->bind_param('s',$windowKey);$stmt->execute();$stmt->close();
            $stmt=$db->prepare('SELECT last_counted_at,last_counted_id FROM click_dedup_windows WHERE window_key=? FOR UPDATE');$stmt->bind_param('s',$windowKey);$stmt->execute();$window=$stmt->get_result()->fetch_assoc();$stmt->close();
            $previous=$window['last_counted_at'];
            if($testTime===null){$stmt=$db->prepare('SELECT NOW() AS time,TIMESTAMPDIFF(SECOND,?,NOW()) AS age');$stmt->bind_param('s',$previous);}
            else {$stmt=$db->prepare('SELECT ? AS time,TIMESTAMPDIFF(SECOND,?,?) AS age');$stmt->bind_param('sss',$testTime,$previous,$testTime);}
            $stmt->execute();$clock=$stmt->get_result()->fetch_assoc();$stmt->close();$now=$clock['time'];
            $excluded=$clock['age']!==null&&(int)$clock['age']>=0&&(int)$clock['age']<60;
            if($excluded)$duplicateOf=$window['last_counted_id'];
        } else $now=$testTime??$db->query('SELECT NOW() AS time')->fetch_assoc()['time'];
        $base=['button_type'=>$type,'click_time'=>$now];
        if($ready)$base+=['is_excluded'=>$excluded?1:0,'exclusion_reason'=>$excluded?'repeat_ip_type_60s':null,'duplicate_of'=>$duplicateOf,'dedup_checked'=>$ip!==null?1:0];
        $id=analytics_insert_event($db,'clicks',$base,['visitor_ip'=>$ip]+analytics_context($input));
        if(!$excluded) {
            $day=substr($now,0,10);
            $stmt=$db->prepare('INSERT INTO daily_clicks(button_type,click_date,click_count) VALUES (?,?,1) ON DUPLICATE KEY UPDATE click_count=click_count+1');$stmt->bind_param('ss',$type,$day);$stmt->execute();$stmt->close();
            if($windowKey!==null){$stmt=$db->prepare('UPDATE click_dedup_windows SET last_counted_at=?,last_counted_id=? WHERE window_key=?');$stmt->bind_param('sis',$now,$id,$windowKey);$stmt->execute();$stmt->close();}
        }
        $db->commit();return ['id'=>$id,'excluded'=>$excluded,'dedup_active'=>$ready];
    }catch(Throwable $e){$db->rollback();throw $e;}
}
