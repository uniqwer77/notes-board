# SnowNotes (`notes-board`)

Веб-приложение для создания, просмотра, редактирования и удаления заметок («снежков») с автоматическим анализом текста через Yandex Cloud Function, хранением статики в Yandex Object Storage, балансировкой через Yandex ALB, изолированной сетью VPC, описанием всей инфраструктуры в Terraform и мониторингом в Yandex Monium.

---

## 1. Архитектура

```text
Пользователь (браузер)
   │
   ├── HTTPS ──► Yandex Object Storage (бакет snownotes-static)
   │                └── static/{css,js,img}/* с корректными MIME-типами
   │
   └── HTTP :80 ──► Yandex Application Load Balancer (публичный IP, SG: sg-alb)
                       │  healthcheck: GET /health
                       ▼ приватная подсеть (без публичного IP, SG: sg-app)
                    ВМ Ubuntu 24.04 (Docker Compose)
                       ├── nginx:1.27-alpine   (:80)
                       ├── php:8.3-fpm         (Laravel 13)
                       └── postgres:16-alpine  (доступен только внутри Docker-сети)
                              │
                              ▼ HTTPS (через NAT-шлюз)
                         Yandex Cloud Function (Python 3.12)
                            └── анализ текста: word_count, reading_time_sec, tags
```

Все метрики и логи ALB и Cloud Function собираются в **Yandex Monium** (дашборд `snownotes-dashboard` и алерт `snownotes-alb-5xx`).

---

## 2. Стек и версии

| Компонент | Технология / версия |
|---|---|
| Backend | PHP `8.3` (`php:8.3-fpm`), Laravel `^13.17` |
| База данных | PostgreSQL `16` (`postgres:16-alpine`) |
| Веб-сервер | Nginx `1.27` (`nginx:1.27-alpine`) |
| Frontend | Blade, Vanilla CSS/JS (вынесены в `app/public/static/`), Vite `^8.0`, Tailwind CSS `^4.0` |
| Serverless | Yandex Cloud Functions, Python `3.12` (без внешних зависимостей) |
| Хранилище статики | Yandex Object Storage |
| Балансировщик | Yandex Application Load Balancer (L7) |
| Сеть | Yandex VPC (публичная и приватная подсети, NAT-шлюз, Security Groups) |
| IaC | Terraform `>= 1.5.0`, провайдеры `yandex-cloud/yandex` (`v0.272.0`), `hashicorp/archive` (`v2.8.1`) |
| Наблюдаемость | Yandex Monium (дашборды, логи, алерты, уведомления) |
| Контейнеризация | Docker и Docker Compose |

---

## 3. Структура репозитория

```text
.
├── app/                         # Laravel-приложение
│   ├── app/Http/Controllers/    # NoteController (CRUD)
│   ├── app/Models/              # Модель Note
│   ├── app/Services/            # NoteAnalyzerService (вызов Cloud Function)
│   ├── database/migrations/     # Миграция таблицы notes (+ word_count, reading_time_sec, tags)
│   ├── public/static/           # Статика (css, js, img), публикуемая в Object Storage
│   ├── resources/views/         # Blade-шаблоны
│   ├── routes/web.php           # Маршруты CRUD и GET /health
│   └── tests/Feature/           # NoteCrudTest
├── docker/
│   ├── nginx/default.conf       # Конфигурация Nginx
│   └── php/Dockerfile           # Образ PHP 8.3-FPM + расширения + Composer
├── functions/
│   └── note-analyzer/index.py   # Yandex Cloud Function (точка входа: index.handler)
├── terraform/                   # Единая спецификация инфраструктуры (IaC)
│   ├── versions.tf              # Версии Terraform и провайдеров
│   ├── providers.tf             # Провайдер Yandex Cloud (токен из env YC_TOKEN)
│   ├── variables.tf             # Входные переменные (секреты: sensitive = true)
│   ├── terraform.tfvars.example # Шаблон переменных без секретов
│   ├── network.tf               # VPC, подсети, NAT, route table, sg-alb, sg-app
│   ├── storage.tf               # Бакет Object Storage + автозагрузка статики с MIME-типами
│   ├── serverless.tf            # Архивация и деплой Cloud Function
│   ├── compute.tf               # Приватная ВМ Ubuntu 24.04 без публичного IP
│   ├── alb.tf                   # Target Group, Backend Group (/health), HTTP Router, ALB
│   ├── outputs.tf               # Выходные адреса (ALB IP, URL бакета, функции и ВМ)
│   └── templates/
│       └── cloud-init.yaml.tftpl
├── cloud-init.yaml.example      # Шаблон user-data для ручного запуска ВМ (без секретов)
├── docker-compose.yml           # Локальный стек (app, nginx, postgres)
└── README.md
```

---

## 4. Локальный запуск

### Требования
- Docker и Docker Compose (или Docker Desktop)

### Пошаговая инструкция

1. Клонируйте репозиторий и перейдите в папку проекта:
   ```bash
   git clone https://github.com/uniqwer77/notes-board.git
   cd notes-board
   ```

2. Создайте файл переменных окружения Laravel:
   ```bash
   cp app/.env.example app/.env
   ```
   При необходимости укажите в `app/.env`:
   - `ASSET_URL` — базовый URL бакета Object Storage (например, `https://storage.yandexcloud.net/snownotes-static`). Если оставить пустым, статика отдаётся локально с `/static/...`.
   - `NOTE_ANALYZER_URL` — HTTPS URL функции `note-analyzer`.
   - `NOTE_ANALYZER_TOKEN` — секрет для заголовка `X-Analyzer-Token` (при пустом `NOTE_ANALYZER_URL` заметки всё равно сохраняются, но без автоматического анализа).

