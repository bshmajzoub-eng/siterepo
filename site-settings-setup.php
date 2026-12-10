<?php
require_once __DIR__.'/site-settings.php';
require_once __DIR__.'/site-database-schema.php';
/** Called only by the authenticated CSRF-protected setup page or CLI. */
function site_store_initialize() {
    $GLOBALS['site_setup_stage']='private-directory';
    $directory=site_store_directory(true);$lock=fopen($directory.'/write.lock','c');$db=null;
    if(!$lock)throw new RuntimeException('Cannot lock setup');
    try{
        $GLOBALS['site_setup_stage']='private-lock';
        if(!flock($lock,LOCK_EX))throw new RuntimeException('Cannot lock setup');
        if(is_file($directory.'/key.json')||is_file($directory.'/state.json')){
            $GLOBALS['site_setup_stage']='existing-trust';
            site_store_load();
            if(($GLOBALS['site_settings_storage_status']??'')!=='verified')throw new RuntimeException('Existing store needs review');
            return 'existing';
        }
        $GLOBALS['site_setup_stage']='database-connect';
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $db=site_store_db();
        $GLOBALS['site_setup_stage']='database-schema';
        foreach(['analytics_upgrade_schema','traffic_schema'] as $required){
            if(!function_exists($required))throw new RuntimeException('Setup dependency missing: '.$required);
        }
        site_prepare_database($db);site_store_schema($db);
        $row=$db->query('SELECT revision,payload,signature FROM site_settings WHERE id=1')->fetch_assoc();
        if($row!==null){
            $GLOBALS['site_setup_stage']='restore-trust';
            // Adopt an earlier installation only after the DB and both trust files match.
            $legacy=dirname(site_private_find_file('site-settings/key.json',__DIR__));
            $key=site_store_read_json($legacy.'/key.json');$state=site_store_read_json($legacy.'/state.json');
            if(!is_string($key['key']??null)||!preg_match('/^[a-f0-9]{64}$/D',$key['key'])||!is_string($key['installation']??null)||!preg_match('/^[a-f0-9]{32}$/D',$key['installation'])
                ||site_store_verify($state,$key)===false||site_store_verify($row,$key)===false||(string)$row['revision']!==(string)$state['revision']||!hash_equals($row['signature'],$state['signature']))throw new RuntimeException('Restore matching private trust files');
            site_store_atomic($directory.'/state.json',$state);site_store_atomic($directory.'/key.json',$key);
            return 'adopted';
        }
        if((int)$db->query('SELECT COUNT(*) FROM site_settings')->fetch_row()[0]!==0||(int)$db->query('SELECT COUNT(*) FROM site_settings_history')->fetch_row()[0]!==0)throw new RuntimeException('Existing signed data needs recovery');
        $GLOBALS['site_setup_stage']='validate-config';
        $settings=site_normalize_loaded_settings(site_load_legacy_settings());
        [$clean,$errors]=site_validate_activity_settings($settings);if($errors)throw new RuntimeException('Invalid initial settings');
        $settings=array_intersect_key(array_replace($settings,$clean),site_defaults());
        $key=['installation'=>bin2hex(random_bytes(16)),'key'=>bin2hex(random_bytes(32))];$revision=1;$payload=site_store_json($settings);$signature=site_store_signature($revision,$payload,$key);
        $GLOBALS['site_setup_stage']='database-write';
        $db->begin_transaction();
        $stmt=$db->prepare('INSERT INTO site_settings(id,revision,payload,signature,updated_at) VALUES(1,?,?,?,NOW())');$stmt->bind_param('iss',$revision,$payload,$signature);$stmt->execute();$stmt->close();
        $stmt=$db->prepare("INSERT INTO site_settings_history(revision,payload,signature,changed_at,source) VALUES(?,?,?,NOW(),'migration')");$stmt->bind_param('iss',$revision,$payload,$signature);$stmt->execute();$stmt->close();
        $GLOBALS['site_setup_stage']='private-write';
        site_store_atomic($directory.'/state.json',['revision'=>$revision,'payload'=>$payload,'signature'=>$signature]);site_store_atomic($directory.'/key.json',$key);
        $GLOBALS['site_setup_stage']='database-commit';
        $db->commit();return 'initialized';
    }catch(Throwable $e){if($db)try{$db->rollback();}catch(Throwable $ignored){}throw $e;}
    finally{if($db)$db->close();flock($lock,LOCK_UN);fclose($lock);}
}

