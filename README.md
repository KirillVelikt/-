# PAI-DOMEN — исходники сайта 2.8.1

Этот репозиторий содержит исходный код веб-сайта PHP, схемы MySQL/MariaDB, документацию и исходные проекты Android/Electron/PWA из архива 2.8.1.

## Важно
- Не загружайте реальные медицинские данные, документы пациентов и секреты.
- `config/database.php`, `config/mail.local.php`, `.env` и runtime-каталоги исключены.
- Перед реальным применением проверьте настройки хостинга, HTTPS, права на `storage/`, резервные копии и безопасность.
- Версия 2.8.1 не обеспечивает полноценную изоляцию данных между медицинскими организациями; не используйте её для обмена реальными пациентскими данными между клиниками.

## Основные файлы
- `index.php`, `login.php`, `staff.php`, `patient.php`, `patient-card.php`
- `database/schema.sql`, `install.php`
- `actions/`, `app/`, `assets/`
- `clients/android/`, `clients/desktop/`

См. `README_2_8_RU.txt` и `GITHUB_UPLOAD_GUIDE_RU.md`.