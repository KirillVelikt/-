<?php
require_once __DIR__.'/app/bootstrap.php';
$staff=require_staff(['admin','registrar']);
audit('patients.exported','patients','csv');
$rows=data_read('patients');
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="patients-export-'.date('Y-m-d').'.csv"');
header('Cache-Control: no-store, private');
$out=fopen('php://output','w');fwrite($out,"\xEF\xBB\xBF");
$csvSafe=static function($v): string {$v=(string)$v;return preg_match('/^[=+@\-\t\r]/u',$v)?"'".$v:$v;};
fputcsv($out,['ID','Номер карты','ФИО','Дата рождения','Пол','Телефон','Email','СНИЛС','Полис ОМС','Адрес регистрации','Дата создания'],';');
foreach($rows as $p){fputcsv($out,[(int)($p['id']??0),$csvSafe($p['chart_number']??''),$csvSafe($p['full_name']??''),$csvSafe($p['birth_date']??''),$csvSafe($p['gender']??''),$csvSafe($p['phone']??''),$csvSafe($p['email']??''),$csvSafe($p['snils']??''),$csvSafe($p['oms_policy']??''),$csvSafe($p['registration_address']??$p['address']??''),$csvSafe($p['created_at']??'')],';');}
fclose($out);
