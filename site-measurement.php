<?php
/** Safe server-owned vocabulary; collection remains off until the container is reviewed. */
function site_measurement_context($body, $settings, $slug) {
    $activity = $settings['activity_type'] ?? 'domestic_services';
    $catalogue = site_activity_catalogue();
    if (!isset($catalogue[$activity])) return;
    $groups = array_keys($catalogue[$activity]['groups']);
    $group = $body->getAttribute('data-content-group');
    if (!in_array($group, $groups, true)) {
        $group = 'home';
        foreach ($groups as $candidate) if (strpos($slug, $candidate.'-') === 0) $group = $candidate;
    }
    $services = [];
    foreach (site_services($settings) as $id=>$label) {
        $serviceGroup = $id;
        foreach ($groups as $candidate) if ($id === $candidate || strpos($id, $candidate.'-') === 0) $serviceGroup = $candidate;
        if (in_array($serviceGroup,$groups,true)) $services[$label] = ['group'=>$serviceGroup,'period'=>substr($id,-6)==='-month'?'month':(substr($id,-5)==='-hour'?'hour':null)];
    }
    $body->setAttribute('data-measurement-context', json_encode([
        'activity_type'=>$activity, 'page_group'=>$group,
        'page_path'=>in_array($slug,['home','index'],true) ? '/index.php' : '/'.($activity === 'domestic_services' ? $slug.'.php' : 'service.php'),
        'services'=>$services, 'cities'=>array_values($settings['cities'] ?? []),
    ], JSON_UNESCAPED_SLASHES));
}
