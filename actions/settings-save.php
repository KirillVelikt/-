<?php
require_once __DIR__.'/../app/bootstrap.php';$staff=require_staff(['admin']);if($_SERVER['REQUEST_METHOD']!=='POST')redirect('../staff.php?tab=settings');verify_csrf();
$keys=['organization','organization_address','organization_phone','organization_email','organization_ogrn','organization_license','organization_license_date','organization_website'];$values=[];foreach($keys as $k){$v=trim((string)($_POST[$k]??''));if(strlen($v)>1500){flash('error','Одно из значений слишком длинное.');redirect('../staff.php?tab=settings');}$values[$k]=$v;}
$logo=null;if(!empty($_FILES['clinic_logo']['tmp_name'])){
 $file=$_FILES['clinic_logo'];if(($file['error']??UPLOAD_ERR_OK)!==UPLOAD_ERR_OK||($file['size']??0)>3*1024*1024){flash('error','Логотип должен быть не больше 3 МБ.');redirect('../staff.php?tab=settings');}
 $finfo=new finfo(FILEINFO_MIME_TYPE);$mime=$finfo->file($file['tmp_name']);$ext=['image/png'=>'png','image/jpeg'=>'jpg','image/webp'=>'webp'][$mime]??null;
 if(!$ext||getimagesize($file['tmp_name'])===false){flash('error','Разрешены только корректные PNG, JPG или WebP.');redirect('../staff.php?tab=settings');}
 $dir=APP_ROOT.'/assets/img';if(!is_dir($dir))mkdir($dir,0755,true);$name='clinic-logo.'.$ext;$target=$dir.'/'.$name;if(!move_uploaded_file($file['tmp_name'],$target)){flash('error','Не удалось сохранить логотип.');redirect('../staff.php?tab=settings');}$logo='assets/img/'.$name;
}
data_update('settings',function(&$cfg)use($values,$logo){foreach($values as $k=>$v)$cfg[$k]=$v;if($logo)$cfg['logo_file']=$logo;});audit('organization.settings.updated','settings',1,'staff',$staff['id']);flash('success','Реквизиты учреждения сохранены.');redirect('../staff.php?tab=settings');
