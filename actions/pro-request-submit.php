<?php
require_once __DIR__.'/../app/bootstrap.php';
require_once __DIR__.'/../app/security.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Method not allowed'); }
verify_csrf();
if (!rate_limit_check('pro_request', 5, 3600)) { flash('error','Слишком много заявок. Попробуйте позже.'); redirect('../pro.php'); }
$organization = trim((string)($_POST['organization'] ?? ''));
$inn = preg_replace('/\D+/', '', (string)($_POST['inn'] ?? ''));
$contact = trim((string)($_POST['contact_name'] ?? ''));
$email = trim((string)($_POST['email'] ?? ''));
$phone = trim((string)($_POST['phone'] ?? ''));
$message = trim((string)($_POST['message'] ?? ''));
if ($organization === '' || $contact === '' || !in_array(strlen($inn), [10,12], true) || !filter_var($email, FILTER_VALIDATE_EMAIL) || $phone === '' || empty($_POST['consent'])) {
    flash('error','Проверьте название организации, ИНН, контактные данные и согласие.'); redirect('../pro.php');
}
$proOpen = setting('pro_available','0') === '1';
$price = setting('pro_price','');
$paymentPhone = setting('pro_payment_phone',DEFAULT_PRO_PAYMENT_PHONE);
$digits = preg_replace('/\D+/', '', $paymentPhone);
$paymentReady = $proOpen && is_numeric($price) && (float)$price > 0 && strlen($digits) === 11 && $digits[0] === '7';
$code = 'PRO-'.date('ymd').'-'.strtoupper(bin2hex(random_bytes(3)));
$paymentMessage = 'PAI-DOMEN PRO / '.$code.' / '.$organization;
$row = [
    'request_code'=>$code, 'organization'=>$organization, 'inn'=>$inn,
    'contact_name'=>$contact, 'email'=>$email, 'phone'=>$phone,
    'message'=>$message, 'amount'=>$paymentReady?number_format((float)$price,2,'.',''):null,
    'payment_phone'=>$paymentReady?$paymentPhone:'', 'payment_message'=>$paymentMessage,
    'transfer_reference'=>'', 'transfer_date'=>'',
    'status'=>$paymentReady?'Ожидает оплаты':'Лист ожидания',
    'created_at'=>date('c'), 'source'=>'public_pro_page'
];
$id = data_update('pro_requests', function (&$rows) use ($row) { $row['id']=next_id($rows); $rows[]=$row; return $row['id']; });
audit('pro.request.created','pro_request',$id,'public',null);
$_SESSION['pro_request_result'] = [
    'request_code'=>$code, 'status'=>$row['status'], 'payment_message'=>$paymentMessage,
    'payment_ready'=>$paymentReady, 'payment_phone'=>$row['payment_phone'], 'amount'=>$row['amount']
];
redirect('../pro.php');
