<?php
require_once __DIR__.'/../app/bootstrap.php';$staff=require_staff(['registrar','doctor']);if($_SERVER['REQUEST_METHOD']!=='POST')redirect('../staff.php?tab=schedule');verify_csrf();
$id=(int)($_POST['id']??0);$status=(string)($_POST['status']??'');$allowed=['Новая','В обработке','Подтверждена','Завершена','Отменена'];
$date=trim((string)($_POST['scheduled_date']??''));$time=trim((string)($_POST['scheduled_time']??''));$doctorId=(int)($_POST['doctor_id']??0);
if(!in_array($status,$allowed,true)||($date!==''&&!valid_iso_date($date))||($time!==''&&!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/',$time))){flash('error','Проверьте статус, дату и время.');redirect('../staff.php?tab=schedule');}
$doctor=$doctorId?find_by_id('doctors',$doctorId):null;if($doctorId&&!$doctor){flash('error','Врач не найден.');redirect('../staff.php?tab=schedule');}
$all=data_read('appointments');$target=null;foreach($all as $a)if((int)$a['id']===$id)$target=$a;
if(!$target){flash('error','Обращение не найдено.');redirect('../staff.php?tab=schedule');}
if($status==='Подтверждена'){
 if($date==='')$date=(string)($target['preferred_date']??'');if($time==='')$time=(string)($target['preferred_time']??'');if(!$date||!$time){flash('error','Для подтверждения укажите дату и время.');redirect('../staff.php?tab=schedule');}
 $effectiveDoctor=$doctorId?:((int)($target['doctor_id']??0));
 if($effectiveDoctor<=0){flash('error','Для подтверждения назначьте конкретного врача.');redirect('../staff.php?tab=schedule');}
 $assignedDoctor=$doctorId?$doctor:find_by_id('doctors',$effectiveDoctor);
 if(!$assignedDoctor||($assignedDoctor['specialty']??'')!==($target['specialty']??'')){flash('error','Врач должен соответствовать выбранной специальности.');redirect('../staff.php?tab=schedule');}
 $duration=max(5,min(240,(int)($target['duration_minutes']??20)));$busy=array_values(array_filter($all,fn($a)=>(int)($a['doctor_id']??0)===$effectiveDoctor&&(int)($a['id']??0)!==$id));
 if(appointment_overlaps($date,$time,$duration,$busy)){flash('error','Выбранный интервал пересекается с другим подтверждённым приёмом этого врача.');redirect('../staff.php?tab=schedule');}
}
$found=false;data_update('appointments',function(&$rows)use($id,$status,$date,$time,$doctorId,$doctor,&$found){foreach($rows as &$a)if((int)$a['id']===$id){$a['status']=$status;$a['scheduled_date']=$date;$a['scheduled_time']=$time;if($doctorId){$a['doctor_id']=$doctorId;$a['doctor_name']=$doctor['full_name']??'';$a['specialty']=$doctor['specialty']??$a['specialty'];}elseif(($status==='Подтверждена')&&!empty($a['doctor_id'])){$savedDoctor=find_by_id('doctors',(int)$a['doctor_id']);if($savedDoctor){$a['doctor_name']=$savedDoctor['full_name'];$a['specialty']=$savedDoctor['specialty'];}}$a['updated_at']=date('c');$found=true;break;}});
if($found){audit('appointment.updated','appointment',$id,'staff',$staff['id']);flash('success','Запись обновлена.');}else flash('error','Обращение не найдено.');redirect('../staff.php?tab=schedule');
