# Lady Neli Web

Официальный мультиязычный веб-сайт и административная панель компании **Lady Neli LLC** (зарегистрирована в Доме Юстиции Грузии) — сервиса организации официальной регистрации брака в Грузии (Тбилиси, Батуми, Кутаиси) с международным признанием (апостиль, консульская легализация, нотариальные переводы) и комплексного свадебного сопровождения для интернациональных пар.

Приложение объединяет в одной кодовой базе:

- **Публичный сайт** — мультиязычный портал на **Laravel Blade + Tailwind CSS v4** (7 языковых версий: `RU`, `EN`, `DE`, `TR`, `KA`, а также RTL-версии `HE` и `AR`): страницы городов и свадебных пакетов, каталог дополнительных услуг, пошаговые формы подбора документов и расчёта стоимости (`F01`–`F06`), общая памятка, блог (`B01`–`B16`), реальные истории пар и контакты.
- **Админ-панель (`/admin`)** — панель управления на **Filament 5** для ведения контента, тарифов, статей, заявок и интеграций.

> **Продакшен-домен:** `https://ladyneli-web.bineli.de`  
> **Продакшен-рантайм:** Laravel Octane + FrankenPHP.  
> **Локальный стенд:** Apache 2.4 + PHP 8.5-FPM + HTTPS (`https://ladyneli-web.test`).

## Документация проекта

Исходные продуктовые, дизайн- и контентные материалы находятся в каталоге [`documentation/`](./documentation):

- [`documentation/brandbook/`](./documentation/brandbook) — Брендбук **Lady Neli LLC (v2.0 — Единый эталон RU)**, фирменные логотипы (`Lady-Neli-Wordmark.svg`, `Lady-Neli-Logo-Compact.svg`), фавиконки (`favicon.svg`, `favicon.ico`), цветовая палитра (терракота `#984830`, песочный `#FAF5EF`, тёмный `#302923` и др.), типографика семейства `Noto Sans` (включая `Hebrew`, `Arabic`, `Georgian`), продуктовая матрица и чек-лист перед релизом.
- [`documentation/bineli-mockup/bineli-mockup/`](./documentation/bineli-mockup/bineli-mockup) — локальный HTML-прототип сайта, карта контента (`content-map.md`), структура форм (`F01`–`F07`), каталог тарифов и 16 экспертных статей (`B01`–`B16`).

## Технологический стек

### Backend

- **PHP 8.5** (`^8.3`), **Laravel 13**
- **Laravel Octane + FrankenPHP** — сервер приложений для продакшена
- **Filament 5** — административная панель (`/admin`)
- **Laravel Actions** (`lorisleiva/laravel-actions`) — инкапсуляция бизнес-логики
- **Spatie Laravel Data** (`spatie/laravel-data`) — типизированные DTO
- **Pest 5** — тестирование (Feature и Unit)

### Frontend

- **Laravel Blade** — шаблонизация и переиспользуемые компоненты
- **Tailwind CSS v4** (`@tailwindcss/vite`)
- **Vite 8** (`laravel-vite-plugin`)

### Контроль качества

- **PHPLint** (`overtrue/phplint` через `bamarni/composer-bin-plugin`) — проверка синтаксиса PHP 8.5
- **Laravel Pint** — форматирование PHP по пресету `laravel` (`pint.json`)
- **Larastan / PHPStan** — статический анализ уровня **`max`** (`phpstan.neon`) + запрет отладочных и небезопасных вызовов (`spaze/phpstan-disallowed-calls`)
- **Rector** (`driftingly/rector-laravel`) — автоматические проверки и модернизация под PHP 8.4+ / Laravel 13 (`rector.php`)
- **Composer Validate / Normalize / Audit** — валидация, нормализация и аудит уязвимостей PHP-зависимостей
- **Prettier** (`prettier-plugin-blade`, `prettier-plugin-tailwindcss`) — форматирование Blade-шаблонов, CSS и JS с сортировкой классов Tailwind
- **ESLint 10** (`@stylistic/eslint-plugin`, `eslint-plugin-import-x`, `eslint-config-prettier`) — линтинг JS (`eslint.config.js`)
- **Blade compile check** (`php artisan view:cache`) — проверка компиляции всех Blade-шаблонов
- **npm audit** (`scripts/npm-audit.mjs` + `scripts/npm-audit-allowlist.json`) — аудит фронтенд-зависимостей с ограниченным по времени allowlist
- **Gitleaks** (`.gitleaks.toml`) — сканирование репозитория на утечки секретов

