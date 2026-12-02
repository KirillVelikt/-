<?php
require_once __DIR__.'/../app/bootstrap.php';
$staff=require_staff(['admin','doctor']);
if($_SERVER['REQUEST_METHOD']!=='POST')redirect('../staff.php?tab=medical-cards');
verify_csrf();
$id=(int)($_POST['patient_id']??0);
if(!find_by_id('patients',$id)){flash('error','Пациент не найден.');redirect('../staff.php?tab=patients');}
$fields=['allergies','chronic_history','epidemiological_history','devices','special_notes','pediatric_birth_weight','pediatric_birth_height','pediatric_gestational_age','pediatric_pregnancy_history','pediatric_birth_history','pediatric_feeding_history','pediatric_development','pediatric_vaccinations','pediatric_growth_notes'];
$submitted=[];
foreach($fields as $k){
 if(!array_key_exists($k,$_POST)) continue;
 $v=trim((string)$_POST[$k]);
 if(strlen($v)>10000){flash('error','Одно из полей слишком длинное.');redirect('../patient-card.php?id='.$id);}
 $submitted[$k]=$v;
}
if(!$submitted){flash('error','Нет данных для сохранения.');redirect('../patient-card.php?id='.$id);}
data_update('medical_profiles',function(&$rows)use($id,$submitted,$staff){
 $found=false;
 foreach($rows as &$r){if((int)($r['patient_id']??$r['id']??0)===$id){foreach($submitted as $k=>$v)$r[$k]=$v;$r['updated_at']=date('c');$r['updated_by']=$staff['id'];$found=true;break;}}
 unset($r);
 if(!$found){$rows[]=['id'=>$id,'patient_id'=>$id]+$submitted+['created_at'=>date('c'),'created_by'=>$staff['id']];}
});
audit('patient.medical_profile.updated','patient',$id,'staff',$staff['id']);
flash('success','Медицинский анамнез сохранён.');
redirect('../patient-card.php?id='.$id.(isset($_POST['pediatric_development'])?'#pediatric':'#history'));
