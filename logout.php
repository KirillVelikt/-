<?php
require_once __DIR__.'/app/bootstrap.php';if($s=current_staff())audit('auth.logout','staff',$s['id'],'staff',$s['id']);if($p=current_patient())audit('auth.logout','patient',$p['id'],'patient',$p['id']);$_SESSION=[];
if(ini_get('session.use_cookies')){$p=session_get_cookie_params();setcookie(session_name(),'',time()-42000,$p['path'],$p['domain'],$p['secure'],$p['httponly']);}session_destroy();header('Location: index.php');exit;
