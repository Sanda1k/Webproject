Gastro Chef — сервис доставки здорового питания
Сквозной индивидуальный учебный проект по дисциплине «Веб-программирование».

- Название проекта: Gastro Chef
- Идея и назначение: Сервис ежедневной доставки правильного и сбалансированного питания с возможностью выбора программ, подсчетом КБЖУ и оформлением заказов.
- Текущее состояние: Реализована семантическая HTML5-структура главной страницы (без CSS и JS), подготовлены Product Brief и семантическая карта.
- Дизайн-макет проекта: https://www.figma.com/design/MacGFpmxh0nGZn3o5q3IzL/Gastro-Chef--?node-id=0-1&p=f&t=rCiXxnpMbZV3qzNF-0
- Автор: Газизуллин Азат Рустемович

## Запуск

1. **Среда разработки:** проект проверен в GitHub Codespaces (PHP 8.4, MySQL 8.4, phpMyAdmin).
2. **Настройки подключения:** скопировать `config/config.example.php` в `config/config.php` и при необходимости указать параметры MySQL (по умолчанию в Codespaces: `host = 127.0.0.1`, `port = 3306`, `name = gastro_chef`, `user = root`, `password = ''`, `debug = false`, `session_secure = null`). При `session_secure = null` флаг `Secure` у cookie включается автоматически для HTTPS/Codespaces и отключается на локальном HTTP. Файл `config/config.php` не отслеживается Git.
3. **База данных (выбрать один вариант):**
   - **Чистая учебная база:** выполнить по порядку `database/schema.sql` (создаёт `gastro_chef` и таблицы `categories`, `users`, `orders` — **удаляет существующие таблицы**) и `database/seed.sql` (заполняет 6 направлений питания и стартовые заявки). Команды:
     ```bash
     mariadb -h 127.0.0.1 -u root < database/schema.sql
     mariadb -h 127.0.0.1 -u root < database/seed.sql
     ```
     Аккаунт пользователя создаётся через форму регистрации.
   - **Существующая база практики №7 (с сохранением записей):** сделать резервную копию, затем один раз применить `database/migration_08_auth.sql` (повторно миграцию не запускать):
     ```bash
     mariadb-dump -h 127.0.0.1 -u root --single-transaction --databases gastro_chef > "$HOME/gastro_chef-before-08.sql"
     mariadb -h 127.0.0.1 -u root < database/migration_08_auth.sql
     ```
4. **Запуск веб-сервера:** выполнить в корне проекта `php -S 0.0.0.0:8080` и открыть во вкладке Ports закрытый (Private) адрес порта `8080`. Для просмотра базы через phpMyAdmin вручную добавить Private-порт `8081`.
### Публичные и защищённые действия (практика №8)

- **Публичные (доступны гостю):** просмотр программ питания (`GET api/categories.php`), обезличенного списка последних заявок (`GET api/orders.php`) и состояния сессии (`GET api/session.php`).
- **Защищённые (требуют входа и CSRF-токена):** оформление заявки (`POST api/orders.php`). Автор заявки определяется сервером по сессии (`orders.user_id`).