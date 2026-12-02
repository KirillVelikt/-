<?php
require_once __DIR__.'/../app/bootstrap.php';
$admin=require_staff(['admin']);
if($_SERVER['REQUEST_METHOD']!=='POST')redirect('../staff.php?tab=icd10');
verify_csrf();
$f=$_FILES['icd_file']??null;
if(!$f||($f['error']??UPLOAD_ERR_OK)!==UPLOAD_ERR_OK||($f['size']??0)>25*1024*1024){flash('error','Загрузите CSV-файл размером до 25 МБ.');redirect('../staff.php?tab=icd10');}
$raw=file_get_contents($f['tmp_name']);
if($raw===false||$raw===''){flash('error','Файл пуст.');redirect('../staff.php?tab=icd10');}
if(function_exists('mb_check_encoding')&&!mb_check_encoding($raw,'UTF-8')&&function_exists('mb_convert_encoding'))$raw=mb_convert_encoding($raw,'UTF-8','Windows-1251');
$firstLine=preg_split('/\r\n|\n|\r/',$raw,2)[0]??'';
$delimiter=substr_count($firstLine,',')>substr_count($firstLine,';')?',':';';
$tmp=tmpfile();fwrite($tmp,$raw);rewind($tmp);$header=fgetcsv($tmp,0,$delimiter);
if(!$header){fclose($tmp);flash('error','Не удалось прочитать заголовок CSV.');redirect('../staff.php?tab=icd10');}
$header=array_map(fn($x)=>strtoupper(trim((string)preg_replace('/^\xEF\xBB\xBF/','',$x))),$header);
$codeIndex=array_search('MKB_CODE',$header,true);$nameIndex=array_search('MKB_NAME',$header,true);$actualIndex=array_search('ACTUAL',$header,true);
if($codeIndex===false||$nameIndex===false){fclose($tmp);flash('error','В CSV должны быть колонки MKB_CODE и MKB_NAME.');redirect('../staff.php?tab=icd10');}
$catalog=[];$seen=[];$rows=0;
while(($r=fgetcsv($tmp,0,$delimiter))!==false){
 $code=strtoupper(trim((string)($r[$codeIndex]??'')));$name=trim((string)($r[$nameIndex]??''));$actual=$actualIndex===false?'1':trim((string)($r[$actualIndex]??''));
 $isActual=in_array(utf8_lower($actual),['1','true','yes','да','актуально'],true);
 if(!$isActual||!preg_match('/^[A-Z][0-9]{2}(\.[0-9A-Z]{1,4})?$/',$code)||$name==='')continue;
 if(isset($seen[$code]))continue;$seen[$code]=true;$catalog[]=[$code,$name];$rows++;if($rows>=50000)break;
}
fclose($tmp);
if($rows<10){flash('error','В файле не найдено достаточно актуальных кодов МКБ-10.');redirect('../staff.php?tab=icd10');}
data_update('icd10',function(&$items)use($catalog){$items=$catalog;});
audit('icd10.imported','catalog',count($catalog),'staff',$admin['id']);
flash('success','Импортировано кодов МКБ-10: '.number_format($rows,0,',',' ').'.');
redirect('../staff.php?tab=icd10');