3. Запустите контейнеры:
   ```bash
   docker compose up -d --build
   ```

4. Установите PHP-зависимости, сгенерируйте ключ и выполните миграции:
   ```bash
   docker compose exec app composer install
   docker compose exec app php artisan key:generate
   docker compose exec app php artisan migrate
   ```

5. Откройте приложение в браузере:
   - Заметки (CRUD): `http://localhost:8080/notes`
   - Проверка здоровья: `http://localhost:8080/health` (возвращает `200 OK`, `ok`)

---

## 5. Развёртывание в Yandex Cloud через Terraform

Вся инфраструктура описана в каталоге `terraform/` (без хранения ключей, паролей и `.tfstate` в Git).

### 5.1. Подготовка переменных

```bash
cd terraform
cp terraform.tfvars.example terraform.tfvars
```

Заполните в `terraform.tfvars`:
- `cloud_id`, `folder_id` — идентификаторы облака и каталога.
- `zone` — зона доступности (по умолчанию `ru-central1-a`).
- `bucket_name` — глобально уникальное имя бакета (только строчные латинские буквы, цифры и дефисы `-`, без `_`).
- `ssh_public_key` — ваш публичный SSH-ключ (`.pub`).
- `analyzer_token` и `db_password` — секреты (можно также передать через `TF_VAR_analyzer_token` и `TF_VAR_db_password`).

### 5.2. Авторизация

Передайте IAM-токен или путь к ключу сервисного аккаунта **через переменную окружения** (не в `.tf`-файлах):

```powershell
# PowerShell
$env:YC_TOKEN = "<ваш IAM-токен>"
```

```bash
# Bash
export YC_TOKEN="<ваш IAM-токен>"
```

### 5.3. Инициализация, проверка и развёртывание

```bash
terraform init
terraform validate
terraform plan
terraform apply
```

После `terraform apply` в `outputs` будут выведены:
- `alb_public_ip` — публичный IPv4 балансировщика
- `app_url` — адрес приложения (`http://<alb_public_ip>/notes`)
- `static_bucket_url` — URL бакета статики в Object Storage
- `cloud_function_url` — URL функции `note-analyzer`
- `vm_internal_ip` — внутренний IPv4 приватной ВМ

> **Примечание:** файлы `.env`, `app/.env`, `cloud-init.yaml`, `terraform.tfvars`, `*.tfstate*`, `terraform/.terraform/`, `terraform/.build/`, `*.key`, `authorized_key.json` добавлены в `.gitignore` и не попадают в репозиторий.

---

## 6. Проверка критериев проекта

1. **CRUD (01):** на `/notes` создайте заметку (Create), обновите страницу (Read), измените через иконку редактирования (Update), удалите через корзину (Delete). Данные сохраняются в PostgreSQL.
2. **Технологии и воспроизводимость (02):** стек, версии, зависимости и команды запуска приведены выше.
3. **Статика в Object Storage (03):** в DevTools → **Network** проверьте загрузку `app.css`, `notes-index.css`, `app.js`, `notes-index.js` и `favicon.svg` с `https://storage.yandexcloud.net/<bucket>/static/...` (`200 OK`, корректные `Content-Type`: `text/css`, `text/javascript`, `image/svg+xml`). Бакет открыт только на чтение объектов (`read = true`, `list = false`, `config_read = false`).
4. **Балансировщик нагрузки ALB (04):** трафик идёт через `snownotes-alb` → `snownotes-router` (`*` → `/`) → `snownotes-bg` (healthcheck `GET /health`) → `snownotes-tg` (статус `HEALTHY`).
5. **Terraform (05):** в `terraform/` проходят `terraform validate` и `terraform plan` (`Plan: 26 to add, 0 to change, 0 to destroy.`), секреты и `*.tfstate` не коммитятся.
6. **VPC (06):** балансировщик находится в публичной подсети (`sg-alb`), ВМ — в приватной подсети без публичного IP (`sg-app`, входящий TCP `80` только от `sg-alb`; порты `22`, `5432` и `9000` закрыты). Исходящий трафик с ВМ к Docker Hub и Cloud Function идёт через NAT-шлюз.
7. **Serverless (07):** при создании/обновлении заметки `NoteAnalyzerService` вызывает Cloud Function `note-analyzer` (Python 3.12, `index.handler`) с заголовком `X-Analyzer-Token`. Функция возвращает `word_count`, `reading_time_sec` и до 3 `tags` (с учётом `#хештегов`), которые сохраняются в PostgreSQL и отображаются на карточке. Без корректного токена функция отвечает `401 Unauthorized`.
8. **Мониторинг в Monium (08):** на дашборде `snownotes-dashboard` отслеживаются RPS (`load_balancer.requests_count_per_second`), коды ответов (`200`/`302`/`404`/`5xx`) и latency (`load_balancer.requests_latency_milliseconds`). Настроен алерт `snownotes-alb-5xx` (`code = 500|502|503|504`, `Maximum A > 0`, окно `2m`), срабатывание в `Alarm` и доставка уведомления подтверждены остановкой ВМ (ответы `503`).
