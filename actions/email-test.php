<?php
declare(strict_types=1);
require_once __DIR__.'/../app/bootstrap.php';require_once __DIR__.'/../app/mailer.php';
$staff=require_staff(['admin']);if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit;}verify_csrf();
$to=trim((string)($_POST['test_to']??''));if(!filter_var($to,FILTER_VALIDATE_EMAIL)){flash('error','Укажите корректный адрес для тестового письма.');redirect('../staff.php?tab=mail');}
$res=smtp_send($to,'Проверка почты МИС PAI-DOMEN','Это тестовое письмо. Если вы его получили, SMTP-подключение работает.');
data_update('mail_log',function(&$rows)use($to,$staff,$res){$rows[]=['id'=>next_id($rows),'to'=>$to,'subject'=>'Проверка почты МИС PAI-DOMEN','status'=>$res['ok']?'Отправлено':'Ошибка','error'=>$res['error']??'','staff_id'=>$staff['id'],'created_at'=>date('c')];});
audit('email.test','email',$to,'staff',(int)$staff['id']);flash($res['ok']?'success':'error',$res['ok']?'Тестовое письмо отправлено. Проверьте входящие и папку «Спам».':($res['error']??'Ошибка SMTP'));redirect('../staff.php?tab=mail');
