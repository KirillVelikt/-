<?php
declare(strict_types=1);
require_once __DIR__.'/../app/bootstrap.php';
$staff=require_staff(['admin']);
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit;}
verify_csrf();
$email='proverka29.ru@internet.ru';
$host=trim((string)($_POST['smtp_host']??'smtp.mail.ru'));
$port=(int)($_POST['smtp_port']??465);
$secure=(string)($_POST['smtp_secure']??'ssl');
$user=trim((string)($_POST['smtp_username']??$email));
$pass=(string)($_POST['smtp_password']??'');
if(!preg_match('/^[a-z0-9.-]{3,190}$/i',$host)||!in_array($port,[465,587],true)||!in_array($secure,['ssl','starttls'],true)||$user!==$email||strlen($pass)>500){flash('error','Проверьте SMTP-параметры. Логин должен совпадать с адресом отправителя.');redirect('../staff.php?tab=mail');}
if($pass===''){flash('error','Введите пароль для внешнего приложения Mail.ru.');redirect('../staff.php?tab=mail');}
$cfg=['smtp_host'=>$host,'smtp_port'=>$port,'smtp_secure'=>$secure,'smtp_username'=>$user,'smtp_password'=>$pass,'from_email'=>$email,'from_name'=>'МИС PAI-DOMEN','timeout'=>15];
$file=APP_ROOT.'/config/mail.local.php';
$php="<?php\ndeclare(strict_types=1);\nreturn ".var_export($cfg,true).";\n";
if(file_put_contents($file,$php,LOCK_EX)===false){flash('error','Не удалось сохранить настройки. Проверьте права на каталог config.');redirect('../staff.php?tab=mail');}
@chmod($file,0600);
audit('mail.settings.updated','mail',1,'staff',(int)$staff['id']);
flash('success','Настройки SMTP сохранены. Пароль не отображается. Отправьте тестовое письмо, чтобы проверить соединение.');
redirect('../staff.php?tab=mail');