/** Controlled diagnostics for the authenticated setup page; never expose exception text. */
function site_setup_error_message(Throwable $error) {
    $stage=$GLOBALS['site_setup_stage']??'unknown';
    $messages=[
        'private-directory'=>'تعذر إنشاء أو فتح مجلد المفاتيح الخاص. تحقق من مساره وصلاحية حساب PHP للكتابة في المجلد الأب، ومن قيود open_basedir لدى الاستضافة.',
        'private-lock'=>'تعذر قفل مجلد المفاتيح. تحقق من صلاحية الكتابة وملف write.lock.',
        'database-connect'=>'تعذر الاتصال بقاعدة البيانات. راجع إعدادات admin_user_pass.php وربط مستخدم القاعدة بها في cPanel.',
        'database-schema'=>'تعذر تجهيز الجداول. تحقق من صلاحيات CREATE وALTER وSELECT وINSERT لمستخدم قاعدة البيانات.',
        'existing-trust'=>'توجد ملفات توقيع سابقة لكن لم يتم التحقق من مطابقتها للقاعدة. استعد ملفات المفتاح والنسخة السليمة المطابقة؛ لا تحذفها.',
        'restore-trust'=>'توجد إعدادات موقعة في القاعدة وتحتاج ملفات key.json وstate.json المطابقة من النسخة الاحتياطية. لن يتم استبدالها بإعدادات الملف.',
        'validate-config'=>'إعدادات admin/config.php الحالية لم تجتز التحقق. راجع النشاط والمجموعات المختارة وبيانات الموقع قبل نقلها.',
        'database-write'=>'تعذر حفظ الإعدادات في القاعدة. تحقق من صلاحيات INSERT وUPDATE ومن بنية جدولي site_settings وsite_settings_history.',
        'private-write'=>'تعذر حفظ ملفات التوقيع الخاصة. تحقق من صلاحية كتابة الملفات والمساحة المتاحة. احتفظ بأي ملفات تم إنشاؤها.',
        'database-commit'=>'تعذر اعتماد معاملة قاعدة البيانات. احتفظ بملفات التوقيع الحالية وافحص اتصال القاعدة قبل المحاولة مجدداً.'
    ];
    $dependencies=['analytics_upgrade_schema'=>'analytics-context.php','traffic_schema'=>'traffic.php'];
    foreach($dependencies as $function=>$file){
        if($error->getMessage()==='Setup dependency missing: '.$function){
            return 'ملف '.$file.' الموجود على السيرفر غير مكتمل أو من إصدار أقدم. ارفع النسخة المحدثة منه بجانب admin.php ثم أعد المحاولة. [missing-dependency / '.$file.']';
        }
    }
    if($error->getMessage()==='Click exclusion requires InnoDB clicks, daily_clicks and click_dedup_windows tables'){
        return 'تعذر تجهيز استبعاد النقرات: يجب أن تستخدم الجداول clicks وdaily_clicks وclick_dedup_windows محرك InnoDB. احتفظ بنسخة احتياطية قبل تحويل المحرك؛ لم يتم تحويل الجداول تلقائياً. [database-schema / InnoDB]';
    }
    $code=(int)$error->getCode();
    $databaseErrors=[1044=>'مستخدم قاعدة البيانات لا يملك صلاحية الوصول للقاعدة.',1045=>'تم رفض بيانات اتصال مستخدم قاعدة البيانات.',1142=>'مستخدم قاعدة البيانات لا يملك صلاحية تنفيذ العملية المطلوبة.',1143=>'صلاحيات أحد أعمدة قاعدة البيانات غير كافية.',1054=>'بنية أحد الجداول القديمة غير متوافقة: يوجد عمود مطلوب غير موجود.',1061=>'يوجد تعارض في أسماء فهارس أحد الجداول.',1062=>'توجد بيانات مكررة تمنع إنشاء فهرس فريد.',1071=>'حد طول الفهرس في إعدادات MySQL الحالية غير كافٍ.',1118=>'بنية أحد الجداول تتجاوز حد حجم الصف في إعدادات MySQL الحالية.',1146=>'أحد الجداول المطلوبة غير موجود.'];
    if($error instanceof mysqli_sql_exception&&isset($databaseErrors[$code]))return $databaseErrors[$code].' ['.$stage.' / '.$code.']';
    // A file basename and line locate PHP compatibility failures without exposing
    // arguments, SQL, paths, credentials or arbitrary exception messages.
    $file=basename(str_replace('\\','/',$error->getFile()));
    $file=preg_replace('/[^a-zA-Z0-9_.-]/','_',$file);
    $kind=preg_replace('/[^a-zA-Z0-9_\\\\]/','_',get_class($error));
    $detail='';
    if(preg_match('/^Call to undefined function ([a-zA-Z_][a-zA-Z0-9_]*)\(\)$/D',$error->getMessage(),$match)){
        $detail=' / missing-function:'.$match[1];
    }elseif(preg_match('/^Call to undefined method ([a-zA-Z_][a-zA-Z0-9_]*::[a-zA-Z_][a-zA-Z0-9_]*)\(\)$/D',$error->getMessage(),$match)){
        $detail=' / missing-method:'.$match[1];
    }
    $message=$stage==='database-schema'
        ?'توقف تجهيز الجداول. التشخيص التالي يحدد موضع الخطأ؛ لا يثبت وحده وجود مشكلة صلاحيات.'
        :($messages[$stage]??'تعذرت التهيئة وتحتاج مراجعة إعدادات الاستضافة.');
    return $message.' [diag-v3 / '.$stage.' / '.$kind.' / '.$file.':'.$error->getLine().($code?' / '.$code:'').$detail.']';
}
