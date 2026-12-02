<?php
require_once __DIR__.'/../app/bootstrap.php';
$staff=require_staff(['admin','doctor','nurse']);
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit;}
verify_csrf();
$patientId=(int)($_POST['patient_id']??0);
if(!find_by_id('patients',$patientId)){flash('error','Выберите зарегистрированного пациента.');redirect('../staff.php?tab=injections');}
$fields=['procedure_type','drug_name','dose','route','site','prescription_ref','batch','expiry_date','performed_at','ordered_by','notes','consent_status','allergy_check'];
$row=['id'=>0,'patient_id'=>$patientId,'performed_by'=>trim((string)$staff['full_name']),'created_by'=>(int)$staff['id'],'created_at'=>date('c')];
foreach($fields as $f){$v=trim((string)($_POST[$f]??''));if(strlen($v)>3000){flash('error','Одно из полей слишком длинное.');redirect('../staff.php?tab=injections');}$row[$f]=$v;}
if($row['procedure_type']===''){flash('error','Укажите вид процедуры.');redirect('../staff.php?tab=injections');}
if($row['performed_at']==='')$row['performed_at']=date('Y-m-d\TH:i');
if(!in_array($row['consent_status'],['Получено','Не требуется по документированному основанию','Не получено'],true)||!in_array($row['allergy_check'],['Проверено','Не проверено'],true)){flash('error','Укажите статус согласия и проверки аллергий.');redirect('../staff.php?tab=injections');}
$id=data_update('injections',function(&$rows)use($row){$row['id']=next_id($rows);$rows[]=$row;return $row['id'];});
audit('procedure.recorded','injections',$id);
flash('success','Запись о процедуре сохранена. Проверьте её соответствие назначению и медицинской документации.');
redirect('../staff.php?tab=injections');
