<?php
require_once __DIR__.'/analytics-data.php';
function analytics_export_rows($db,$mode,$filters) {
    $clicks=$mode==='clicks';$table=$clicks?'clicks':'page_visits';$time=$clicks?'click_time':'visit_time';$where=[];$params=[];
    if($filters['start_date']){$where[]="$time>=?";$params[]=$filters['start_date'].' 00:00:00';}
    if($filters['end_date']){$where[]="$time<DATE_ADD(?,INTERVAL 1 DAY)";$params[]=$filters['end_date'];}
    $category=analytics_type_sql();
    if($clicks){
        if($filters['type']){$where[]="($category)=?";$params[]=$filters['type'];}
        $counted=analytics_counted_condition($db);$status=$filters['status']??'counted';
        if($status!=='all')$where[]=$status==='excluded'?($counted==='1=1'?'1=0':'is_excluded=1'):$counted;
    }
    $where=$where?' WHERE '.implode(' AND ',$where):'';
    $rows=analytics_query($db,"SELECT DATE($time) AS day,COUNT(*) AS total".($clicks?",$category AS category":"")." FROM $table$where GROUP BY DATE($time)".($clicks?',category':'')." ORDER BY day ASC".($clicks?',category':'')." LIMIT 10001",$params);
    if(count($rows)>10000)throw new LengthException('Choose a smaller report period');
    return $rows;
}
