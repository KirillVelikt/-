<?php
require_once __DIR__.'/../app/bootstrap.php';
$staff=require_staff(['admin','doctor']);
if($_SERVER['REQUEST_METHOD']!=='POST')redirect('../staff.php');
verify_csrf();
$id=(int)($_POST['patient_id']??0);$patient=find_by_id('patients',$id);
if(!$patient){flash('error','Пациент не найден.');redirect('../staff.php?tab=patients');}
$fields=['visit_date','specialty','doctor_name','visit_type','complaints','objective','icd_code','diagnosis','plan','recommendations','next_visit','visit_time','blood_pressure','pulse','respiratory_rate','temperature','weight_kg','height_cm','head_circumference_cm','pediatric_notes','doctor_id'];
$v=[];foreach($fields as $k){$v[$k]=trim((string)($_POST[$k]??''));if(strlen($v[$k])>6000){flash('error','Одно из полей слишком длинное.');redirect('../patient-card.php?id='.$id.'#visits');}}
if(!in_array($v['specialty'],specialty_options(),true)||!valid_iso_date($v['visit_date'])||$v['visit_date']===''){flash('error','Выберите специальность и корректную дату приёма.');redirect('../patient-card.php?id='.$id.'#visits');}
if($v['visit_time']!==''&&!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/',$v['visit_time'])){flash('error','Проверьте время приёма.');redirect('../patient-card.php?id='.$id.'#visits');}
if($v['doctor_id']!==''){
 $doctor=find_by_id('doctors',(int)$v['doctor_id']);
 if(!$doctor||($doctor['specialty']??'')!==$v['specialty']){flash('error','Выбранный врач не соответствует специальности.');redirect('../patient-card.php?id='.$id.'#visits');}
 $v['doctor_name']=$doctor['full_name'];$v['doctor_specialty']=$doctor['specialty'];$v['doctor_cabinet']=$doctor['cabinet']??'';
}else{$v['doctor_name']=$v['doctor_name']?:($staff['full_name']??'');}
if($v['doctor_name']===''){flash('error','Укажите врача.');redirect('../patient-card.php?id='.$id.'#visits');}
if($v['icd_code']!==''&&!preg_match('/^[A-Z][0-9]{2}(\.[0-9A-Z]{1,4})?$/',strtoupper($v['icd_code']))){flash('error','Неверный формат кода МКБ-10.');redirect('../patient-card.php?id='.$id.'#visits');}
foreach(['temperature'=>[25,45],'weight_kg'=>[0.3,400],'height_cm'=>[20,250],'pulse'=>[20,250],'respiratory_rate'=>[5,80],'head_circumference_cm'=>[20,80]] as $field=>$bounds){if($v[$field]!==''&&(!is_numeric($v[$field])||(float)$v[$field]<$bounds[0]||(float)$v[$field]>$bounds[1])){flash('error','Проверьте значение клинического показателя.');redirect('../patient-card.php?id='.$id.'#visits');}}
$new=data_update('visits',function(&$rows)use($id,$v,$staff){$n=next_id($rows);$rows[]=['id'=>$n,'patient_id'=>$id]+$v+['created_by'=>$staff['id'],'created_at'=>date('c')];return$n;});
audit('visit.created','visit',$new,'staff',$staff['id']);flash('success','Приём сохранён в истории пациента.');redirect('../patient-card.php?id='.$id.'#visits');
