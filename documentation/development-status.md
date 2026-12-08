# Статус разработки и журнал сессий — Lady Neli LLC

> **Единый файл передачи контекста между сессиями.**  
> Каждая новая сессия любого агента (Antigravity, Claude Code, Codex) **обязана**:
> 1. **В начале работы:** прочитать этот файл целиком, чтобы знать актуальное состояние проекта, завершённые этапы, принятые решения, коды интеграции и открытые вопросы.
> 2. **В конце работы (до финального коммита):** обновить таблицу статусов ниже и добавить запись в раздел **«Журнал выполненных сессий»** по шаблону (с датой, веткой/коммитом, списком ключевых файлов/решений и заметками для следующей сессии).
>
> **Список промптов и архитектура:** [`documentation/session-prompts-plan.md`](./session-prompts-plan.md)  
> **Контракт CRM:** [`documentation/crm-analytics-contract.md`](./crm-analytics-contract.md)

---

## 1. Текущая сводка по этапам

| Этап | Репозиторий | Название | Статус | Дата | Коммит |
|---|---|---|---|---|---|
| **0** | `/data/vtiger/ladyneli` | Подготовка CRM: `api_website`, поля/категории и сид `Products`, `Services`, `Faq` | `done` | 2026-12-08 | `43751db` |
| **1** | `/data/web/ladyneli-web` | Ядро приложения, 7 языков (с RTL), схема БД, модели и переводы UI | `done` | 2026-12-08 | `main` |
| **2** | `/data/web/ladyneli-web` | Фирменные ассеты и идемпотентные сидеры контента + хук в `deploy/deploy.sh` | `pending` | — | — |
| **3** | `/data/web/ladyneli-web` | Админ-панель Filament 5 (Блог, Страницы, Каталог, Истории, Команда, FAQ, Лиды, Настройки) | `pending` | — | — |
| **4** | `/data/web/ladyneli-web` | Сквозная интеграция с Vtiger CRM (Лиды + кэшированный каталог/FAQ + webhook коллтрекинга) | `pending` | — | — |
| **5** | `/data/web/ladyneli-web` | Дизайн-система (`design-taste-frontend` + Брендбук v2.0), общий лейаут и Главная страница | `pending` | — | — |
| **6** | `/data/web/ladyneli-web` | Коммерческие и инфо-страницы (Пакеты, 3 города, Допуслуги, Памятка, О компании, Истории, Контакты, CMS) | `pending` | — | — |
| **7** | `/data/web/ladyneli-web` | Интерактивные формы (`F01`–`F06`) и мультиязычный Блог (`B01`–`B16`) | `pending` | — | — |
| **8** | `/data/web/ladyneli-web` | SEO, Google PageSpeed (Core Web Vitals), полный QA по брендбуку и продакшен-деплой | `pending` | — | — |

Легенда статусов: `pending` · `in_progress` · `done` · `blocked`

---

## 2. Базовое состояние инфраструктуры (до этапа 0)

- **Веб-приложение (`/data/web/ladyneli-web`):**
  - Стек: PHP 8.5, Laravel 13.45, Filament 5.12.5, Laravel Octane + FrankenPHP, Tailwind CSS v4, Vite 8, `lorisleiva/laravel-actions`, `spatie/laravel-data`, Pest 5.
  - Контроль качества (`task all`): PHPLint, Pint, PHPStan/Larastan (`level: max`), Rector (Laravel 13), Prettier (Blade + Tailwind), ESLint 10, `view:cache`, Composer/npm audit, Gitleaks, Pest.
  - Локальный стенд: `https://ladyneli-web.test` (Apache 2.4 + PHP 8.5-FPM + mkcert).
  - Продакшен: `https://ladyneli-web.bineli.de` (VPS `77.216.170.75`, `/var/www/ladyneli-web`, Octane/FrankenPHP, GitHub Actions CI/CD).
  - Установлен скилл `design-taste-frontend` (`.agents/skills/design-taste-frontend/`).
