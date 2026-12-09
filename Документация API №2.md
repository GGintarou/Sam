# Самостоятельная работа № 2

**Дисциплина:** МДК.09.01 «Проектирование и разработка веб-приложений»  
**Тема:** REST API учебного планировщика на Laravel  
**Выполнил:** Прокопьев Кирилл  
**Группа:** ВЕБ-24-1

## Запуск

Требуются PHP 8.2 или новее с PDO SQLite и Composer. В PowerShell из корневой папки работы выполните команды ниже. Уже существующий файл `.env` сохраняется.

```powershell
cd api
composer install
if (!(Test-Path .env)) { Copy-Item .env.example .env }
if (!(Test-Path database/database.sqlite)) { New-Item database/database.sqlite -ItemType File }
if (Select-String -Path .env -Pattern '^APP_KEY=$' -Quiet) { php artisan key:generate }
php artisan migrate
php artisan serve
```

Для повторного запуска достаточно `php artisan serve`. Базовый адрес API — `http://127.0.0.1:8000/api`.

## Ресурсы

| Метод | Путь | Результат |
|---|---|---|
| POST | /register | Создание пользователя и токена, 201 |
| POST | /login | Получение токена по почте и паролю, 200 |
| POST | /logout | Отзыв текущего токена, 204 |
| GET | /tasks?page=1 | Сводка и страница из 20 задач, 200 |
| POST | /tasks | Создание задачи, 201 |
| GET | /tasks/{id} | Получение задачи, 200 |
| PATCH или PUT | /tasks/{id} | Изменение переданных полей, 200 |
| DELETE | /tasks/{id} | Удаление задачи, 204 |

Передавайте `Accept: application/json`. Маршруты задач и выход требуют заголовок `Authorization: Bearer <token>`. Токен действует 24 часа. Запрос без действительного токена возвращает 401, обращение к отсутствующей или чужой задаче — 404, ошибка проверки полей — 422.

У задачи есть обязательное при создании строковое поле `title` длиной до 120 символов, необязательный срок `due_on` в формате ГГГГ-ММ-ДД или `null` и логическое поле `done`, равное `false` по умолчанию. Список задач находится в `tasks.data`, ссылка на следующую страницу — в `tasks.next_page_url`. Сводка `summary` содержит числа активных и завершённых задач.

## Пример запросов из PowerShell

```powershell
$base = 'http://127.0.0.1:8000/api'
$account = @{ name = 'Студент'; email = 'student@example.test'; password = 'study-password-2026' } | ConvertTo-Json -Compress
$registration = $account | curl.exe -fsS "$base/register" -H 'Accept: application/json' -H 'Content-Type: application/json' --data-binary '@-' | ConvertFrom-Json
$auth = "Authorization: Bearer $($registration.token)"
$body = @{ title = 'Read chapter'; due_on = '2026-12-15' } | ConvertTo-Json -Compress
$task = $body | curl.exe -fsS "$base/tasks" -H 'Accept: application/json' -H $auth -H 'Content-Type: application/json' --data-binary '@-' | ConvertFrom-Json
curl.exe -fsS "$base/tasks" -H 'Accept: application/json' -H $auth
'{"done":true}' | curl.exe -fsS -X PATCH "$base/tasks/$($task.id)" -H 'Accept: application/json' -H $auth -H 'Content-Type: application/json' --data-binary '@-'
curl.exe -fsS -X DELETE "$base/tasks/$($task.id)" -H 'Accept: application/json' -H $auth
curl.exe -fsS -X POST "$base/logout" -H 'Accept: application/json' -H $auth
```

Для уже зарегистрированного пользователя используйте `/login` вместо `/register`. Поле `name` при входе можно опустить.

## Реализация и проверки

SQLite хранит пользователей, задачи и токены Sanctum. Контроллер выбирает задачи через связь текущего пользователя, включая запросы на изменение и удаление. Вход и регистрация ограничены десятью запросами в минуту. Сводка кэшируется отдельно для каждого пользователя на 30 секунд и сбрасывается при изменении задач. Индекс по владельцу и идентификатору поддерживает выборку задач в порядке добавления. Простая пагинация исключает отдельный подсчёт всех записей для определения числа страниц.

Из папки API команда `php artisan test` выполняет автоматические проверки на изолированной базе SQLite.

Выполнены 3 автоматических теста с 29 проверками. Тест API подтвердил обработку недопустимых данных, изоляцию задач разных пользователей, обновление кэшированной сводки после изменений и отзыв токена при выходе.

При проверке через cURL локальный сервер вернул 401 без токена и после его отзыва. Регистрация и создание задачи вернули 201, получение списка и обновление — 200, удаление и выход — 204. Нагрузочный тест не проводился. Очередь в основных операциях не используется, поскольку клиенту сразу нужен результат записи.

Источник — [документация Laravel Sanctum](https://laravel.com/php/docs/12.x/sanctum).
