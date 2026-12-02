<?php
require_once __DIR__.'/app/bootstrap.php';require_staff(['admin','doctor']);header('Content-Type: application/json; charset=utf-8');
$lower=fn($v)=>utf8_lower((string)$v);$q=$lower(trim((string)($_GET['q']??'')));if($q===''){echo json_encode([],JSON_UNESCAPED_UNICODE);exit;}
$items=icd10_catalog();$out=[];foreach($items as $item){$code=(string)($item[0]??'');$name=(string)($item[1]??'');if(str_contains($lower($code),$q)||str_contains($lower($name),$q)){$out[]=['code'=>$code,'name'=>$name];if(count($out)>=40)break;}}
echo json_encode($out,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
