<?php
require_once __DIR__.'/analytics-click-tracking.php';
/** Shared read-only queries. Identifiers below are fixed, user filters are bound. */
function analytics_types() {
    return ['call_normal'=>'اتصال عادي','call_fab'=>'اتصال عائم','whatsapp_normal'=>'واتساب عادي','whatsapp_fab'=>'واتساب عائم','other'=>'فئات أخرى'];
}
function analytics_type_sql() {
    return "CASE button_type WHEN 'call' THEN 'call_normal' WHEN 'زر اتصال عادي' THEN 'call_normal' WHEN 'whatsapp' THEN 'whatsapp_normal' WHEN 'زر واتس عادي' THEN 'whatsapp_normal' WHEN 'زر اتصال عائم' THEN 'call_fab' WHEN 'زر واتس عائم' THEN 'whatsapp_fab' WHEN 'call_normal' THEN 'call_normal' WHEN 'call_fab' THEN 'call_fab' WHEN 'whatsapp_normal' THEN 'whatsapp_normal' WHEN 'whatsapp_fab' THEN 'whatsapp_fab' ELSE 'other' END";
}
function analytics_filters($input) {
    $result=['start_date'=>'','end_date'=>'','type'=>'','page'=>1,'status'=>'counted'];$errors=[];
    if(!is_string($input['status']??'counted')||!in_array($input['status']??'counted',['counted','excluded','all'],true))$errors[]='اختر حالة نقرة صحيحة.';
    else $result['status']=$input['status']??'counted';
    foreach(['start_date','end_date'] as $key) {
        $value=$input[$key]??'';
        if(!is_string($value)||($value!==''&&(!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$value)||!checkdate((int)substr($value,5,2),(int)substr($value,8,2),(int)substr($value,0,4)))))$errors[]='أدخل تاريخاً صحيحاً.';
        else $result[$key]=$value;
    }
    if($result['start_date']&&$result['end_date']&&$result['start_date']>$result['end_date'])$errors[]='تاريخ البداية يجب أن يسبق النهاية.';
    $type=$input['type']??'';
    if(!is_string($type)||($type!==''&&!isset(analytics_types()[$type])))$errors[]='اختر فئة نقرة صحيحة.';else $result['type']=$type;
    $page=$input['page']??'1';
    if(!is_scalar($page)||!preg_match('/^[1-9]\d{0,6}$/D',(string)$page))$errors[]='رقم الصفحة غير صحيح.';else $result['page']=(int)$page;
    return [$result,array_values(array_unique($errors))];
}
function analytics_query($db,$sql,$params=[]) {
    $stmt=$db->prepare($sql);
    if($params)$stmt->bind_param(str_repeat('s',count($params)),...$params);
    $stmt->execute();$rows=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);$stmt->close();return $rows;
}
function analytics_columns($db,$table) {
    return array_column($db->query('SHOW COLUMNS FROM `'.$table.'`')->fetch_all(MYSQLI_ASSOC),'Field');
}
function analytics_counted_condition($db) {
    return in_array('is_excluded',analytics_columns($db,'clicks'),true)?'COALESCE(is_excluded,0)=0':'1=1';
}
function analytics_report($db,$mode,$filters,$details=false) {
    $clicks=$mode==='clicks';$table=$clicks?'clicks':'page_visits';$time=$clicks?'click_time':'visit_time';
    $where=[];$params=[];
    if($filters['start_date']){$where[]="$time >= ?";$params[]=$filters['start_date'].' 00:00:00';}
    if($filters['end_date']){$where[]="$time < DATE_ADD(?, INTERVAL 1 DAY)";$params[]=$filters['end_date'];}
    $typeSql=analytics_type_sql();
    if($clicks&&$filters['type']){$where[]="($typeSql) = ?";$params[]=$filters['type'];}
    $columns=analytics_columns($db,$table);$hasExclusions=$clicks&&in_array('is_excluded',$columns,true);
    $dedupActive=$hasExclusions&&analytics_click_dedup_ready($db);
    $status=$filters['status']??'counted';$excluded=0;$raw_total=0;
    $baseWhere=$where?' WHERE '.implode(' AND ',$where):'';
    $countedCondition=$hasExclusions?'COALESCE(is_excluded,0)=0':'1=1';
    $summary=analytics_query($db,$clicks?"SELECT $typeSql AS category,SUM(CASE WHEN $countedCondition THEN 1 ELSE 0 END) AS total,COUNT(*) AS raw_total FROM $table$baseWhere GROUP BY category":"SELECT COUNT(*) AS total,COUNT(DISTINCT NULLIF(visitor_ip,'')) AS unique_ips FROM $table$baseWhere",$params);
    $where=$baseWhere;
    if($clicks&&$status!=='all')$where.=($where?' AND ':' WHERE ').($status==='excluded'?($hasExclusions?'is_excluded=1':'1=0'):$countedCondition);
    $totals=array_fill_keys(array_keys(analytics_types()),0);$total=0;$unique=0;
    if($clicks){foreach($summary as $row){$totals[$row['category']]=(int)$row['total'];$total+=(int)$row['total'];$raw_total+=(int)$row['raw_total'];}$excluded=$raw_total-$total;}
    else {$total=(int)$summary[0]['total'];$unique=(int)$summary[0]['unique_ips'];}
    $group=$clicks?"DATE($time),category":"DATE($time)";
    $count=$details?(int)analytics_query($db,"SELECT COUNT(*) AS n FROM $table$where",$params)[0]['n']:(int)analytics_query($db,"SELECT COUNT(*) AS n FROM (SELECT DATE($time) AS day".($clicks?",$typeSql AS category":"")." FROM $table$where GROUP BY $group) AS grouped_rows",$params)[0]['n'];
    $pages=max(1,(int)ceil($count/50));$page=min($filters['page'],$pages);$offset=($page-1)*50;
    if($details) {
        $extra='';
        foreach(array_merge(['page_path','button_location','design'],$clicks?['visitor_ip','is_excluded','exclusion_reason','duplicate_of','dedup_checked']:[]) as $column)$extra.=','.((in_array($column,$columns,true))?'`'.$column.'`':'NULL').' AS '.$column;
        $tie=in_array('id',$columns,true)?'id DESC':($clicks?'button_type ASC':'visitor_ip ASC');
        $rows=analytics_query($db,"SELECT $time AS time".($clicks?",button_type,$typeSql AS category":',visitor_ip')."$extra FROM $table$where ORDER BY $time DESC,$tie LIMIT 50 OFFSET $offset",$params);
    } else $rows=analytics_query($db,"SELECT DATE($time) AS day,COUNT(*) AS total".($clicks?",$typeSql AS category":",COUNT(DISTINCT NULLIF(visitor_ip,'')) AS unique_ips")." FROM $table$where GROUP BY $group ORDER BY day DESC".($clicks?',category':'')." LIMIT 50 OFFSET $offset",$params);
    return compact('rows','totals','total','unique','count','page','pages','excluded','raw_total','dedupActive');
}