- **CRM (`/data/vtiger/ladyneli`):**
  - Vtiger CRM Open Source 8.4 (PHP 8.5, MySQL 8, Phinx).
  - Локальный стенд: `https://ladyneli.test`, продакшен: `https://ladyneli.bineli.de`.
  - Уже реализованы 53 кастомных поля `ln_*` на `Leads`/`Potentials` (8 на `Contacts`), `vtiger_convertleadmapping`, 9 значений `leadsource`, outbox офлайн-конверсий GA4/Google Ads и рабочий `webservice.php`.

---

## 3. Зафиксированные сквозные коды и контракты

> Заполняется и актуализируется агентами на этапах 0, 1, 2 и 4.

- **Языки (7):** `ru`, `en`, `de`, `tr`, `ka`, `he` (RTL), `ar` (RTL).
- **Утверждённые стартовые цены городов (Брендбук v2.0):** Тбилиси — от `800 €`, Батуми — от `900 €`, Кутаиси — от `850 €`.
- **Коды пакетов (`crm_code` / `ln_web_code`, `Products`, EUR):**
  - Тбилиси: `PKG-TBILISI-MIN` (`800 €`), `PKG-TBILISI-CLASSIC` (`1450 €`), `PKG-TBILISI-INTIMATE` (`2800 €`), `PKG-TBILISI-PREMIUM` (`от 4900 €`, `ln_price_is_from=1`).
  - Батуми: `PKG-BATUMI-MIN` (`900 €`), `PKG-BATUMI-CLASSIC` (`1550 €`), `PKG-BATUMI-COAST` (`2800 €`).
  - Кутаиси: `PKG-KUTAISI-MIN` (`850 €`), `PKG-KUTAISI-CLASSIC` (`1450 €`).
- **Коды допуслуг (`crm_code` / `ln_web_code`, `Services`, EUR):**
  - `ADDON-URGENT-APOSTILLE` (`150 €`, `per_document`, `Legalization`, `All`)
  - `ADDON-SECOND-CERTIFICATE` (`120 €`, `per_document`, `Legalization`, `All`)
  - `ADDON-CONSULAR-LEGALIZATION` (`250 €`, `per_document`, `Legalization`, `All`)
  - `ADDON-TBILISI-AIRPORT-TRANSFER` (`50 €`, `per_route`, `Logistics`, `Tbilisi`)
  - `ADDON-INTERCITY-TRANSFER` (`180 €`, `per_route`, `Logistics`, `All`)
  - `ADDON-BRIDAL-MAKEUP-HAIR` (`220 €`, `per_order`, `Style & Beauty`, `All`)
  - `ADDON-EXTRA-PHOTO-HOUR` (`100 €`, `per_hour`, `Photo & Video`, `All`)
  - `ADDON-DRONE-VIDEO` (`200 €`, `per_order`, `Photo & Video`, `All`)
  - `ADDON-FLORAL-ARCH` (`от 400 €`, `ln_price_is_from=1`, `per_order`, `Ceremony`, `All`)
  - `ADDON-CEREMONY-MASTER` (`180 €`, `per_order`, `Ceremony`, `All`)
- **Коды FAQ (`crm_code` / `ln_web_code`, `Faq`, `ln_language=ru`, `faqstatus=Published`):**
  - `FAQ-COST` (`Pricing & Payment`), `FAQ-TIMING` (`Timeline & Travel`), `FAQ-BUDGET` (`Pricing & Payment`), `FAQ-LEGALIZATION` (`Legalization`), `FAQ-AFTER-REGISTRATION` (`Documents`), `FAQ-DELIVERY` (`Documents`).

---

## 4. Открытые бизнес-вопросы (не блокируют этапы 0–7)

- [ ] Подтвердить финальные официальные каналы связи Lady Neli LLC (WhatsApp, Telegram по Грузии, Viber, телефон, email, адрес офиса в Тбилиси).
- [ ] Передать оригиналы фотографий основателя Ильи Билецкого, локального координатора и реальных пар из клиентского архива.
- [ ] Подключить боевые ID Google Analytics 4 / GTM / Google Ads и при необходимости настроить `api_website` Access Key в продакшен `.env` (`/var/www/ladyneli-web/.env`).

