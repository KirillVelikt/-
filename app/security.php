<?php
declare(strict_types=1);require_once __DIR__.'/bootstrap.php';
function rate_limit_check(string $key,int $max=8,int $window=600): bool {
 $hash=hash('sha256',$key.'|'.(string)($_SERVER['REMOTE_ADDR']??''));$file=STORAGE_ROOT.'/tmp/rl_'.$hash.'.json';
 $s=is_file($file)?json_decode((string)file_get_contents($file),true):null;if(!is_array($s)||(int)($s['start']??0)<time()-$window)$s=['start'=>time(),'count'=>0];$s['count']++;file_put_contents($file,json_encode($s),LOCK_EX);return $s['count']<=$max;
}
