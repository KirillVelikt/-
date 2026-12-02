<?php
require_once __DIR__.'/../app/bootstrap.php';
$patient=require_patient();
if($_SERVER['REQUEST_METHOD']!=='POST')redirect('../patient.php');verify_csrf();
$specialty=trim((string)($_POST['specialty']??''));$date=trim((string)($_POST['preferred_date']??''));$time=trim((string)($_POST['preferred_time']??''));$comment=trim((string)($_POST['comment']??''));$doctorId=(int)($_POST['doctor_id']??0);
if(!in_array($specialty,specialty_options(),true)||($date!==''&&(!valid_iso_date($date)||$date<date('Y-m-d')))||($time!==''&&!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/',$time))){flash('error','Проверьте специалиста, дату и время.');redirect('../patient.php');}
$doctor=$doctorId?find_by_id('doctors',$doctorId):null;
if($doctorId&&(!$doctor||($doctor['specialty']??'')!==$specialty)){flash('error','Выбранный врач не соответствует специальности.');redirect('../patient.php');}
$id=data_update('appointments',function(&$rows)use($patient,$specialty,$date,$time,$comment,$doctorId,$doctor){$id=next_id($rows);$rows[]=['id'=>$id,'patient_id'=>$patient['id'],'specialty'=>$specialty,'doctor_id'=>$doctorId?:null,'doctor_name'=>$doctor['full_name']??'','preferred_date'=>$date,'preferred_time'=>$time,'scheduled_date'=>'','scheduled_time'=>'','duration_minutes'=>20,'comment'=>$comment,'status'=>'Новая','created_at'=>date('c')];return$id;});
audit('appointment.requested','appointment',$id,'patient',$patient['id']);flash('success','Запрос отправлен в регистратуру. После подтверждения дата и время появятся в личном кабинете.');redirect('../patient.php');
