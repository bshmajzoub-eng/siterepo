<?php
/** Fixed, nearest-first search above this installation; never search inside its web root. */
function site_private_directories($public) {
    $directory=realpath($public);
    if($directory===false)throw new RuntimeException('Site directory unavailable');
    $result=[];
    for($level=1;$level<=4;$level++){
        $parent=dirname($directory);
        if($parent===$directory)break;
        $result[]=$parent.'/.private';$directory=$parent;
    }
    return $result;
}

function site_private_find_file($relative,$public) {
    $directories=site_private_directories($public);
    foreach($directories as $directory)if(is_file($directory.'/'.$relative))return $directory.'/'.$relative;
    return $directories[0].'/'.$relative;
}

function site_private_settings_path($public) {
    $identity=str_replace('\\','/',realpath($public));
    if(PHP_OS_FAMILY==='Windows')$identity=strtolower($identity);
    $name='site-settings-'.substr(hash('sha256',$identity),0,20);
    $directories=site_private_directories($public);
    // An existing installation directory wins even when incomplete: never silently replace its keys.
    foreach($directories as $directory)if(is_dir($directory.'/'.$name))return $directory.'/'.$name;
    foreach($directories as $directory)if(is_dir($directory))return $directory.'/'.$name;
    return $directories[0].'/'.$name;
}
