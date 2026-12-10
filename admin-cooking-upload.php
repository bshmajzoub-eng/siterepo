<?php
require_once __DIR__.'/admin-auth.php';
admin_require_login();
header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
function cooking_upload_error($code,$message){http_response_code($code);echo json_encode(['error'=>$message],JSON_UNESCAPED_UNICODE);exit;}
if(($_SERVER['REQUEST_METHOD']??'GET')!=='POST'){header('Allow: POST');cooking_upload_error(405,'استخدم نموذج رفع الصور.');}
if(!admin_auth_csrf_valid())cooking_upload_error(403,'انتهت صلاحية الطلب؛ أعد فتح لوحة الإدارة.');
$file=$_FILES['image']??null;
if(!is_array($file) || !is_int($file['error']??null) || $file['error']!==UPLOAD_ERR_OK)cooking_upload_error(422,'تعذر استلام الصورة. اختر ملفاً حتى 8 ميغابايت وتحقق من حد الرفع في الاستضافة.');
if(!is_string($file['tmp_name']??null) || !is_uploaded_file($file['tmp_name']) || ($file['size']??0)<1 || $file['size']>8*1024*1024)cooking_upload_error(422,'الحد الأقصى للصورة 8 ميغابايت.');
$allowed=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
$info=@getimagesize($file['tmp_name']);
$mime=class_exists('finfo')?(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']):($info['mime']??'');
if(!$info || !isset($allowed[$mime]) || ($info['mime']??'')!==$mime || $info[0]>8000 || $info[1]>8000 || $info[0]*$info[1]>36000000)cooking_upload_error(422,'اختر صورة JPG أو PNG أو WebP حقيقية، حتى 8000 بكسل و36 ميغابكسل.');
$directory=__DIR__.'/assets/uploads/cooking';
if(!is_dir($directory) && !@mkdir($directory,0755,true))cooking_upload_error(500,'تعذر إنشاء مجلد الصور؛ راجع صلاحية الكتابة لمجلد assets/uploads/cooking.');
$name=bin2hex(random_bytes(20)).'.'.$allowed[$mime];
if(!move_uploaded_file($file['tmp_name'],$directory.'/'.$name))cooking_upload_error(500,'تعذر حفظ الصورة؛ راجع صلاحية الكتابة لمجلد الصور.');
@chmod($directory.'/'.$name,0644);
echo json_encode(['src'=>'assets/uploads/cooking/'.$name],JSON_UNESCAPED_UNICODE);