## Требования

- PHP **8.5** (минимум `^8.3`) с расширениями `mbstring`, `xml`, `dom`, `curl`, `gd`, `intl`, `zip`, `bcmath`, `sqlite3`, `pdo_sqlite`, `pdo_mysql`, `pcntl`
- Composer **2**
- Node.js **22+** (рекомендуется **24**) и npm
- [Task](https://taskfile.dev) — единый task runner проекта (`Taskfile.yml`)
- SQLite (по умолчанию для локальной разработки и тестов) или MySQL / PostgreSQL
- Apache 2.4 + PHP 8.5-FPM + `mkcert` — для локального запуска по HTTPS

## Установка и локальный запуск

### Быстрая установка

```bash
git clone git@github.com:semelyanov86/ladyneli-web.git
cd ladyneli-web

task install
```

Или по шагам без `task`:

```bash
composer install
composer bin phplint install
npm install

cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --force
php artisan db:seed
php artisan storage:link
php artisan filament:assets
npm run build
```

### Локальный HTTPS через Apache (`https://ladyneli-web.test`)

Локальный стенд работает через Apache 2.4 (`mod_ssl`, `mod_rewrite`, `mod_proxy_fcgi`), отдельный PHP-FPM пул и доверенный локальный TLS-сертификат `mkcert`:

- **Домен:** `https://ladyneli-web.test` (HTTP `http://ladyneli-web.test` автоматически перенаправляет `301` на HTTPS)
- **Админ-панель:** `https://ladyneli-web.test/admin`
- **VirtualHost:** `/etc/apache2/sites-available/ladyneli-web.test.conf` (`DocumentRoot /data/web/ladyneli-web/public`)
- **PHP-FPM пул:** `/etc/php/8.5/fpm/pool.d/ladyneli-web.conf` (`/run/php/php8.5-fpm-ladyneli-web.sock`)
- **TLS-сертификаты (`mkcert`):** `/etc/apache2/mkcert/ladyneli-web.test.pem` и `/etc/apache2/mkcert/ladyneli-web.test-key.pem`
- **`/etc/hosts`:** `127.0.0.1 ladyneli-web.test`
- **`.env`:** `APP_URL=https://ladyneli-web.test`

### Администратор Filament (`/admin`)

Доступ к админ-панели Filament ограничен пользователями с флагом `is_admin = true` и подтверждённым email (`User::canAccessPanel`).

1. **Сидер (`AdminUserSeeder`, вызывается из `DatabaseSeeder`):**
   Создаёт администратора идемпотентно из переменных окружения `SEED_ADMIN_NAME`, `SEED_ADMIN_EMAIL`, `SEED_ADMIN_PASSWORD` (читаются через [`config/provisioning.php`](./config/provisioning.php)). При повторном запуске пароль существующего администратора не перезаписывается.

   ```bash
   task seed          # php artisan db:seed
   task seed:admin    # php artisan db:seed --class=AdminUserSeeder
   ```

   Локальные значения по умолчанию в `.env.example`: `admin@ladyneli-web.test` / `password`. На продакшене обязательно задайте реальные значения в `.env` и смените пароль после первого входа.

2. **Artisan-команда создания администратора (`app:make-admin`):**
   Создаёт нового верифицированного администратора Filament (интерактивно или через опции) либо повышает существующего пользователя с флагом `--force`:

   ```bash
   # Интерактивный режим
   php artisan app:make-admin
   # или
   task make-admin

   # Неинтерактивный режим
   php artisan app:make-admin \
     --name="Lady Neli Admin" \
     --email="admin@bineli.de" \
     --password="strong-password"

   # Обновить пароль и выдать права администратора существующему пользователю
   php artisan app:make-admin --email="admin@bineli.de" --password="new-password" --force
   ```

### Запуск на Laravel Octane + FrankenPHP

На продакшене приложение будет работать под управлением **Laravel Octane + FrankenPHP** (`OCTANE_SERVER=frankenphp`). При необходимости Octane можно запускать и локально:

```bash
task start       # php artisan octane:start --server=frankenphp
task start-dev   # php artisan octane:start --server=frankenphp --watch
task reload      # php artisan octane:reload
```

> **Важно для Octane:** приложение загружается в память один раз и обрабатывает множество запросов в одном воркере. Не храните состояние, зависящее от запроса, в синглтонах или статических свойствах — используйте `$this->app->scoped(...)` для per-request сервисов.

## Команды разработки (`Taskfile.yml`)

```bash
task dev            # Vite dev-сервер (HMR)
task build          # Продакшен-сборка фронтенда (vite build)
task fix            # Все автофиксеры: Pint, Prettier (Blade/CSS/JS), ESLint, Rector, composer normalize, phplint
task check          # Все проверки: composer validate/normalize/audit, npm audit, phplint, Pint, PHPStan max, Rector, Blade compile, Prettier, ESLint
task test           # Запуск тестов Pest (composer test)
task seed           # Запуск сидеров (создание администратора Filament по умолчанию)
task seed:admin     # Запуск только AdminUserSeeder
task make-admin     # Интерактивное создание администратора Filament (php artisan app:make-admin)
task all            # Полный прогон перед коммитом/PR: fix → check → build → test
task clean          # Очистка всех кэшей Laravel (optimize:clear)
```

Прямые команды без `task`:

```bash
php artisan test --compact                    # Все тесты Pest
php artisan test --compact --filter=TestName  # Один тест
vendor/bin/pint --dirty                       # Форматирование изменённых PHP-файлов
composer phpstan                              # Larastan / PHPStan level max
composer rector-check                         # Проверка Rector (dry-run)
composer lint                                 # Синтаксическая проверка phplint
npm run format:check                          # Проверка Prettier (Blade + Tailwind + CSS + JS)
npm run lint:check                            # Проверка ESLint
npm run audit                                 # Аудит npm-пакетов
```

## CI (GitHub Actions)

Непрерывная интеграция настроена в [`.github/workflows/ci.yml`](./.github/workflows/ci.yml) и запускается на каждый `push` в `main`, `pull_request` в `main` и вручную (`workflow_dispatch`).

Пайплайн состоит из трёх параллельных джобов на `ubuntu-24.04` (PHP 8.5 + Node.js 24):

1. **`security`** — проверка отсутствия `.env`/секретных файлов в Git, сканирование истории через **Gitleaks**, `composer audit --abandoned=report`, `npm run audit`.
2. **`quality`** — `composer validate --strict`, `composer normalize --dry-run`, `phplint`, `Laravel Pint --test`, `PHPStan / Larastan (level max)`, `Rector --dry-run`, компиляция Blade-шаблонов (`view:cache`), `Prettier --check` (Blade/Tailwind/CSS/JS), `ESLint`.
3. **`tests`** — сборка фронтенда (`npm run build`) и прогон тестов **Pest** (`php artisan test --compact`).

CD (автоматический деплой на `https://ladyneli-web.bineli.de`) намеренно не настроен и будет добавлен позже после подготовки продакшен-сервера.

## Структура проекта

```text
app/
├── Actions/           # Доменные действия (lorisleiva/laravel-actions)
├── Data/              # DTO (spatie/laravel-data)
├── Filament/          # Админ-панель Filament (Resources, Pages, Widgets)
├── Http/              # Контроллеры, Form Requests, Middleware
├── Models/            # Eloquent-модели
└── Providers/         # Service Providers и AdminPanelProvider
documentation/
├── brandbook/         # Брендбук v2.0, логотипы и фавиконки Lady Neli
└── bineli-mockup/     # HTML-макет, карта контента, структура форм и статей
resources/
├── css/               # Tailwind CSS v4
├── js/                # Клиентские скрипты
└── views/             # Blade-шаблоны и компоненты
routes/                # Маршруты приложения
scripts/               # Служебные скрипты (npm-audit.mjs + allowlist)
tests/                 # Тесты Pest (Feature и Unit)
vendor-bin/phplint/    # Изолированная установка overtrue/phplint
```

## Лицензия

Proprietary. Все права защищены © Lady Neli LLC.
