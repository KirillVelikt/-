<?php
require_once __DIR__.'/app/security.php';$type=(($_GET['type']??$_POST['type']??'patient')==='staff')?'staff':'patient';
if(current_staff())redirect('staff.php');if(current_patient())redirect('patient.php');$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$login=trim((string)($_POST['login']??''));$password=(string)($_POST['password']??'');
 if(!rate_limit_check('login-'.$type,8,600))$error='Слишком много попыток. Попробуйте позже.';
 elseif($type==='staff'){
  $match=null;foreach(data_read('staff')as$u)if(strcasecmp((string)$u['username'],$login)===0){$match=$u;break;}
  if($match&&!empty($match['active'])&&password_verify($password,(string)$match['password_hash'])){session_regenerate_id(true);$_SESSION['staff_id']=(int)$match['id'];unset($_SESSION['patient_id']);audit('auth.login','staff',$match['id'],'staff',$match['id']);redirect('staff.php');}$error='Неверный логин или пароль.';
 }else{
  $match=null;foreach(data_read('patients')as$p)if(strcasecmp((string)$p['chart_number'],$login)===0){$match=$p;break;}
  if($match&&!empty($match['active'])&&!empty($match['password_hash'])&&password_verify($password,(string)$match['password_hash'])){session_regenerate_id(true);$_SESSION['patient_id']=(int)$match['id'];unset($_SESSION['staff_id']);audit('auth.login','patient',$match['id'],'patient',$match['id']);redirect('patient.php');}$error='Неверный логин или пароль. Если учётную запись выдала регистратура, используйте указанный ею логин.';
 }
}
render_header($type==='staff'?'Вход для сотрудников':'Вход пациента');
?><section class="auth-layout"><div class="auth-art"><span class="eyebrow">МИС ПОЛИКЛИНИКА</span><h1><?=$type==='staff'?'Рабочее место сотрудника':'Ваше здоровье — под рукой'?></h1><p><?=$type==='staff'?'Работа с пациентами, медицинскими картами и документами.':'Просматривайте личные медицинские документы и обращения.'?></p><div class="auth-orbit">✚</div></div><div class="auth-card"><div class="tabs"><a class="<?=$type==='patient'?'selected':''?>" href="login.php?type=patient">Пациент</a><a class="<?=$type==='staff'?'selected':''?>" href="login.php?type=staff">Сотрудник</a></div><h2>Вход в систему</h2><p class="muted">Введите учётные данные</p><?php if($error):?><div class="alert error"><?=e($error)?></div><?php endif;?><form method="post"><?=csrf_field()?><input type="hidden" name="type" value="<?=e($type)?>"><label><?=$type==='staff'?'Логин сотрудника':'Логин пациента'?><input name="login" required autocomplete="username" value="<?=e($_POST['login']??'')?>"></label><label>Пароль<input type="password" name="password" required autocomplete="current-password"></label><button class="btn btn-green btn-block">Войти</button></form><p class="tiny muted">Учётную запись пациента создаёт регистратура после проверки личности. Если нет доступа, обратитесь в медицинскую организацию.</p></div></section><?php render_footer(); ?>
