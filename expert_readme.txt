EcoCity — инструкция для эксперта
=================================

Структура репозитория
---------------------
  ecocity/          проект Laravel
  db/ecocity.sql    дамп БД (структура + демонстрационные данные)
  db/er-diagram.png ER-диаграмма
  .githooks/        Git-хуки проекта
  decisions.md      архитектурные решения
  CHANGELOG.md      журнал изменений

Требования к окружению
----------------------
  - PHP 8.3+ (проверено на 8.5) с расширениями pdo_mysql, mbstring, fileinfo, openssl
    и ОБЯЗАТЕЛЬНО gd с поддержкой WebP (обработка изображений мероприятий).
    Проверка: php -r "var_dump(gd_info()['WebP Support']);"  → bool(true)
    В OSPanel подходит C:\OSPanel\modules\PHP-8.5\php.exe.
    (Сборка herd-lite не содержит GD: приложение работает, но загрузка изображений
    невозможна, а 2 теста изображений пропускаются.)
  - Composer 2.
  - MySQL 8.0+ (используются CHECK-ограничения и генерируемые столбцы).
  - Node.js не нужен: стили лежат готовыми в public/css, сборки фронтенда нет.

Установка и запуск
------------------
  1. cd ecocity
  2. composer install
  3. copy .env.example .env      (Linux/macOS: cp .env.example .env)
     Указать в .env подключение к MySQL: DB_HOST, DB_PORT, DB_USERNAME, DB_PASSWORD.
     Остальное уже настроено: DB_DATABASE=ecocity, MAIL_MAILER=log,
     QUEUE_CONNECTION=database, APP_LOCALE=ru.
  4. php artisan key:generate
  5. Создать две базы (utf8mb4):
       CREATE DATABASE ecocity      CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
       CREATE DATABASE ecocity_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  6. php artisan migrate:fresh --seed
     Альтернатива: импортировать db/ecocity.sql в базу ecocity.
     ВАЖНО: даты демонстрационных данных отсчитываются от момента запуска сидера,
     поэтому для проверки сценариев лучше migrate:fresh --seed, а не старый дамп.
  7. php artisan storage:link      (ссылка public/storage для изображений мероприятий)
  8. php artisan serve             → http://localhost:8000

  Планировщик (автозакрытие регистрации каждую минуту):
       php artisan schedule:work           — в отдельном окне на время проверки
     или разово: php artisan events:close-registrations
     (в продакшене — cron: * * * * * php artisan schedule:run)

  Обработчик очереди (письма об отмене мероприятия и письма по заявкам волонтёров):
       php artisan queue:work
     Письма пишутся в storage/logs/laravel.log (MAIL_MAILER=log).

  Тесты (используют отдельную базу ecocity_test, задана в phpunit.xml):
       php artisan test
     Ожидаемо: все тесты проходят (на PHP без GD — 2 теста изображений пропускаются).

  Нагрузочные данные (не вызываются по умолчанию):
       php artisan db:seed --class=LoadTestSeeder
     Добавляет 2000 пользователей (load0001…load2000@ecocity.test, пароль loadpass1),
     300 команд, 200 мероприятий с регистрациями.

  Проверка отката миграций:
       php artisan migrate:rollback --step=999

Учётные данные демонстрационных пользователей
---------------------------------------------
  admin@ecocity.wsk    / adminpass    Администратор EcoCity
  admin2@ecocity.wsk   / adminpass2   Второй администратор
  user01@ecocity.wsk … user30@ecocity.wsk / userpass1

  Капитаны: user01 «Зелёный патруль», user06 «Чистый берег», user13 «Эко-десант»,
            user21 «Листопад», user24 «Городские садовники», user26 «Одиночка».
  «Старая гвардия» расформирована (в ней раньше состоял user27).
  Без команды: user27, user28, user29.
  user30 заблокирован (вход невозможен, «Нарушение правил сообщества»).
  user29 создан из одобренной заявки волонтёра; входит с паролем userpass1.

  Приглашение «Чистого берега»:
    действующее:   http://localhost:8000/invite/TESTINVITE0000000000000000000000000000001
    просроченное:  http://localhost:8000/invite/TESTINVITE0000000000000000000000000000002

Основные разделы
----------------
  /                 главная        /events          мероприятия
  /about            о компании     /teams           команды (после входа)
  /volunteer        заявка волонтёра
  /notifications    уведомления
  Администратор:  /applications, /users (+ экспорт CSV), /events/new, /audit, /reports

Известные ограничения
---------------------
  - Почта не отправляется реально: MAIL_MAILER=log, письма видны в storage/logs/laravel.log.
  - Без запущенного планировщика статус «Регистрация закрыта» не выставляется автоматически,
    но регистрации после окончания периода всё равно отклоняются (проверка времени
    выполняется при каждой операции).
  - Без запущенного queue:work письма остаются в таблице jobs.
  - Ограничение частоты запросов (вход, форма волонтёра) хранится в кэше (database):
    при многократной ручной проверке его можно сбросить командой php artisan cache:clear.
  - Защита от превышения лимита при параллельной регистрации рассчитана на MySQL
    (SELECT … FOR UPDATE + уровень изоляции READ COMMITTED, см. decisions.md).
