<?php
declare(strict_types=1);
/** Публичные параметры SMTP. Секрет хранится отдельно в mail.local.php. */
return [
    'from_email' => 'proverka29.ru@internet.ru',
    'from_name' => 'МИС PAI-DOMEN',
    'smtp_host' => 'smtp.mail.ru',
    'smtp_port' => 465,
    'smtp_secure' => 'ssl',
    'smtp_username' => 'proverka29.ru@internet.ru',
    'smtp_password' => '',
    'timeout' => 15,
];
