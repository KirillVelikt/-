<?php
require_once __DIR__.'/../app/bootstrap.php';
$staff=require_staff(['admin','doctor','registrar','nurse','pharmacist','lab']);
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit;}
verify_csrf();
$type=(string)($_POST['type']??'');
$allowed=['doctor','medical_note','lab_order','admission','inventory'];
if(!in_array($type,$allowed,true)){http_response_code(400);exit('Неизвестный раздел');}
$patientId=(int)($_POST['patient_id']??0);
if(in_array($type,['medical_note','lab_order','admission'],true)&&!find_by_id('patients',$patientId)){flash('error','Выберите существующего пациента.');redirect('../staff.php?tab='.(['medical_note'=>'medical-cards','lab_order'=>'laboratory','admission'=>'inpatient'][$type]));}
$map=[
 'doctor'=>['table'=>'doctors','tab'=>'doctors','fields'=>['full_name','specialty','cabinet','schedule','phone']],
 'medical_note'=>['table'=>'medical_notes','tab'=>'medical-cards','fields'=>['diagnosis','note','doctor_name','visit_date']],
 'lab_order'=>['table'=>'lab_orders','tab'=>'laboratory','fields'=>['test_name','status','result','doctor_name','ordered_at']],
 'admission'=>['table'=>'admissions','tab'=>'inpatient','fields'=>['department','ward','bed','admission_date','discharge_date','status','reason']],
 'inventory'=>['table'=>'inventory','tab'=>'pharmacy','fields'=>['drug_name','form','batch','quantity','unit','expiry_date','min_quantity']],
];
$cfg=$map[$type];$row=['patient_id'=>$patientId?:null,'created_at'=>date('c'),'created_by'=>(int)$staff['id']];
foreach($cfg['fields'] as $field){$v=trim((string)($_POST[$field]??''));if(strlen($v)>5000){flash('error','Слишком длинное значение.');redirect('../staff.php?tab='.$cfg['tab']);}$row[$field]=$v;}
if($type==='doctor'&&($staff['role']??'')!=='admin'&&($staff['role']??'')!=='registrar'){http_response_code(403);exit('Недостаточно прав');}
if($type==='inventory'&&!in_array($staff['role']??'', ['admin','pharmacist'],true)){http_response_code(403);exit('Доступ только для аптеки или администратора');}
if($type==='lab_order'&&!in_array($staff['role']??'', ['admin','doctor','lab'],true)){http_response_code(403);exit('Доступ только для лаборатории, врача или администратора');}
if($type==='admission'&&!in_array($staff['role']??'', ['admin','doctor','nurse'],true)){http_response_code(403);exit('Доступ только для стационара, врача или администратора');}
if($type==='medical_note'&&!in_array($staff['role']??'', ['admin','doctor'],true)){http_response_code(403);exit('Медицинские записи может добавлять врач');}
$created=data_update($cfg['table'],function(&$rows)use($row){$row['id']=next_id($rows);$rows[]=$row;return $row['id'];});
audit($type.'.created',$cfg['table'],$created);
flash('success','Запись сохранена.');redirect('../staff.php?tab='.$cfg['tab']);
