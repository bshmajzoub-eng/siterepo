<?php
require_once __DIR__.'/traffic.php';
require_once __DIR__.'/analytics-data.php';
function traffic_filters($input) {
    $today=gmdate('Y-m-d');
    [$filters,$errors]=analytics_filters(['start_date'=>$input['start_date']??gmdate('Y-m-d',time()-6*86400),'end_date'=>$input['end_date']??$today,'page'=>$input['page']??1]);
    if($filters['start_date']===''||$filters['end_date']==='')$errors[]='حدد بداية الفترة ونهايتها.';
    if(!$errors&&(strtotime($filters['end_date'])-strtotime($filters['start_date']))>365*86400)$errors[]='اختر فترة لا تتجاوز سنة.';
    $ip=$input['ip']??'';
    if(!is_string($ip)||($ip!==''&&filter_var($ip,FILTER_VALIDATE_IP)===false)){$errors[]='عنوان IP غير صالح.';$ip='';}
    $filters['ip']=$ip!==''?inet_ntop(inet_pton($ip)):'';
    $source=$input['source']??'all';if(!is_string($source)||!in_array($source,['all','tagged','untagged'],true)){$errors[]='اختر مصدراً صالحاً.';$source='all';}
    $filters['source']=$source;return [$filters,$errors];
}
function traffic_report($db,$filters) {
    $today=analytics_query($db,"SELECT COUNT(*) AS views,COUNT(DISTINCT visitor_ip) AS ips,COUNT(DISTINCT NULLIF(CONCAT(click_kind,':',click_id),':')) AS ids FROM traffic_visits WHERE visited_at>=UTC_DATE()")[0];
    $actions=analytics_query($db,'SELECT COUNT(*) AS clicks,COALESCE(SUM(is_excluded),0) AS excluded FROM traffic_actions WHERE clicked_at>=UTC_DATE()')[0];
    $hour=analytics_query($db,"SELECT visitor_ip,COUNT(*) AS views,COUNT(DISTINCT NULLIF(CONCAT(click_kind,':',click_id),':')) AS ids,COUNT(DISTINCT NULLIF(user_agent,'')) AS agents,MAX(visited_at) AS last_seen FROM traffic_visits WHERE visited_at>=UTC_TIMESTAMP()-INTERVAL 1 HOUR GROUP BY visitor_ip ORDER BY views DESC,visitor_ip LIMIT 500");
    $where='v.visited_at>=? AND v.visited_at<DATE_ADD(?,INTERVAL 1 DAY)';$params=[$filters['start_date'].' 00:00:00',$filters['end_date']];
    if($filters['ip']!==''){$where.=' AND v.visitor_ip=?';$params[]=$filters['ip'];}
    if($filters['source']!=='all')$where.=$filters['source']==='tagged'?" AND v.click_id<>''":" AND v.click_id=''";
    $count=(int)analytics_query($db,'SELECT COUNT(*) AS n FROM traffic_visits v WHERE '.$where,$params)[0]['n'];
    $pages=max(1,(int)ceil($count/50));$page=min($pages,$filters['page']);$offset=($page-1)*50;
    $rows=analytics_query($db,"SELECT v.id,v.visited_at,v.visitor_ip,v.click_id,v.click_kind,v.user_agent,v.landing_path,v.referrer_host,(SELECT COUNT(*) FROM traffic_actions a WHERE a.visit_id=v.id AND action_type IN ('call_normal','call_fab','call','call_floating')) AS calls,(SELECT COUNT(*) FROM traffic_actions a WHERE a.visit_id=v.id AND action_type IN ('whatsapp_normal','whatsapp_fab','whatsapp','whatsapp_floating')) AS whatsapp,(SELECT COALESCE(SUM(is_excluded),0) FROM traffic_actions a WHERE a.visit_id=v.id) AS excluded FROM traffic_visits v WHERE $where ORDER BY v.visited_at DESC,v.id DESC LIMIT 50 OFFSET $offset",$params);
    return compact('today','actions','hour','count','page','pages','rows');
}
function traffic_csv($value) {
    $value=(string)$value;
    return preg_match('/^[\s]*[=+@-]/u',$value)?"'".$value:$value;
}
