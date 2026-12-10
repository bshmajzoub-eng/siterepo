<?php
require_once __DIR__ . '/site-activities.php';
function site_activity_asset($activityId,$groupId,$icon=false) {
    if (site_activity_group($activityId,$groupId)===null || $activityId==='domestic_services') throw new InvalidArgumentException('Unknown activity asset.');
    if ($activityId==='custom_service') return 'assets/activities/custom_service/'.($icon?'icon':'art').'.svg';
    if ($activityId==='event_cooking' && !$icon) return 'assets/activities/event_cooking/'.$groupId.'-photo.jpg';
    return 'assets/activities/'.$activityId.'/'.$groupId.($icon?'-icon':'').'.svg';
}
