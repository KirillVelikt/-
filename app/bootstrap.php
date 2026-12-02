<?php
declare(strict_types=1);
const APP_VERSION = '2.8.1';
const DEFAULT_PRO_PAYMENT_PHONE = '+7 953 268-70-99';
const APP_ROOT = __DIR__ . '/..';
const STORAGE_ROOT = APP_ROOT . '/storage';
const DATA_ROOT = STORAGE_ROOT . '/data';
const DOC_ROOT = STORAGE_ROOT . '/documents';

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_name('MISSESSION');
    session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$https,'httponly'=>true,'samesite'=>'Lax']);
    session_start();
}
foreach ([STORAGE_ROOT, DOC_ROOT, STORAGE_ROOT.'/tmp'] as $dir) if (!is_dir($dir)) @mkdir($dir, 0750, true);

function e(mixed $v): string { return htmlspecialchars((string)$v, ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8'); }
function redirect(string $url): never { header('Location: '.$url, true, 303); exit; }
function flash(string $type,string $message): void { $_SESSION['flash']=['type'=>$type,'message'=>$message]; }
function get_flash(): ?array { $f=$_SESSION['flash']??null; unset($_SESSION['flash']); return is_array($f)?$f:null; }
function csrf_token(): string { if(empty($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="'.e(csrf_token()).'">'; }
function verify_csrf(): void { $sent=(string)($_POST['csrf']??''); if(!$sent||!hash_equals(csrf_token(),$sent)){http_response_code(419);exit('Форма устарела. Обновите страницу.');} }

function database_configured(): bool { return is_file(APP_ROOT.'/config/database.php'); }
function database_config(): array {
    if (!database_configured()) throw new RuntimeException('База данных ещё не настроена. Откройте install.php.');
    $cfg=require APP_ROOT.'/config/database.php';
    if (!is_array($cfg)) throw new RuntimeException('Файл подключения к базе данных повреждён.');
    return $cfg;
}
function db_connect(array $cfg): PDO {
    if (!extension_loaded('pdo_mysql')) throw new RuntimeException('На хостинге не включено расширение PHP PDO MySQL. Включите pdo_mysql в настройках PHP.');
    $host=(string)($cfg['host']??'localhost'); $port=(int)($cfg['port']??3306); $name=(string)($cfg['name']??'');
    if ($name==='' || !preg_match('/^[A-Za-z0-9_$-]{1,64}$/',$name)) throw new RuntimeException('Некорректное имя базы данных.');
    $dsn='mysql:host='.$host.';port='.$port.';dbname='.$name.';charset=utf8mb4';
    return new PDO($dsn,(string)($cfg['user']??''),(string)($cfg['password']??''),[
        PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES=>false,
        PDO::ATTR_STRINGIFY_FETCHES=>false,
        PDO::MYSQL_ATTR_INIT_COMMAND=>'SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci'
    ]);
}
function db(): PDO {
    static $pdo=null;
    if ($pdo instanceof PDO) return $pdo;
    $pdo=db_connect(database_config());
    return $pdo;
}
function db_schema_install(PDO $pdo): void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS mis_collections (
        collection VARCHAR(64) NOT NULL PRIMARY KEY,
        revision BIGINT UNSIGNED NOT NULL DEFAULT 0,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $pdo->exec("CREATE TABLE IF NOT EXISTS mis_records (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        collection VARCHAR(64) NOT NULL,
        record_key VARCHAR(191) NOT NULL,
        sort_order BIGINT NOT NULL DEFAULT 0,
        payload JSON NOT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_mis_collection_key (collection, record_key),
        KEY ix_mis_collection_order (collection, sort_order),
        CONSTRAINT fk_mis_records_collection FOREIGN KEY (collection) REFERENCES mis_collections(collection) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $pdo->exec("CREATE TABLE IF NOT EXISTS mis_meta (
        meta_key VARCHAR(100) NOT NULL PRIMARY KEY,
        meta_value TEXT NULL,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}
function db_ready(): bool {
    if (!database_configured()) return false;
    try { db()->query('SELECT 1'); return true; } catch (Throwable $e) { return false; }
}
function data_read(string $table): array {
    if (!preg_match('/^[a-z0-9_]{1,64}$/',$table)) throw new RuntimeException('Invalid collection');
    if (!database_configured()) return [];
    $stmt=db()->prepare('SELECT payload FROM mis_records WHERE collection=? ORDER BY sort_order ASC, id ASC');
    $stmt->execute([$table]); $rows=[];
    foreach($stmt->fetchAll() as $r) {
        $v=json_decode((string)$r['payload'],true,512,JSON_THROW_ON_ERROR);
        if ($table==='settings' && is_array($v)) return $v;
        $rows[]=$v;
    }
    return $rows;
}
function data_update(string $table, callable $cb): mixed {
    if (!preg_match('/^[a-z0-9_]{1,64}$/',$table)) throw new RuntimeException('Invalid collection');
    $pdo=db(); $pdo->beginTransaction();
    try {
        $lock=$pdo->prepare('INSERT IGNORE INTO mis_collections(collection) VALUES (?)'); $lock->execute([$table]);
        $lock=$pdo->prepare('SELECT revision FROM mis_collections WHERE collection=? FOR UPDATE'); $lock->execute([$table]); $lock->fetch();
        $q=$pdo->prepare('SELECT record_key,payload FROM mis_records WHERE collection=? ORDER BY sort_order ASC,id ASC FOR UPDATE'); $q->execute([$table]);
        if ($table==='settings') {
            $row=$q->fetch(); $rows=$row?json_decode((string)$row['payload'],true,512,JSON_THROW_ON_ERROR):[];
            if(!is_array($rows))$rows=[];
            $result=$cb($rows);
            $del=$pdo->prepare('DELETE FROM mis_records WHERE collection=?');$del->execute([$table]);
            $ins=$pdo->prepare('INSERT INTO mis_records(collection,record_key,sort_order,payload) VALUES(?,?,0,?)');
            $ins->execute([$table,'__settings__',json_encode($rows,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)]);
        } else {
            $rows=[]; foreach($q->fetchAll() as $r) $rows[]=json_decode((string)$r['payload'],true,512,JSON_THROW_ON_ERROR);
            $result=$cb($rows);
            $del=$pdo->prepare('DELETE FROM mis_records WHERE collection=?');$del->execute([$table]);
            $ins=$pdo->prepare('INSERT INTO mis_records(collection,record_key,sort_order,payload) VALUES(?,?,?,?)');
            foreach($rows as $i=>$row) {
                $key=(is_array($row)&&isset($row['id']))?(string)$row['id']:(string)$i;
                $payload=json_encode($row,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
                $ins->execute([$table,$key,$i,$payload]);
            }
        }
        $up=$pdo->prepare('UPDATE mis_collections SET revision=revision+1 WHERE collection=?');$up->execute([$table]);
        $pdo->commit(); return $result;
    } catch(Throwable $e) { if($pdo->inTransaction())$pdo->rollBack(); throw $e; }
}
function data_import_legacy(PDO $pdo,string $dataDir): array {
    $imported=[]; if(!is_dir($dataDir))return $imported;
    foreach(glob(rtrim($dataDir,'/').'/*.json')?:[] as $file) {
        $table=basename($file,'.json'); if(!preg_match('/^[a-z0-9_]{1,64}$/',$table))continue;
        $check=$pdo->prepare('SELECT COUNT(*) FROM mis_records WHERE collection=?');$check->execute([$table]);
        if((int)$check->fetchColumn()>0)continue;
        $raw=file_get_contents($file);$data=json_decode($raw?:'[]',true);
        if(json_last_error()!==JSON_ERROR_NONE || !is_array($data))continue;
        $pdo->beginTransaction();
        try {
            $mk=$pdo->prepare('INSERT IGNORE INTO mis_collections(collection) VALUES(?)');$mk->execute([$table]);
            $ins=$pdo->prepare('INSERT INTO mis_records(collection,record_key,sort_order,payload) VALUES(?,?,?,?)');
            if($table==='settings') {
                $ins->execute([$table,'__settings__',0,json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)]);
                $imported[$table]=1;
            } else {
                foreach(array_values($data) as $i=>$row) {
                    $key=(is_array($row)&&isset($row['id']))?(string)$row['id']:(string)$i;
                    $ins->execute([$table,$key,$i,json_encode($row,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)]);
                }
                $imported[$table]=count($data);
            }
            $pdo->commit();
        } catch(Throwable $e) {if($pdo->inTransaction())$pdo->rollBack();throw $e;}
    }
    return $imported;
}
function next_id(array $rows): int { $m=0; foreach($rows as $r)$m=max($m,(int)($r['id']??0)); return $m+1; }
function setting(string $key,string $default=''): string { if(!database_configured())return $default; $a=data_read('settings'); return (string)($a[$key]??$default); }
function find_by_id(string $table,int $id): ?array { foreach(data_read($table) as $r)if((int)($r['id']??0)===$id)return $r; return null; }
function current_staff(): ?array { if(!database_configured()||!isset($_SESSION['staff_id']))return null; return find_by_id('staff',(int)$_SESSION['staff_id']); }
function current_patient(): ?array { if(!database_configured()||!isset($_SESSION['patient_id']))return null; return find_by_id('patients',(int)$_SESSION['patient_id']); }
function require_staff(array $roles=[]): array { $u=current_staff(); if(!$u)redirect('login.php?type=staff'); if($roles&&!in_array($u['role']??'', $roles,true)&&($u['role']??'')!=='admin'){http_response_code(403);exit('Недостаточно прав.');} return $u; }
function require_patient(): array { $u=current_patient(); if(!$u)redirect('login.php?type=patient'); return $u; }
function audit(string $action,string $entity,int|string $entityId,string $actorType='staff',int|string|null $actorId=null): void { if(!database_configured())return; data_update('audit',function(&$rows)use($action,$entity,$entityId,$actorType,$actorId){$rows[]=['id'=>next_id($rows),'action'=>$action,'entity'=>$entity,'entity_id'=>(string)$entityId,'actor_type'=>$actorType,'actor_id'=>$actorId,'ip'=>substr((string)($_SERVER['REMOTE_ADDR']??''),0,64),'created_at'=>date('c')];}); }
function format_date(?string $v): string { if(!$v)return '—';$t=strtotime($v);return $t?date('d.m.Y',$t):e($v); }
function doc_type_options(): array { return ['Справка о состоянии здоровья','Справка о состоянии здоровья ребёнка','Выписка из амбулаторной медицинской карты','Заключение врача-специалиста','Справка о посещении врача','Направление к врачу-специалисту','Направление на лабораторное исследование','Направление на инструментальное обследование','Предоперационное заключение','Сведения о проведённой операции','Выписной эпикриз','Направление на госпитализацию','Санаторно-курортная карта ребёнка','Медицинская справка о состоянии здоровья ребёнка для организации отдыха','Медицинская карта пациента амбулаторная','Талон пациента амбулаторный','Справка для получения путёвки на санаторно-курортное лечение','Санаторно-курортная карта','Медицинская выписка']; }
function specialty_options(): array { return ['Терапия','Общая врачебная практика (семейная медицина)','Педиатрия','Неонатология','Акушерство и гинекология','Аллергология и иммунология','Анестезиология-реаниматология','Гастроэнтерология','Гематология','Гериатрия','Дерматовенерология','Детская кардиология','Детская онкология','Детская онкология-гематология','Детская урология-андрология','Детская хирургия','Детская эндокринология','Детская стоматология','Инфекционные болезни','Кардиология','Клиническая лабораторная диагностика','Колопроктология','Неврология','Нефрология','Нейрохирургия','Онкология','Оториноларингология','Офтальмология','Пульмонология','Психиатрия','Психиатрия-наркология','Психотерапия','Ревматология','Рентгенология','Стоматология','Стоматология детская','Стоматология ортопедическая','Стоматология терапевтическая','Стоматология хирургическая','Травматология и ортопедия','Урология','Хирургия','Эндокринология','Физиотерапия','Физическая и реабилитационная медицина','Функциональная диагностика','Ультразвуковая диагностика','Эндоскопия','Фтизиатрия','Профпатология','Детская неврология','Детская травматология и ортопедия','Детская офтальмология','Детская оториноларингология','Детская дерматовенерология']; }
function icd10_catalog(): array {
 $imported=data_read('icd10'); if(count($imported)>0)return $imported;
 return [['I10','Эссенциальная (первичная) гипертензия'],['E11.9','Сахарный диабет 2 типа без осложнений'],['J06.9','Острая инфекция верхних дыхательных путей неуточнённая'],['M42.1','Остеохондроз позвоночника у взрослых'],['M54.5','Боль внизу спины'],['S82.4','Перелом только малоберцовой кости'],['S82.5','Перелом внутренней (медиальной) лодыжки'],['S82.6','Перелом наружной (латеральной) лодыжки'],['S82.7','Множественные переломы голени'],['K21.9','Гастроэзофагеальный рефлюкс без эзофагита'],['K29.7','Гастрит неуточнённый'],['J45.9','Астма неуточнённая'],['E78.5','Гиперлипидемия неуточнённая'],['I25.1','Атеросклеротическая болезнь сердца'],['D50.9','Железодефицитная анемия неуточнённая'],['G43.9','Мигрень неуточнённая'],['N39.0','Инфекция мочевыводящих путей без уточнения локализации'],['H52.1','Миопия'],['M17.9','Гонартроз неуточнённый'],['R51','Головная боль']];
}
function age_years(?string $birthDate): ?int { if(!$birthDate)return null;try{return(new DateTime($birthDate))->diff(new DateTime('today'))->y;}catch(Throwable $e){return null;} }
function valid_iso_date(string $value): bool { if($value==='')return true;$d=DateTime::createFromFormat('!Y-m-d',$value);return $d instanceof DateTime&&$d->format('Y-m-d')===$value; }
function utf8_lower(string $value): string { if(function_exists('mb_strtolower'))return mb_strtolower($value,'UTF-8');return strtolower($value); }
function time_minutes(string $value): ?int { if(!preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/',$value,$m))return null;return((int)$m[1])*60+(int)$m[2]; }
function appointment_overlaps(string $date,string $time,int $duration,array $existing): bool { $start=time_minutes($time);if($start===null)return true;$end=$start+max(5,min(240,$duration));foreach($existing as $a){if(($a['status']??'')!=='Подтверждена'||($a['scheduled_date']??'')!==$date)continue;$other=time_minutes((string)($a['scheduled_time']??''));if($other===null)continue;$otherEnd=$other+max(5,min(240,(int)($a['duration_minutes']??20)));if($start<$otherEnd&&$other<$end)return true;}return false; }
function role_label(string $role): string { return ['admin'=>'Главный администратор','doctor'=>'Врач','registrar'=>'Регистратура','nurse'=>'Медсестра','lab'=>'Лаборатория','pharmacist'=>'Фармацевт','manager'=>'Руководитель','surgeon'=>'Хирург','anesthesiologist'=>'Анестезиолог','operating_nurse'=>'Операционная медсестра','radiologist'=>'Врач-рентгенолог'][$role]??$role; }
function render_header(string $title): void {
 $f=get_flash();$s=current_staff();$p=current_patient();$name=$s['full_name']??($p['full_name']??'Гость');
 ?><!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#078447"><title><?=e($title)?> — МИС PAI-DOMEN</title><link rel="stylesheet" href="assets/css/app.css"><link rel="manifest" href="manifest.webmanifest"><link rel="icon" href="assets/icons/med-logo.svg" type="image/svg+xml"></head><body><header class="topbar"><a class="brand" href="index.php"><?php $brandLogo=setting('logo_file','assets/icons/med-logo.svg'); ?><img src="<?=e($brandLogo)?>" alt="Логотип медицинской организации"><span><b><?=e(setting('organization','МИС PAI-DOMEN'))?></b><small>Медицинская информационная система</small></span></a><nav class="topnav"><a href="index.php">Главная</a><a href="index.php#services">Возможности</a><a href="index.php#about">О системе</a><a href="pro.php">Pro-доступ</a><?php if($s):?><a href="staff.php">Рабочее место</a><?php elseif($p):?><a href="patient.php">Личный кабинет</a><?php else:?><a href="login.php?type=patient">Пациентам</a><?php endif;?></nav><div class="top-right"><?php if($s||$p):?><span class="user-chip">● <?=e($name)?></span><a class="btn btn-outline btn-sm" href="logout.php">Выйти</a><?php else:?><a class="btn btn-green btn-sm" href="login.php?type=patient">Личный кабинет</a><?php endif;?></div><button class="menu-toggle" aria-label="Меню">☰</button></header><main class="page-wrap"><?php if($f):?><div class="alert <?=e($f['type'])?>"><?=e($f['message'])?></div><?php endif;?><?php
}
function render_footer(): void { ?></main><footer class="footer"><div><b>МИС PAI-DOMEN</b><span>Информационная система медицинской организации</span><div class="footer-contact"><a href="mailto:proverka29.ru@internet.ru">proverka29.ru@internet.ru</a><a href="tel:+79532687099">+7 953 268-70-99</a><a href="hospital-join.php">Подключить медицинскую организацию</a><a href="pro.php">Pro-доступ</a></div></div><small>© <?=date('Y')?> · Доступ к данным защищён авторизацией</small></footer><script src="assets/js/app.js"></script><script src="assets/js/icd10-picker.js"></script></body></html><?php }
