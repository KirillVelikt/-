<?php
require_once __DIR__.'/../app/bootstrap.php';
$staff=require_staff(['admin','doctor','nurse','surgeon','anesthesiologist','operating_nurse','radiologist']);
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit;}
verify_csrf();$sid=(int)($_POST['surgery_id']??0);$op=find_by_id('surgeries',$sid);
if(!$op){flash('error','Операция не найдена.');redirect('../staff.php?tab=operating');}
$f=$_FILES['image_file']??null;
if(!$f||$f['error']!==UPLOAD_ERR_OK||$f['size']>100*1024*1024){flash('error','Файл не принят: максимум 100 МБ.');redirect('../staff.php?tab=operating');}
$ext=strtolower(pathinfo($f['name'],PATHINFO_EXTENSION));
$types=['dcm'=>['application/dicom','application/octet-stream'],'dicom'=>['application/dicom','application/octet-stream'],'jpg'=>['image/jpeg'],'jpeg'=>['image/jpeg'],'png'=>['image/png'],'webp'=>['image/webp'],'pdf'=>['application/pdf']];
$mime=(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
if(!isset($types[$ext])||!in_array($mime,$types[$ext],true)){flash('error','Недопустимый формат файла.');redirect('../staff.php?tab=operating');}
$dir=DOC_ROOT.'/surgery';if(!is_dir($dir))mkdir($dir,0750,true);
$stored=bin2hex(random_bytes(20)).'.'.$ext;
if(!move_uploaded_file($f['tmp_name'],$dir.'/'.$stored)){flash('error','Не удалось сохранить файл.');redirect('../staff.php?tab=operating');}
$row=['surgery_id'=>$sid,'patient_id'=>(int)$op['patient_id'],'stored_name'=>$stored,'original_name'=>basename($f['name']),'mime'=>$mime,'size'=>(int)$f['size'],'description'=>trim($_POST['description']??''),'uploaded_by'=>(int)$staff['id'],'created_at'=>date('c')];
$id=data_update('surgery_images',function(&$rows)use($row){$row['id']=next_id($rows);$rows[]=$row;return $row['id'];});
audit('surgery.image.uploaded','surgery_image',$id);flash('success','Файл исследования сохранён и привязан к операции.');redirect('../staff.php?tab=operating');
