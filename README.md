# Город говорит

REST API и Vue-приложение с общей городской лентой: новости жителей, объявления организаций, мероприятия и официальные сообщения администраций.

Подробное ТЗ находится в [PROJECT_SPEC.md](PROJECT_SPEC.md).

## Стек

- Laravel 13, PHP 8.4, Sanctum;
- Vue 3, TypeScript, Pinia, Vue Router, Axios, Vite;
- PostgreSQL 17;
- Redis 8 и отдельный queue worker;
- Nginx и Docker Compose.

## Быстрый запуск

```bash
cp backend/.env.example backend/.env
docker compose build
docker compose up -d
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate
```

Адреса после запуска:

- frontend: http://localhost:5173;
- API: http://localhost:8080/api/v1;
- health check: http://localhost:8080/up.

Полезные команды:

```bash
make up
make down
make migrate
make test
make logs
```

## Структура

```text
backend/
  app/Actions/       бизнес-операции
  app/Adapters/      реализации внешних интеграций
  app/Contracts/     контракты Actions и интеграций
  app/DTO/           DTO внешних данных
  app/Enums/         роли, статусы и типы
  app/Http/          контроллеры, Form Requests, Resources
  app/Jobs/          фоновые задачи
  app/Models/        доменные модели
  app/Policies/      авторизация ресурсов
  app/Queries/       чтение и фильтрация ленты
frontend/
  src/api/           HTTP-клиент
  src/components/    UI-компоненты
  src/router/        маршруты SPA
  src/stores/        Pinia stores
  src/types/         TypeScript-типы
  src/views/         страницы
docker/nginx/        конфигурация web-сервера
```

## Архитектурные решения

- `Publication` объединяет разные типы материалов в одну ленту.
- Общие просмотры хранятся счётчиком, уникальные — отдельными записями по пользователю или анонимному fingerprint; популярность определяется по уникальным просмотрам.
- География имеет уровни `Region -> City -> District`; выбор региона включает публикации всех его городов и округов.
- `Event` хранит специфичные поля мероприятия отдельно.
- `PublishPublicationAction` отвечает за допустимый переход состояния и запуск Job.
- `WeatherClientContract` изолирует приложение от Open-Meteo.
- `FetchEventWeatherJob` идемпотентно обновляет прогноз через `updateOrCreate`.
- Доступ к публикациям регулируется `PublicationPolicy`.
- Комментарии поддерживают до четырёх изображений, пользовательские жалобы рассматриваются администраторами и модераторами.
- Профиль хранит аватар, сведения о пользователе и множественные подписки на регионы и города; эти подписки формируют персональную ленту.
- Справочник географии синхронизируется командой `php artisan locations:import-russia`; форма использует серверный autocomplete и не загружает тысячи населённых пунктов в браузер.
- Контроллеры принимают HTTP-запрос, вызывают прикладной слой и возвращают Resource.

## Ближайшие этапы

1. Справочники регионов и городов, factories и seeders.
2. Полный CRUD публикаций и организаций.
3. Модерация, жалобы и регистрации на мероприятия.
4. Полные формы авторизации и публикации во Vue.
5. Feature/Unit-тесты для Policies, Action, Job и HTTP Adapter.

## Публикации и обсуждения

Автор создаёт публикацию как черновик, затем может отредактировать, удалить, сразу опубликовать или запланировать выпуск на будущую дату. Список черновиков, отклонённых и запланированных материалов доступен во frontend по адресу `/my/publications`; scheduler каждую минуту запускает `publications:publish-scheduled`.

Основные защищённые API-маршруты:

- `GET /api/v1/my/publications/unpublished` — собственные черновики и отложенные материалы;
- `PATCH` / `DELETE /api/v1/publications/{publication}` — изменить или удалить доступный автору материал;
- `POST /api/v1/publications/{publication}/publish` и `/schedule` — опубликовать сейчас или отложить;
- `POST /api/v1/publications/{publication}/comments/{comment}/replies` — ответить на комментарий;
- `POST /api/v1/publications/{publication}/comments/{comment}/like` — переключить отметку «нравится».

`PublicationPolicy` и `CommentPolicy` ограничивают изменение собственными материалами. Контроллеры публикаций и комментариев только выполняют авторизацию, передают DTO в Actions по Contracts и возвращают API Resources. Создание, редактирование, планирование, ответы и отметки вынесены в `app/Actions`.

## Очереди и внешние сервисы

`FetchEventWeatherJob` получает прогноз Open-Meteo для мероприятия; `SyncKudagoCityEvents` синхронизирует афишу KudaGo. Обе задачи имеют лимиты попыток и времени; KudaGo также использует backoff и `failed()` для итогового логирования. HTTP-клиенты используют connect/read timeout, повторяют временные ошибки сети, 429 и 5xx, и получают URL/таймауты только из `config/services.php` и `.env`.

Перед запуском worker убедитесь, что Redis доступен: `docker compose up -d queue scheduler`. Для проверки API и интеграций запускайте `make test`; для frontend — `cd frontend && npm run build`.
