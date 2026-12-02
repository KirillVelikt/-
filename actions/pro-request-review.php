<?php
require_once __DIR__.'/../app/bootstrap.php';
$staff=require_staff(['admin']);
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit('Method not allowed');}
verify_csrf();
$id=(int)($_POST['id']??0);$status=(string)($_POST['status']??'');
if(!in_array($status,['Одобрено','Отказано','На проверке'],true)){http_response_code(400);exit('Недопустимый статус.');}
$note=trim((string)($_POST['review_note']??''));
$updated=data_update('pro_requests',function(&$rows)use($id,$status,$staff,$note){foreach($rows as &$r){if((int)($r['id']??0)===$id){if($status==='Одобрено'&&(empty($r['transfer_reference'])||($r['status']??'')!=='Ожидает проверки платежа'||abs((float)($r['amount']??0)-(float)($r['reported_amount']??0))>=0.01))return 'payment_missing';$r['status']=$status;$r['review_note']=$note;$r['reviewed_by']=$staff['full_name'];$r['reviewed_at']=date('c');$r['reviewed_staff_id']=(int)$staff['id'];return true;}}return false;});
if($updated==='payment_missing'){flash('error','Нельзя одобрить заявку: необходим номер перевода, сумма должна совпасть с тарифом, а поступление нужно вручную сверить.');}
elseif(!$updated){flash('error','Заявка не найдена.');}
else{audit('pro.request.status_changed','pro_request',$id,'staff',(int)$staff['id']);flash('success','Решение по заявке сохранено. Одобрение в этом релизе фиксирует решение администратора, но ещё не создаёт изолированное рабочее пространство организации.');}
redirect('../staff.php?tab=pro-requests');
