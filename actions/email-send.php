<?php
require_once __DIR__.'/../app/bootstrap.php';require_once __DIR__.'/../app/mailer.php';
$staff=require_staff(['admin']);if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit;}verify_csrf();
$to=trim((string)($_POST['to']??''));$subject=trim((string)($_POST['subject']??''));$body=trim((string)($_POST['body']??''));
if(!filter_var($to,FILTER_VALIDATE_EMAIL)||$subject===''||$body===''){flash('error','Проверьте адрес, тему и текст письма.');redirect('../staff.php?tab=mail');}
if(strlen($subject)>180||strlen($body)>20000){flash('error','Слишком длинная тема или текст письма.');redirect('../staff.php?tab=mail');}
$res=smtp_send($to,$subject,$body);data_update('mail_log',function(&$rows)use($to,$subject,$staff,$res){$rows[]=['id'=>next_id($rows),'to'=>$to,'subject'=>$subject,'status'=>$res['ok']?'Отправлено':'Ошибка','error'=>$res['error']??'','staff_id'=>$staff['id'],'created_at'=>date('c')];});
audit('email.send','email',$to,'staff',(int)$staff['id']);flash($res['ok']?'success':'error',$res['ok']?'Письмо отправлено.':$res['error']);redirect('../staff.php?tab=mail');
