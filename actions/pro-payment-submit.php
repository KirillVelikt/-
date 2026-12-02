<?php
require_once __DIR__.'/../app/bootstrap.php';
require_once __DIR__.'/../app/security.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Method not allowed'); }
verify_csrf();
if (!rate_limit_check('pro_payment_notice', 8, 3600)) { flash('error','Слишком много попыток. Попробуйте позже.'); redirect('../pro.php'); }
$code=trim((string)($_POST['request_code']??''));$email=trim((string)($_POST['email']??''));$ref=trim((string)($_POST['transfer_reference']??''));$date=trim((string)($_POST['transfer_date']??''));$amount=(float)($_POST['amount']??0);
$proOpen=setting('pro_available','0')==='1';$configuredPrice=setting('pro_price','');$paymentPhone=setting('pro_payment_phone',DEFAULT_PRO_PAYMENT_PHONE);$digits=preg_replace('/\D+/', '', $paymentPhone);$paymentReady=$proOpen&&is_numeric($configuredPrice)&&(float)$configuredPrice>0&&strlen($digits)===11&&$digits[0]==='7';
if(!$paymentReady){flash('error','Приём оплаты Pro сейчас не настроен.');redirect('../pro.php');}
if($code===''||!filter_var($email,FILTER_VALIDATE_EMAIL)||$ref===''||$amount<=0||!valid_iso_date($date)){flash('error','Проверьте номер заявки и сведения о переводе.');redirect('../pro.php');}
$updated=data_update('pro_requests',function(&$rows)use($code,$email,$ref,$date,$amount){foreach($rows as &$r){if(($r['request_code']??'')===$code&&strcasecmp((string)($r['email']??''),$email)===0&&($r['status']??'')==='Ожидает оплаты'&&abs((float)($r['amount']??0)-$amount)<0.01){$r['transfer_reference']=$ref;$r['transfer_date']=$date;$r['reported_amount']=number_format($amount,2,'.','');$r['status']='Ожидает проверки платежа';$r['payment_notice_at']=date('c');return true;}}return false;});
if(!$updated){flash('error','Заявка не найдена или данные не совпадают.');}else{audit('pro.payment_notice.submitted','pro_request',$code,'public',null);flash('success','Сведения о переводе переданы. Доступ Pro появится только после ручной проверки поступления и одобрения заявки.');}
redirect('../pro.php');