---

## 5. Журнал выполненных сессий

### 2026-12-08 — Проектирование архитектуры и плана промптов
- **Агент / Репозиторий:** `/data/web/ladyneli-web`
- **Что сделано:**
  - Проанализированы брендбук v2.0, HTML-макет (`documentation/bineli-mockup/`), контракт интеграции (`documentation/crm-analytics-contract.md`), текущий стек `ladyneli-web` и схема модулей Vtiger CRM (`Products`, `Services`, `Faq`, `Leads`).
  - Созданы `documentation/session-prompts-plan.md` (9 самодостаточных промптов: Этап 0 для CRM + Этапы 1–8 для сайта) и `documentation/development-status.md` (живой трекер прогресса и истории сессий).
- **Ключевые решения:**
  - Источник истины по бренду, формулировкам и стартовым ценам — Брендбук v2.0 (запрет любых упоминаний `Bineli` и согласовательных меток макета).
  - Блог в Filament 5 реализуется собственным ресурсом (`PostResource` + `PostCategoryResource`) без сторонних плагинов (совместимость с Laravel 13, Filament 5, PHP 8.5, PHPStan `max` и 7 языками с RTL).
  - Интеграция с CRM полностью асинхронная и кэшируемая: публичные страницы не делают синхронных HTTP-запросов к Vtiger.
- **Следующий шаг:** запустить **Промпт 0** в `/data/vtiger/ladyneli` и **Промпт 1** в `/data/web/ladyneli-web`.

### 2026-12-08 — Этап 0: Подготовка CRM (`api_website`, поля/категории и сид `Products`, `Services`, `Faq`)
- **Репозиторий / Коммит:** `/data/vtiger/ladyneli` · `43751db`
- **Что сделано:**
  - Проверен `webservice.php` на PHP 8.5 (`describe`, `query`, `retrieve` по `Products`, `Services`, `Faq`) — работает чисто без ошибок.
  - Создана Phinx-миграция `db/migrations/20261208170000_add_website_catalog_and_faq_fields.php`: добавлены категории (`Wedding Package`, 6 категорий услуг, 5 категорий FAQ) и детерминированные поля `ln_*` в блоки `LBL_LN_WEBSITE_CATALOG` (`Products`, `Services`) и `LBL_LN_WEBSITE_FAQ` (`Faq`) с индексами в БД. Исправлен баг Vtiger 8.4/PHP 8.5 в `modules/Vtiger/handlers/FieldEventHandler.php` (проверка наличия таблицы `vtiger_inventorycustomfield` перед запросом при удалении полей Products/Services).
  - Добавлены переводы новых блоков, полей и picklist-значений в `languages/{en_us,ru_ru,de_de}/{Products,Services,Faq}.php`.
  - Создана идемпотентная Phinx-миграция `db/migrations/20261208171000_seed_website_catalog_and_faq_data.php`: засеяны 9 свадебных пакетов (`Products`, EUR, `discontinued=1`), 10 допуслуг (`Services`, EUR, `discontinued=1`) и 6 стартовых FAQ (`Faq`, `status=Published`, `ln_language=ru`) строго по матрице Брендбука v2.0.
  - Написан идемпотентный CLI-скрипт `scripts/provision-api-user.php` (без секретов в Git) для создания/обновления least-privilege пользователя `api_website` (профиль `Website API Profile`, роль `Website API`: `Leads` create/read/update без delete; `Products`/`Services`/`Faq` только read/query; прочие модули закрыты).
  - Дополнен контракт `documentation/crm-analytics-contract.md` (раздел 7) и синхронизирован в `/data/web/ladyneli-web/documentation/crm-analytics-contract.md`; обновлена `shared-memory` (`Integration:ladyneli:WebsiteCatalogAndFaq`).
