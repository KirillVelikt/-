<?php
require_once __DIR__.'/../app/bootstrap.php';
require_once __DIR__.'/../app/security.php';
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit;}
verify_csrf();
if (setting('hospital_registration_enabled','1') !== '1') { flash('error','Приём заявок организаций сейчас закрыт.'); redirect('../hospital-join.php'); }
if (!rate_limit_check('hospital_application', 4, 3600)) { flash('error','Слишком много заявок. Попробуйте позже.'); redirect('../hospital-join.php'); }
$required=['organization','inn','ogrn','legal_address','license_number','contact_name','email','phone'];
foreach($required as $k){if(trim((string)($_POST[$k]??''))===''){flash('error','Заполните все обязательные поля.');redirect('../hospital-join.php');}}
if(!filter_var($_POST['email'],FILTER_VALIDATE_EMAIL)){flash('error','Укажите корректную рабочую почту.');redirect('../hospital-join.php');}
$inn=preg_replace('/\D+/', '', (string)$_POST['inn']); $ogrn=preg_replace('/\D+/', '', (string)$_POST['ogrn']);
if (!in_array(strlen($inn), [10,12], true) || !in_array(strlen($ogrn), [13,15], true)) { flash('error','Проверьте длину ИНН и ОГРН.'); redirect('../hospital-join.php'); }
foreach (data_read('hospital_applications') as $existing) { if (($existing['inn']??'')===$inn || ($existing['ogrn']??'')===$ogrn) { flash('error','Заявка с такими ИНН или ОГРН уже существует.'); redirect('../hospital-join.php'); } }
if(empty($_POST['consent'])){flash('error','Необходимо подтвердить полномочия и согласие.');redirect('../hospital-join.php');}
$f=$_FILES['license_file']??null;
if(!$f||$f['error']!==UPLOAD_ERR_OK||$f['size']>10*1024*1024){flash('error','Не удалось принять файл лицензии или превышен лимит 10 МБ.');redirect('../hospital-join.php');}
$ext=strtolower(pathinfo($f['name'],PATHINFO_EXTENSION));
if(!in_array($ext,['pdf','jpg','jpeg','png'],true)){flash('error','Разрешены только PDF, JPG и PNG.');redirect('../hospital-join.php');}
$mime=(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
$allowed=['pdf'=>'application/pdf','jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png'];
if(($allowed[$ext]??'')!==$mime){flash('error','Тип файла не соответствует расширению.');redirect('../hospital-join.php');}
$dir=STORAGE_ROOT.'/hospital-applications';if(!is_dir($dir))mkdir($dir,0750,true);
$name=bin2hex(random_bytes(20)).'.'.$ext;
if(!move_uploaded_file($f['tmp_name'],$dir.'/'.$name)){flash('error','Не удалось сохранить файл.');redirect('../hospital-join.php');}
$row=['organization'=>trim($_POST['organization']),'inn'=>$inn,'ogrn'=>$ogrn,'legal_address'=>trim($_POST['legal_address']),'license_number'=>trim($_POST['license_number']),'license_date'=>trim($_POST['license_date']??''),'contact_name'=>trim($_POST['contact_name']),'contact_position'=>trim($_POST['contact_position']??''),'email'=>trim($_POST['email']),'phone'=>trim($_POST['phone']),'license_file'=>$name,'original_license_name'=>basename($f['name']),'status'=>'На проверке','created_at'=>date('c')];
$id=data_update('hospital_applications',function(&$rows)use($row){$row['id']=next_id($rows);$rows[]=$row;return $row['id'];});
audit('hospital.application.created','hospital_application',$id,'public',null);
flash('success','Заявка принята. Доступ к системе не создаётся автоматически; организация получит ответ после проверки.');redirect('../hospital-join.php');
