<?php
require_once __DIR__.'/../app/bootstrap.php';
$staff=require_staff(['admin','doctor','nurse','surgeon','anesthesiologist','operating_nurse']);
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit;}
verify_csrf();
$patientId=(int)($_POST['patient_id']??0);
if(!$patientId||!find_by_id('patients',$patientId)){flash('error','Выберите существующего пациента.');redirect('../staff.php?tab=operating');}
$date=trim($_POST['surgery_date']??'');$time=trim($_POST['surgery_time']??'');
if(!valid_iso_date($date)||!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/',$time)){flash('error','Проверьте дату и время операции.');redirect('../staff.php?tab=operating');}
$procedure=trim($_POST['procedure_name']??'');$room=trim($_POST['room']??'');
if($procedure===''||$room===''){flash('error','Укажите вмешательство и операционную.');redirect('../staff.php?tab=operating');}
$row=['patient_id'=>$patientId,'surgery_date'=>$date,'surgery_time'=>$time,'procedure_name'=>$procedure,'room'=>$room,'surgeon'=>trim($_POST['surgeon']??''),'anesthesiologist'=>trim($_POST['anesthesiologist']??''),'operating_nurse'=>trim($_POST['operating_nurse']??''),'duration_minutes'=>max(5,min(1440,(int)($_POST['duration_minutes']??60))),'materials'=>trim($_POST['materials']??''),'preop_assessment'=>trim($_POST['preop_assessment']??''),'safety_checklist'=>trim($_POST['safety_checklist']??''),'operation_protocol'=>trim($_POST['operation_protocol']??''),'postoperative_course'=>trim($_POST['postoperative_course']??''),'discharge_summary'=>trim($_POST['discharge_summary']??''),'status'=>trim($_POST['status']??'Запланирована'),'created_by'=>(int)$staff['id'],'created_at'=>date('c')];
$id=data_update('surgeries',function(&$rows)use($row){$row['id']=next_id($rows);$rows[]=$row;return $row['id'];});
audit('surgery.created','surgery',$id);flash('success','Операционный план сохранён.');redirect('../staff.php?tab=operating');