- **Ключевые файлы и артефакты:**
  - `db/migrations/20261208170000_add_website_catalog_and_faq_fields.php`
  - `db/migrations/20261208171000_seed_website_catalog_and_faq_data.php`
  - `scripts/provision-api-user.php`
  - `modules/Vtiger/handlers/FieldEventHandler.php`
  - `languages/{en_us,ru_ru,de_de}/{Products,Services,Faq}.php`
  - `documentation/crm-analytics-contract.md` (и копия в `/data/web/ladyneli-web/documentation/crm-analytics-contract.md`)
- **Проверки (тесты, линтеры, API):**
  - Проверен полный цикл `task migrate` → `rollback` → `task migrate` → `task privileges` (0 ошибок).
  - Проверена идемпотентность `php scripts/provision-api-user.php` (повторный запуск сохраняет ID и Access Key).
  - Выполнен реальный HTTP end-to-end тест против `https://ladyneli.test/webservice.php` от имени `api_website`: `getchallenge`, `login`, `describe` (`Products`/`Services`/`Faq`/`Leads`), `query` (9 пакетов, 10 услуг, 6 FAQ), `retrieve`, `create`+`query`+`revise` тестового лида, подтверждён `ACCESS_DENIED` на `delete Leads` / `create Products` / `query Potentials`; тестовый лид удалён.
  - Прогнан `task check` (`composer validate --strict` + `phplint` на PHP 8.5) — чисто.
- **Заметки и ограничения для следующей сессии:**
  - В Vtiger 8.4 `discontinued = '1'` означает активный товар/услугу; в VTQL-синхронизации сайта использовать `WHERE ln_publish_web = '1' AND discontinued = '1'`.
  - В `Faq` API-имена стандартных полей: `faqcategories` (колонка `category`) и `faqstatus` (колонка `status`, фильтровать `faqstatus = 'Published'`).
  - Для получения Access Key на локальном стенде (`ladyneli.test`) или на проде выполнить `php scripts/provision-api-user.php --print-key`.
  - Следующий шаг: запуск **Этапа 1** в `/data/web/ladyneli-web`.

### 2026-12-08 — Этап 1: Ядро приложения, 7 языков (с RTL), схема БД, модели и переводы UI
- **Репозиторий / Коммит:** `/data/web/ladyneli-web` · ветка `main`
- **Что сделано:**
  - Реализована мультиязычная инфраструктура на 7 языков (Octane-safe): enum `App\Enums\Locale` (`Ru`, `En`, `De`, `Tr`, `Ka`, `He`, `Ar` с `label()`, `nativeLabel()`, `isRtl()`, `direction()`, `hreflang()`, `fontFamily()`, `ogLocale()`), конфиг `config/locales.php`, middleware `App\Http\Middleware\SetLocale` (алиас `set.locale`, шарит `currentLocale` и `isRtl` с Blade), Octane-слушатель `App\Listeners\ResetLocaleViewState` на `RequestReceived` (исключает утечку shared view state между запросами), сервис `App\Services\LocalizedUrlService` (согласование `Accept-Language`, переключение локали с сохранением пути/query, `hreflang` + `x-default`), редирект `/` (`302`) и префиксная группа `/{locale}` в `routes/web.php`.
  - В `.github/workflows/cd.yml` обновлён healthcheck корня `/` на `curl -L`, чтобы после введения `302`-редиректа проверка продолжала подтверждать `200 OK` на локализованной главной.
  - Реализованы строго типизированные доменные enum (`PackageTier`, `PackageFormat`, `AddonCategory`, `FaqSource`, `PostTargetForm`, `LeadFormId`, `CrmSyncStatus`) с методами маппинга CRM-значений (`crmValue()` / `fromCrmValue()`) и trait `App\Models\Concerns\HasTranslations` (`getTranslation`, `getTranslationList`, `getTranslationData`, `setTranslation`, `setTranslations`, `getTranslations`, `hasTranslation`) под PHPStan `level: max`.
  - Созданы 11 миграций с индексами и FK, 11 Eloquent-моделей и 11 фабрик: `SiteSetting`, `City`, `Package`, `AddonService`, `Faq`, `PostCategory`, `Post`, `Page`, `Story`, `TeamMember`, `LeadSubmission`.
  - Реализованы Octane-safe кэш-слой и сервисы: `App\Support\CacheKeys`, `App\Services\SiteSettingsService` (`get()`, `clearCache()`, типизированные геттеры), `App\Services\CatalogCacheService` (`activeCities`, `activePackages`, `activeAddonServices`, `activeFaqs`, сброс при сохранении/удалении моделей и `forgetAllCatalog()` для синка CRM).
  - Созданы полные 7-язычные файлы UI-переводов `lang/{ru,en,de,tr,ka,he,ar}/{nav,site,forms,footer}.php` (28 файлов) с полным паритетом ключей, локализованной структурой анкет `F01`–`F06` и строгим соблюдением бренда `Lady Neli` / `Lady Neli LLC` (без упоминаний `Bineli` и демо-меток).
