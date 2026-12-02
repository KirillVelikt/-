<?php
require_once __DIR__.'/app/bootstrap.php';
$kind=(string)($_GET['kind']??'');
if($kind==='surgery'||$kind==='license'||$kind==='template'){
 $user=current_staff();if(!$user){http_response_code(403);exit('Требуется вход сотрудника.');}
 if($kind==='template'){
  if(($user['role']??'')!=='admin'){http_response_code(403);exit('Только администратор.');}
  $id=(int)($_GET['id']??0);$item=find_by_id('document_templates',$id);if(!$item){http_response_code(404);exit('Шаблон не найден.');}
  $path=STORAGE_ROOT.'/templates/'.$item['stored_name'];$mime=$item['mime']??'application/octet-stream';$name=$item['original_name']??'template-file';
 }elseif($kind==='surgery'){
  if(!in_array($user['role']??'', ['admin','doctor','nurse','surgeon','anesthesiologist','operating_nurse','radiologist'],true)){http_response_code(403);exit('Недостаточно прав.');}
  $id=(int)($_GET['id']??0);$item=find_by_id('surgery_images',$id);if(!$item){http_response_code(404);exit('Файл не найден.');}
  $path=DOC_ROOT.'/surgery/'.$item['stored_name'];$mime=$item['mime']??'application/octet-stream';$name=$item['original_name']??'study-file';
 }else{
  if(($user['role']??'')!=='admin'){http_response_code(403);exit('Только администратор платформы.');}
  $id=(int)($_GET['id']??0);$item=find_by_id('hospital_applications',$id);if(!$item){http_response_code(404);exit('Заявка не найдена.');}
  $path=STORAGE_ROOT.'/hospital-applications/'.$item['license_file'];$mime='application/octet-stream';$name=$item['original_license_name']??'license-file';
 }
 if(!is_file($path)){http_response_code(404);exit('Файл не найден.');}
 audit('protected.file.downloaded',$kind,$id);
 header('Content-Type: '.$mime);header('Content-Length: '.filesize($path));header('Content-Disposition: attachment; filename="'.rawurlencode($name).'"');header('X-Content-Type-Options: nosniff');readfile($path);exit;
}
$id=(int)($_GET['id']??0);$doc=find_by_id('documents',$id);if(!$doc||($doc['kind']??'')!=='pdf'){http_response_code(404);exit('PDF не найден.');}
$s=current_staff();$p=current_patient();if(!$s&&!$p){http_response_code(401);exit('Требуется авторизация.');}if($p&&(int)$doc['patient_id']!==(int)$p['id']){http_response_code(403);exit('Нет доступа к этому документу.');}
$file=DOC_ROOT.'/'.basename((string)$doc['file_name']);if(!is_file($file)){http_response_code(404);exit('Файл не найден.');}audit('document.pdf.downloaded','document',$id,$p?'patient':'staff',$p?$p['id']:$s['id']);header('X-Content-Type-Options: nosniff');header('Content-Type: application/pdf');header('Content-Disposition: attachment; filename="medical-document-'.$id.'.pdf"');header('Content-Length: '.filesize($file));readfile($file);exit;
