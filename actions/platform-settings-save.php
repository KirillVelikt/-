<?php
require_once __DIR__.'/../app/bootstrap.php';
$staff=require_staff(['admin']);
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit('Method not allowed');}
verify_csrf();
$group=(string)($_POST['setting_group']??'');
if($group==='registration'){
  $enabled=isset($_POST['hospital_registration_enabled'])?'1':'0';
  data_update('settings',function(&$s)use($enabled){$s['hospital_registration_enabled']=$enabled;return true;});
  audit('platform.hospital_registration.updated','platform','hospital_registration','staff',(int)$staff['id']);
  flash('success',$enabled==='1'?'Приём заявок организаций открыт.':'Приём заявок организаций закрыт.');
}elseif($group==='pro'){
  $enabled=isset($_POST['pro_available'])?'1':'0';
  $price=trim((string)($_POST['pro_price']??''));
  $phone=trim((string)($_POST['pro_payment_phone']??''));
  if($price!==''&&(!is_numeric($price)||(float)$price<=0||(float)$price>100000000)){flash('error','Укажите корректную стоимость или оставьте поле пустым.');redirect('../staff.php?tab=platform');}
  if($phone!==''){
    $digits=preg_replace('/\D+/', '', $phone);
    if(strlen($digits)!==11||$digits[0]!=='7'){flash('error','Телефон получателя должен быть полным российским номером из 11 цифр, начинающимся с 7.');redirect('../staff.php?tab=platform');}
  }
  data_update('settings',function(&$s)use($enabled,$price,$phone){$s['pro_available']=$enabled;$s['pro_price']=$price;$s['pro_payment_phone']=$phone;return true;});
  audit('platform.pro_settings.updated','platform','pro','staff',(int)$staff['id']);
  flash('success','Настройки Pro сохранены. Платёжные реквизиты показываются только при наличии полного номера и утверждённой стоимости.');
}else{http_response_code(400);exit('Unknown setting group');}
redirect('../staff.php?tab=platform');