- **Ключевые файлы и артефакты:**
  - `app/Enums/{Locale,PackageTier,PackageFormat,AddonCategory,FaqSource,PostTargetForm,LeadFormId,CrmSyncStatus}.php`
  - `config/locales.php`, `app/Http/Middleware/SetLocale.php`, `app/Listeners/ResetLocaleViewState.php`, `app/Services/{LocalizedUrlService,SiteSettingsService,CatalogCacheService}.php`, `app/Support/CacheKeys.php`
  - `app/Models/Concerns/HasTranslations.php` и 11 моделей в `app/Models/`
  - 11 миграций `database/migrations/2026_12_08_155722_*`..`155732_*` и 11 фабрик в `database/factories/`
  - `lang/{ru,en,de,tr,ka,he,ar}/{nav,site,forms,footer}.php`
  - `tests/Feature/{LocaleRoutingTest,HasTranslationsTest,DomainModelsAndCacheTest,TranslationParityTest,ExampleTest}.php`
- **Проверки (тесты, линтеры, сборка):**
  - `php artisan migrate --force` — 11 миграций применены чисто.
  - `task all` — все проверки зелёные: Rector (`0 errors`), Laravel Pint (`passed`), PHPLint (`120 files OK`), Composer validate/normalize/audit (`0 advisories`), npm audit (`0 advisories`), PHPStan/Larastan `level: max` (`0 errors`), Blade `view:cache`, Prettier, ESLint, Vite build, Pest (`40 passed`, `5811 assertions`).
- **Заметки и ограничения для следующей сессии:**
  - Локаль по умолчанию для сайта берётся из `config('locales.default')` (по умолчанию `ru`, переопределяется через `SITE_DEFAULT_LOCALE` / `SITE_FALLBACK_LOCALE` в `.env`), независимо от `APP_LOCALE` для внутренних нужд Laravel/Filament.
  - Для переводимых полей в моделях используйте `getTranslation(...)` (строки), `getTranslationList(...)` (списки вроде `Package::includes`) и `getTranslationData(...)` (структурированные JSON-блоки вроде `City::places_json`, `Post::sections_json`, `Page::sections_json`).
  - В `SiteSetting` юрданные разбиты на `legal_name`, `legal_registration_number`, `legal_address` (JSON 7 языков), `legal_notice` (JSON 7 языков), а `working_hours` — JSON 7 языков.
  - Следующий шаг: запуск **Этапа 2** в `/data/web/ladyneli-web` (фирменные ассеты бренда + идемпотентные сидеры контента + хук в `deploy/deploy.sh`).

---

<!--
ШАБЛОН НОВОЙ ЗАПИСИ (копировать в конец раздела 5):

### YYYY-MM-DD — Этап X: <Название этапа>
- **Репозиторий / Коммит:** `<repo>` · `<short-sha>`
- **Что сделано:**
  - ...
- **Ключевые файлы и артефакты:**
  - ...
- **Проверки (тесты, линтеры, браузер, PageSpeed):**
  - ...
- **Заметки и ограничения для следующей сессии:**
  - ...
-->
