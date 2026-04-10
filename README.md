# CheckUrl

Сервис коротких ссылок на Yii2 Basic с Ajax-формой, генерацией QR-кода и логированием переходов.

## Стек

- PHP 8.3
- Yii2 Basic 2.0.54
- MySQL 8.4
- jQuery 3.7
- Bootstrap 5
- Docker Compose

## Структура данных

Таблица `short_url`:

- `original_url` — исходная ссылка
- `url_hash` — SHA-256 хэш исходного URL
- `short_code` — короткий код длиной 8 символов
- `visit_count` — количество переходов
- `last_visited_at` — время последнего перехода
- `created_at` — время создания записи

Таблица `short_url_visit`:

- `short_url_id` — ссылка на `short_url`
- `ip_address` — внешний IP клиента
- `user_agent` — User-Agent клиента
- `created_at` — время перехода

## Запуск через Docker

### 1. Поднять контейнеры

```bash
docker compose up -d --build
```

### 2. Применить миграции

Миграции запускаются отдельной командой вручную:

```bash
docker compose exec app php yii migrate --interactive=0
```

Приложение будет доступно по адресу:

```text
http://localhost:8080
```

Параметры контейнеров:

- приложение: `checkurl-app`
- база данных: `checkurl-db`
- HTTP-порт: `8080`
- MySQL-порт: `33060`

Остановить проект:

```bash
docker compose down
```

Остановить проект вместе с volume базы:

```bash
docker compose down -v
```

## Проверка после запуска

Прогон тестов внутри контейнера:

```bash
docker compose exec app php vendor/bin/codecept run unit,functional
```

Ручная проверка:

1. Открыть `http://localhost:8080`.
2. Ввести валидный доступный URL.
3. Убедиться, что без перезагрузки появляются короткая ссылка и QR-код.
4. Открыть короткую ссылку и убедиться, что происходит редирект.
5. Проверить, что счетчик переходов увеличивается.

## Основные маршруты

- `/` — главная страница
- `POST /short-url/create` — Ajax-создание короткой ссылки
- `/r/<code>` — переход по короткой ссылке