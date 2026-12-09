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
| **2** | `/data/web/ladyneli-web` | Фирменные ассеты и идемпотентные сидеры контента + хук в `deploy/deploy.sh` | `done` | 2026-12-08 | `main` |
| **3** | `/data/web/ladyneli-web` | Админ-панель Filament 5 (Блог, Страницы, Каталог, Истории, Команда, FAQ, Лиды, Настройки) | `done` | 2026-12-08 | `main` |
| **4** | `/data/web/ladyneli-web` | Сквозная интеграция с Vtiger CRM (Лиды + кэшированный каталог/FAQ + webhook коллтрекинга) | `done` | 2026-12-08 | `main` |
| **5** | `/data/web/ladyneli-web` | Дизайн-система (`design-taste-frontend` + Брендбук v2.0), общий лейаут и Главная страница | `done` | 2026-12-09 | `main` |
| **6** | `/data/web/ladyneli-web` | Коммерческие и инфо-страницы (Пакеты, 3 города, Допуслуги, Памятка, О компании, Истории, Контакты, CMS) | `done` | 2026-12-09 | `main` |
| **7** | `/data/web/ladyneli-web` | Интерактивные формы (`F01`–`F06`) и мультиязычный Блог (`B01`–`B16`) | `done` | 2026-12-09 | `main` |
| **8** | `/data/web/ladyneli-web` | SEO, Google PageSpeed (Core Web Vitals), полный QA по брендбуку и продакшен-деплой | `done` | 2026-12-09 | `4c43d59` |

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
- [ ] Подключить боевые ID Google Analytics 4 / GTM / Google Ads в Filament (`Настройки сайта`); боевая интеграция Vtiger CRM (`api_website`, `VTIGER_*` в `/var/www/ladyneli-web/.env`) настроена и верифицирована на проде.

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

### 2026-12-08 — Этап 2: Фирменные ассеты и идемпотентные сидеры контента + хук в `deploy/deploy.sh`
- **Репозиторий / Коммит:** `/data/web/ladyneli-web` · ветка `main`
- **Что сделано:**
  - Скопированы утверждённые фирменные ассеты Брендбука v2.0: `public/favicon.ico`, `public/favicon.svg`, `public/images/brand/{Lady-Neli-Wordmark.{svg,png},Lady-Neli-Logo-Compact.svg,Lady-Neli-Logo-Compact-480.png,Lady-Neli-Logo-Compact-960.png}`.
  - Отобраны все 9 реальных фотографий из `documentation/bineli-mockup/bineli-mockup/assets/images/` (устаревшие SVG-заглушки исключены) и сконвертированы в оптимизированные WebP + прогрессивные fallback JPG (до 1600 px) в `public/images/content/`.
  - Подготовлены 10 чистых 7-язычных JSON-датасетов в `database/seeders/data/` (`site_settings`, `cities`, `packages`, `addon_services`, `post_categories`, `posts`, `pages`, `faqs`, `team_members`, `stories`) строго по Брендбуку v2.0: 3 города (Тбилиси от 800 €, Батуми от 900 €, Кутаиси от 850 €), 9 пакетов и 10 допуслуг с точными CRM-кодами `crm_code` (`PKG-*`, `ADDON-*`), 6 категорий и 16 экспертных статей `B01`–`B16` (извлечённых из макета, очищенных от `Bineli`, `LadyNeli` без пробела, комментариев, SEO-блоков и меток согласования, с `target_form` по `content-map.md` и структурированными секциями `#p01`–`#p07`), 6 CMS-страниц (`about`, `guide`, `documents-overview`, `apostille-translation` с разделами `#for-germany` и `#for-israel`, `privacy`, `terms`), 8 FAQ × 7 языков = 56 записей (включая все 6 CRM-кодов `FAQ-*`), 2 участника команды (Илья Билецкий — 10+ лет практики отдельно от юрлица Lady Neli LLC; Евгения — местный координатор в Тбилиси) и 3 честных структурированных кейс-сценария.
  - Реализованы 100% идемпотентные сидеры (`firstOrCreate` без `truncate` и без перезаписи ручных правок): `SiteSettingsSeeder`, `CityAndPackageSeeder`, `AddonServiceSeeder`, `PostCategorySeeder`, `PostSeeder`, `PageSeeder`, `FaqSeeder`, `TeamMemberSeeder`, `StorySeeder`, мастер-оркестратор `SiteContentSeeder` (с очисткой кэшей каталога/настроек) и трейт `Database\Seeders\Concerns\LoadsSeedData`; `SiteContentSeeder` подключён в `DatabaseSeeder`.
  - В `deploy/deploy.sh` после `php8.5 artisan migrate --force --no-interaction` добавлен безопасный вызов `php8.5 artisan db:seed --class=SiteContentSeeder --force --no-interaction`.
  - Написан Pest-тест `tests/Feature/SiteContentSeederTest.php` на идемпотентность (сохранение ручных правок при повторном запуске), полноту каталога/CRM-кодов/16 статей/6 страниц/FAQ, отсутствие подстроки `bineli` и меток согласования во всей БД, а также наличие всех бренд-ассетов и WebP/JPG изображений на диске.
- **Ключевые файлы и артефакты:**
  - `public/{favicon.ico,favicon.svg}`, `public/images/brand/*`, `public/images/content/*.{webp,jpg}`
  - `database/seeders/data/{site_settings,cities,packages,addon_services,post_categories,posts,pages,faqs,team_members,stories}.json`
  - `database/seeders/Concerns/LoadsSeedData.php`
  - `database/seeders/{SiteSettingsSeeder,CityAndPackageSeeder,AddonServiceSeeder,PostCategorySeeder,PostSeeder,PageSeeder,FaqSeeder,TeamMemberSeeder,StorySeeder,SiteContentSeeder,DatabaseSeeder}.php`
  - `deploy/deploy.sh`
  - `tests/Feature/SiteContentSeederTest.php`
- **Проверки (тесты, линтеры, сборка):**
  - `task seed && task seed` — повторный запуск прошёл чисто и идемпотентно (154 ms → 20 ms).
  - `bash -n deploy/deploy.sh` — синтаксис валиден.
  - `task all` — все проверки зелёные: Rector (`0 errors`), Pint (`passed`), PHPLint (`132 files OK`), Composer/npm audit (`0 advisories`), PHPStan/Larastan `level: max` (`0 errors` в `app/`, `tests/` и дополнительно `database/seeders/`), Blade `view:cache`, Prettier, ESLint, Vite build, Pest (`44 passed`, `6845 assertions`).
- **Заметки и ограничения для следующей сессии:**
  - Все 16 статей (`B01`–`B16`) и 6 страниц (`about`, `guide`, `documents-overview`, `apostille-translation`, `privacy`, `terms`) имеют 7-язычные `title`, `body`, `sections_json` и SEO-поля; `apostille-translation` содержит секции `for-germany` и `for-israel`.
  - Для изображений в сидерах прописаны пути `/images/content/*.webp` (для каждого файла на диске также есть fallback `/images/content/*.jpg`, что удобно для `<picture>` и OG-метатегов на этапах 5–8).
  - Следующий шаг: запуск **Этапа 3** в `/data/web/ladyneli-web` (админ-панель Filament 5).

### 2026-12-08 — Этап 3: Админ-панель Filament 5 (Блог, Страницы, Каталог, Истории, Команда, FAQ, Лиды, Настройки)
- **Репозиторий / Коммит:** `/data/web/ladyneli-web` · ветка `main`
- **Что сделано:**
  - Забрендирован `App\Providers\Filament\AdminPanelProvider`: фирменный цвет терракоты (`Color::hex('#984830')`), тёплая нейтральная палитра `Color::Stone`, логотип `Lady-Neli-Wordmark.svg`, фавикон `favicon.svg`, сворачиваемый сайдбар, 4 упорядоченные русскоязычные группы навигации (`App\Filament\Support\AdminNavigationGroup` с `HasLabel`: `Заявки и CRM`, `Контент`, `Каталог`, `Компания и настройки`), убраны дефолтные `FilamentInfoWidget` и `AccountWidget`.
  - Реализованы переиспользуемые строительные блоки в `app/Filament/Support/`:
    - `TranslatableTabs` — строит 7-язычные вкладки (`RU | EN | DE | TR | KA | HE · RTL | AR · RTL`) с бейджами заполненности перевода (`✓` / `N/M`) и автоматическим `dir="rtl"` + `text-align: right` для всех полей (включая `RichEditor`, `Textarea`, `TextInput`, `TagsInput` и вложенные `Repeater`) внутри `he` и `ar`.
    - `MediaUpload` — `FileUpload` (`disk('public')`, `visibility('public')`, валидация изображений до 5 МБ, редактор) и `ImageColumn` с бесшовной поддержкой как загруженных файлов в `storage/app/public`, так и засеянных статических ассетов `/images/content/*.webp`.
    - `SitePreviewUrl` — генерация ссылок «Открыть на сайте» для статей, страниц, городов, пакетов и историй.
    - `CrmSyncHelper` — header-экшен «Синхронизировать с CRM» для Пакетов/Услуг/FAQ (готов к подключению `SyncCrmCatalogAction` на этапе 4), повторная отправка лидов в CRM (`retryLeadSync`) и генератор прямой ссылки на лид в Vtiger (`vtigerLeadUrl`, использует `config('services.vtiger.url')`).
  - Созданы все 10 ресурсов Filament 5 и страница настроек:
    - `LeadSubmissionResource` (+ `ViewLeadSubmission` с подробным `Infolist`: пара, анкета, `gclid`/UTM/GDPR-атрибуция, статус синка с CRM, ссылка на Vtiger, текст ошибки, экшен «Повторить отправку в CRM», бейдж количества проблемных/ожидающих заявок в навигации).
    - `PostResource` (`B01`–`B16`, категории, обложка, время чтения, `target_form`, `source_topic`, 7-язычный `RichEditor` + Repeater структурированных секций `#p01`–`#p07`, CTA, SEO, `ToggleColumn`, «Открыть на сайте»), `PostCategoryResource`, `PageResource` (6 системных + произвольные SEO-страницы), `StoryResource`, `FaqResource` (фильтры по локали/категории/источнику `CRM`/`Local`, динамический RTL для `he`/`ar`, header-экшен синка CRM).
    - `CityResource`, `PackageResource`, `AddonServiceResource` — визуальное разделение CRM-полей (бейдж `CRM Synced`, `vtiger_id`, `crm_code`, `synced_at`, цены EUR, `price_is_from`, `weekend_price_eur`, активность) и 7-язычных маркетинговых переводов, кнопка «Синхронизировать с CRM».
    - `ManageSiteSettings` (Контакты и мессенджеры, 7-язычные реквизиты `Lady Neli LLC`, GA4/GTM/Google Ads, Соцсети + header-экшен «Очистить кэш сайта»), `TeamMemberResource`, `UserResource` (назначение `is_admin` и `email_verified_at` строго через `forceFill`, запрет самоудаления и снятия прав с самого себя).
  - Реализованы бизнес-виджеты дашборда: `StatsOverviewWidget` (заявки за 7 дней, ошибки синка CRM, опубликованные статьи, статус последнего синка каталога) и `RecentLeadsWidget` (10 последних заявок со статусами и переходом к просмотру).
  - Подключена автоинвалидация контентных кэшей (`ContentCacheService` + `CacheKeys` + `saved`/`deleted` хуки на `Post`, `PostCategory`, `Page`, `Story`, `TeamMember`).
  - **Критический багфикс под Laravel 13 (`config/cache.php`: `'serializable_classes' => false`):** при живой проверке в браузере на `CACHE_STORE=database` обнаружено, что прямое кэширование Eloquent-моделей/коллекций возвращало `__PHP_Incomplete_Class`. Добавлен `App\Support\CacheModelHydrator` (дегидрация в чистые скалярные массивы и гидрация через `newFromBuilder()`), переведены `SiteSettingsService`, `CatalogCacheService` и `ContentCacheService` без ослабления защиты `serializable_classes = false`.
- **Ключевые файлы и артефакты:**
  - `app/Providers/Filament/AdminPanelProvider.php`
  - `app/Filament/Support/{AdminNavigationGroup,TranslatableTabs,MediaUpload,SitePreviewUrl,CrmSyncHelper}.php`
  - `app/Filament/Resources/{Posts,PostCategories,Pages,Stories,Faqs,Cities,Packages,AddonServices,LeadSubmissions,TeamMembers,Users}/**`
  - `app/Filament/Pages/ManageSiteSettings.php`
  - `app/Filament/Widgets/{StatsOverviewWidget,RecentLeadsWidget}.php`
  - `app/Services/{ContentCacheService,CatalogCacheService,SiteSettingsService}.php`, `app/Support/{CacheKeys,CacheModelHydrator}.php`
  - `tests/Feature/FilamentAdminPanelTest.php`
- **Проверки (тесты, линтеры, браузер):**
  - `task all` — все проверки зелёные: Rector (`0 errors`), Pint (`passed`), PHPLint (`186 files OK`), Composer/npm audit (`0 advisories`), PHPStan/Larastan `level: max` (`0 errors`), Blade `view:cache`, Prettier, ESLint, Vite build, Pest (`54 passed`, `7014 assertions`, включая регрессионный тест сериализации `database`-кэша с `serializable_classes = false`).
  - Проведена живая проверка в Chrome через `playwriter` на `https://ladyneli-web.test/admin`: вход админом, логотип `Lady-Neli-Wordmark.svg` и фавикон `favicon.svg` загружаются, все 4 группы навигации на русском, прокликаны все 12 разделов, проверены 7 вкладок в `PostResource` (`RU ✓` .. `HE · RTL ✓`, `AR · RTL ✓`, `74` RTL-узла), кнопка «Синхронизировать с CRM» в Пакетах, «Очистить кэш сайта» в Настройках, скрытие самоудаления в `Users`, `0` ошибок 4xx/5xx и `0` JS-ошибок в консоли.
- **Заметки и ограничения для следующей сессии:**
  - На этапе 4 подключить `SyncCrmCatalogAction::run()` в `App\Filament\Support\CrmSyncHelper::syncCatalogHeaderAction()` и диспатч `PushLeadToVtigerJob` в `CrmSyncHelper::retryLeadSync()`, а также задать `VTIGER_URL` в `.env` для прямых ссылок на лиды.
  - Все сервисы кэширования обязаны кэшировать только скалярные массивы (через `CacheModelHydrator`), чтобы не нарушать Laravel 13 `cache.serializable_classes = false`.
  - Следующий шаг: запуск **Этапа 4** в `/data/web/ladyneli-web` (сквозная интеграция с Vtiger CRM).

### 2026-12-08 — Этап 4: Сквозная двусторонняя интеграция с Vtiger CRM 8.4 (Лиды + Каталог/FAQ + Коллтрекинг)
- **Репозиторий / Коммит:** `/data/web/ladyneli-web` · ветка `main`
- **Что сделано:**
  - Добавлена Octane-safe конфигурация `config/vtiger.php` (все параметры читаются строго через `config('vtiger.*')`) и шаблон переменных `VTIGER_*` (без реальных секретов) в `.env.example`, а также ключ кэширования сессии `CacheKeys::vtigerSession(...)`.
  - Реализован типизированный HTTP-клиент `App\Services\Vtiger\VtigerClient` с типизированными исключениями (`VtigerException`, `VtigerConnectionException`, `VtigerAuthException`, `VtigerApiException`): прозрачная аутентификация `getchallenge` → `md5($token . $accessKey)` → `login` (`application/x-www-form-urlencoded`), кэширование `sessionName` в `Cache` (TTL 10 мин, чистый скалярный массив, без статических свойств), автоматический однократный re-login при `INVALID_SESSIONID`, методы `describe`, `query`, `queryAll` (пагинация `LIMIT offset, 100`), `create`, `revise`, `retrieve` и безопасное экранирование VTQL-строк (`escapeVtqlString` / `quoteVtql`).
  - Реализованы типизированные DTO (`spatie/laravel-data`) в `app/Data/Vtiger/`: `LeadSubmissionInputData`, `VtigerLeadPayloadData` (маппинг на стандартные + все 49 клиентских `ln_*` полей контракта, включая Consent Mode v2 и calltracking), `VtigerProductData`, `VtigerServiceData`, `VtigerFaqData`, `CatalogSyncResultData`, `CallTrackingWebhookData`, а также утилиты `PhoneNormalizer` (E.164) и `LeadSourceResolver` (строго по разделу 2 контракта).
  - Реализован исходящий поток лидов: `App\Actions\Leads\SubmitLeadAction` (детерминированный `external_lead_id` `site_YYYYMMDD_<ulid>`, нормализация телефона E.164, вычисление `lead_source`, fallback `Website Inquiry #<id>` для обязательного `lastname`, SHA-256 `ip_hash`, сохранение `LeadSubmission` со статусом `Pending`, диспатч `SyncLeadToVtigerJob` с `afterCommit()`) и `App\Jobs\SyncLeadToVtigerJob` (`tries = 5`, `backoff = [30, 120, 600, 1800, 3600]`, обязательная дедупликация по `ln_external_lead_id` перед `create`, фиксация `crm_attempts` / `crm_last_error` / `Failed` при сбое, graceful skip при `VTIGER_ENABLED=false`).
  - Реализован входящий поток каталога и FAQ: `App\Actions\Crm\SyncCrmCatalogAction` (асинхронный синк `Products`/`Services`/`Faq` с пагинацией, сохранением всех 7-язычных маркетинговых переводов в `packages` и `addon_services`, мягкой деактивацией снятых с публикации позиций без удаления и без затрагивания `source = Local` FAQ, обновлением `site_settings.last_crm_sync_at` и сбросом кэшей; при недоступности CRM локальное зеркало остаётся нетронутым), Artisan-команды `crm:sync-catalog` (зарегистрирована в `routes/console.php` каждые 15 мин с `withoutOverlapping(10)`) и `crm:healthcheck`.
  - Подключены реальные действия в Filament 5: `CrmSyncHelper::executeCatalogSync()` в `PackageResource`, `AddonServiceResource`, `FaqResource`, кастомном `App\Filament\Pages\Dashboard` и кликабельной карточке `StatsOverviewWidget::syncCrmCatalog()`; `CrmSyncHelper::retryLeadSync()` диспатчит `SyncLeadToVtigerJob` (или `SyncCallTrackingLeadToVtigerJob` для `LeadFormId::Call`); `vtigerLeadUrl` переведён на `config('vtiger.crm_public_url')`.
  - Реализован webhook коллтрекинга `POST /api/webhooks/calltracking` (`routes/api.php` подключён в `bootstrap/app.php`): защита middleware `VerifyCallTrackingWebhook` (constant-time проверка HMAC-SHA256 `X-Webhook-Signature` или секрета `X-Webhook-Secret`, `503` если секрет не настроен, `401` при невалидной подписи), валидация `CallTrackingWebhookRequest`, сохранение/обновление `LeadSubmission` (`form_id = Call`) через `ReceiveCallTrackingWebhookAction` и queued job `SyncCallTrackingLeadToVtigerJob` (поиск по `ln_call_id` → `create` или `revise`).
  - **Живая проверка выявила важное уточнение Vtiger 8.4:** в Webservice API модуля `Faq` поле ответа называется `faq_answer` (а не `answer`, что является именем БД-колонки). Обновлены VTQL-запрос, `VtigerFaqData`, `CrmHealthcheckCommand` и раздел 7.4 `documentation/crm-analytics-contract.md`.
- **Ключевые файлы и артефакты:**
  - `config/vtiger.php`, `.env.example`, `app/Support/CacheKeys.php`, `bootstrap/app.php`, `routes/api.php`, `routes/console.php`
  - `app/Services/Vtiger/{VtigerClient,PhoneNormalizer,LeadSourceResolver}.php`, `app/Services/Vtiger/Exceptions/*`
  - `app/Data/Vtiger/{LeadSubmissionInputData,VtigerLeadPayloadData,VtigerProductData,VtigerServiceData,VtigerFaqData,CatalogSyncResultData,CallTrackingWebhookData}.php`
  - `app/Actions/Leads/SubmitLeadAction.php`, `app/Actions/Crm/{SyncCrmCatalogAction,ReceiveCallTrackingWebhookAction}.php`
  - `app/Jobs/{SyncLeadToVtigerJob,SyncCallTrackingLeadToVtigerJob}.php`
  - `app/Console/Commands/{SyncCrmCatalogCommand,CrmHealthcheckCommand}.php`
  - `app/Http/Middleware/VerifyCallTrackingWebhook.php`, `app/Http/Requests/CallTrackingWebhookRequest.php`, `app/Http/Controllers/Api/CallTrackingWebhookController.php`
  - `app/Filament/Support/CrmSyncHelper.php`, `app/Filament/Widgets/StatsOverviewWidget.php`, `app/Filament/Pages/Dashboard.php`, `app/Providers/Filament/AdminPanelProvider.php`
  - `tests/Feature/Vtiger/{VtigerClientTest,LeadSubmissionSyncTest,CatalogSyncTest,CallTrackingWebhookTest}.php`
- **Проверки (тесты, линтеры, живая CRM):**
  - Живой прогон против локальной Vtiger 8.4 (`https://ladyneli.test/webservice.php`, пользователь `api_website`): `php artisan crm:healthcheck` — `OK` по всем 4 модулям (`Leads` 87 полей, `Products` 48, `Services` 34, `Faq` 17); `php artisan crm:sync-catalog` — успешно синхронизированы `9` пакетов, `10` допуслуг и `6` RU FAQ (0 ошибок, локальные переводы и прочие языки FAQ сохранены).
  - Проверены `php artisan schedule:list` (`*/15 * * * * php artisan crm:sync-catalog`) и `php artisan route:list --path=api` (`POST api/webhooks/calltracking`).
  - `task all` — все проверки зелёные: Rector (`0 errors`), Laravel Pint (`passed`), PHPLint (`217 files OK`), Composer validate/normalize/audit (`0 advisories`), npm audit (`0 advisories`), PHPStan/Larastan `level: max` (`0 errors`), Blade `view:cache`, Prettier, ESLint, Vite build, Pest (`82 passed`, `7280 assertions`).
- **Заметки и ограничения для следующей сессии:**
  - Публичные страницы читают каталог и FAQ исключительно из локальной БД/кэша (`CatalogCacheService`) — 0 синхронных HTTP-запросов к CRM.
  - На этапах 6–7 все формы `F01`–`F06` должны вызывать `App\Actions\Leads\SubmitLeadAction::run(new LeadSubmissionInputData(...))` — это автоматически обеспечит нормализацию E.164, атрибуцию, Consent Mode v2, дедупликацию и надёжную доставку в Vtiger через очередь.
  - В Vtiger 8.4 `Faq` Webservice API поле ответа называется `faq_answer` (а `category`/`status` → `faqcategories`/`faqstatus`).
  - Следующий шаг: запуск **Этапа 5** в `/data/web/ladyneli-web` (дизайн-система по Брендбуку v2.0, общий лейаут и Главная страница).

### 2026-12-09 — Этап 5: Дизайн-система (`design-taste-frontend` + Брендбук v2.0), общий лейаут (7 языков + RTL) и Главная страница
- **Репозиторий / Коммит:** `/data/web/ladyneli-web` · ветка `main`
- **Что сделано:**
  - Спроектирована дизайн-система Lady Neli LLC строго по Брендбуку v2.0 (`#FAF5EF` / `#302923` / `#984830` / `#FFFFFF`, границы `#EEE6D8`, поля `#D9D8CF`, успех `#DCE8DC`, бейдж `#F3D9C8`, скругление `4–6px`, CTA `min-height: 48px`) и стандарту `design-taste-frontend` (`page type = service`, `site-kind = other`, 0 WebGL/шейдеров, 0 подписей под фото): сгенерированы токены через `start.mjs brand`, скопированы неизменённые файлы кита в `public/assets/`, реализованы dealt-паттерны `hero: photo`, `nav: nav-split`, `footer: footer-dark`, `close: close-photo`, `rhythm: surface-pairs`, `buttons: arrow` и 2 dealt-момента (`picture-develops` в `#documents` и `pinned-chapters` в `#formats`).
  - Подключены локальные self-hosted вариативные шрифты `Noto Sans` (400–700, WOFF2 в `public/fonts/noto/`) строго раздельно по локали через `resources/views/partials/fonts.blade.php` (`font-display: swap` + `<link rel="preload" as="font" crossorigin>`): `ru/en/de/tr` → `Noto Sans`, `he` → `Noto Sans Hebrew` (+ латиница), `ar` → `Noto Sans Arabic` (+ латиница), `ka` → `Noto Sans Georgian` (+ латиница); удалён Bunny `Instrument Sans`.
  - Собран общий мультиязычный лейаут `resources/views/layouts/app.blade.php` (с `App\View\Composers\LayoutComposer`) и переиспользуемые Blade-компоненты: `<x-site.header>` (`Lady-Neli-Wordmark.svg` всегда LTR, навигация, переключатель 7 языков с сохранением маршрута, контакты, CTA, Alpine мобильное меню от `320px`), `<x-site.footer>` (`Lady-Neli-Logo-Compact.svg` всегда LTR взглядом вправо, реквизиты `Lady Neli LLC`, контакты из `SiteSettingsService`, Privacy/Terms, кнопка настроек cookie и единая ссылка на `/photo-credits`), `<x-site.consent-banner>` (неблокирующий LCP баннер Consent Mode v2 с раздельными согласиями `analytics_storage` и `ad_storage`/`ad_user_data`), `<x-site.modal-f04>` (глобальная модальная форма «Задать вопрос») и `<x-site.price>` (LTR-изолированный вывод EUR-цен).
  - Реализованы клиентские модули в `resources/js/`: `attribution.js` (first-touch/last-touch `utm_*`, `gclid`, `gbraid`, `wbraid`, `fbclid`, `msclkid`, `yclid`, `ttclid`, `_ga` client/session IDs, `landing_page`, `referrer`, `site_session_id`, `cta_id` с автоподстановкой во все формы `F01`–`F06`), `consent.js` (Consent Mode v2 + `ln_consent_v2`), `lead-form.js` (AJAX-отправка на `POST /{locale}/leads`) и Alpine-компоненты в `app.js` (установлен `alpinejs`, 0 уязвимостей).
  - Свёрстана эталонная Главная страница `resources/views/pages/home.blade.php` (`HomeController`, 100% чтение из Octane-safe кэшей `CatalogCacheService` и `ContentCacheService`) + 7-язычные переводы `lang/{ru,en,de,tr,ka,he,ar}/home.php`: Hero с переключателем формата «Только для двоих» / «Свадьба с гостями», Документы (`picture-develops`), Форматы (`pinned-chapters`), 7 этапов подготовки + короткая форма `F05`, Допуслуги (`AddonService`), Города (`Тбилиси · от 800 €`, `Батуми · от 900 €`, `Кутаиси · от 850 €` в одной строке на светлом фоне), Обзор 4 пакетов, Команда и контур доверия Lady Neli (Илья Билецкий 10+ лет практики отдельно от юрлица `Lady Neli LLC` + Евгения), FAQ-аккордеон текущей локали, Консультация по выбранным темам `F06` с чипами `ln_inquiry_topics` и Блог-подборка. Подготовлены рабочие `200 OK` превью-маршруты (`SiteSectionController`) и страница `/photo-credits` (11 лицензионных stand-in фото Wikimedia Commons с точными кредитами в `public/assets/img/credits.json`).
  - Реализован контроллер приёма заявок `LeadSubmissionController` + `StoreLeadSubmissionRequest` (`POST /{locale}/leads` → `SubmitLeadAction`).
  - **Критические находки CSS-каскада и шрифтов:** (1) `public/assets/system.css` unlayered переопределял Tailwind v4 `.start-*` и `.grid`, что сдвигало колонки на 28px и ломало 2-колоночные строки форм — исправлено unlayered-сбросом `.grid > .start-2..10 { inset-inline-start: auto; }` и выделенными классами `.ln-form-stack` / `.ln-form-row-2` / `.ln-team-stack`; (2) `partials.fonts` перенесён после `system.css` с селектором `html[lang="..."]`, чтобы локальные WOFF2 `Noto Sans` реально применялись, а не перебивались `:root` из `system.css`.
- **Ключевые файлы и артефакты:**
  - `resources/views/layouts/app.blade.php`, `resources/views/partials/fonts.blade.php`
  - `resources/views/components/site/{header,footer,modal-f04,consent-banner,price}.blade.php`
  - `resources/views/pages/{home,section-preview,photo-credits}.blade.php`
  - `resources/css/app.css`, `resources/js/{app,attribution,consent,lead-form}.js`
  - `app/View/Composers/LayoutComposer.php`, `app/Http/Controllers/{HomeController,LeadSubmissionController,SiteSectionController}.php`, `app/Http/Requests/StoreLeadSubmissionRequest.php`, `routes/web.php`
  - `lang/{ru,en,de,tr,ka,he,ar}/home.php`, `public/fonts/noto/*`, `public/assets/*`
  - `tests/Feature/{HomePageTest,TranslationParityTest,LocaleRoutingTest,ExampleTest}.php`
- **Проверки (тесты, линтеры, браузер, `design-taste-frontend`):**
  - `copy-lint.mjs`: `0 FAIL` на `/ru` и `/en`.
  - `moments.mjs check`: `2 moment(s) picture-develops, pinned-chapters · WebGL 0 of 4 · ok`.
  - `assets/layout/check.mjs` на `1440x900,1024x768,820x1180,768x1024,390x844`: `no findings` на всех 5 ширинах.
  - `perf.mjs` на `/ru` (`1440px` и `390px`): `0 FAIL` (LCP `72–76ms`, CLS `0.000–0.003`, `0ms` TBT, шрифт `19.9 KiB`, `0` битых запросов, `0` WebGL).
  - `gate.mjs` (`https://ladyneli-web.test/ru`, `service`): `GATE: OPEN 2 (rounds used up)` — 123/125 проверок `PASS`, открыты только 2 мелких `photo-upscale` по `sizes`-атрибутам в `#documents` и `#topic-consultation` (исправлены сразу после 3-го раунда).
  - Визуально проверены скриншоты `shoot.mjs` (`/ru` 1440/390, `/he` RTL 1440/390, `/ar` RTL 1440) и прогнан живой Chrome E2E на всех 7 локалях (`ru`, `en`, `de`, `tr`, `ka`, `he`, `ar`): подтверждены загрузка локальных шрифтов, `dir="rtl"` с LTR-логотипами и ценами, `0` горизонтального скролла при `320px`, сохранение маршрута в переключателе языков, переключатель Hero, FAQ-аккордеон, баннер Consent Mode v2, мобильное меню и реальная отправка `F04`/`F05`/`F06` в БД с `utm_*`/`gclid`/`consent_*`/`inquiry_topics` (`0` консольных и сетевых ошибок; тестовые заявки удалены).
  - `task all` — все проверки зелёные: Rector (`0 errors`), Pint (`passed`), PHPLint (`240 files OK`), Composer/npm audit (`0 advisories`), PHPStan/Larastan `level: max` (`0 errors`), Blade `view:cache`, Prettier, ESLint, Vite build, Pest (`92 passed`, `9310 assertions`).
- **Заметки и ограничения для следующей сессии:**
  - На этапах 6–7 заменить превью-представления `SiteSectionController` полноценными страницами (Пакеты, 3 города, Допуслуги, Памятка, О компании, Истории, Контакты, Блог `B01`–`B16` и анкеты `F01`–`F03`), повторно используя `<x-site.*>`, `.ln-*` классы и `POST /{locale}/leads`.
  - Не смешивать Tailwind `grid` с unlayered `.grid` из `public/assets/system.css` внутри форм и карточек — использовать `.ln-form-stack` / `.ln-form-row-2` или `flex`.
  - В `public/assets/img/` размещены 11 лицензионных stand-in фотографий Wikimedia Commons (задокументированы в `public/assets/img/credits.json` и на `/{locale}/photo-credits`) — подлежат замене при поступлении оригинального фотоархива клиента.
  - Следующий шаг: запуск **Этапа 6** в `/data/web/ladyneli-web` (коммерческие и инфо-страницы).

### 2026-12-09 — Этап 6: Коммерческие, городские, трастовые и CMS-управляемые страницы (7 языков + RTL)
- **Репозиторий / Коммит:** `/data/web/ladyneli-web` · ветка `main`
- **Что сделано:**
  - Реализованы 8 выделенных Octane-safe контроллеров (`PackagesController`, `CityController`, `ServicesController`, `GuideController`, `AboutController`, `StoriesController`, `ContactsController`, `CmsPageController`) с чтением исключительно из `CatalogCacheService`, `ContentCacheService` и `SiteSettingsService`, очищен `SiteSectionController` (оставлены только маршруты Этапа 7 и `credits`), обновлены маршруты в `routes/web.php` (включая `/{locale}/pages/{slug}` → `localized.page.show`, `/{locale}/privacy`, `/{locale}/terms` и алиас `/{locale}/{slug}` → `localized.page.alias`).
  - Созданы полные 7-язычные переводы `lang/{ru,en,de,tr,ka,he,ar}/pages.php` со строгим паритетом ключей (подключены в `TranslationParityTest`), без упоминаний `Bineli` и с сохранением `Lady Neli` / `Lady Neli LLC` латиницей.
  - Созданы переиспользуемые Blade-компоненты (`<x-site.breadcrumbs>`, `<x-site.package-card>`, `<x-site.inline-f04>`) и Alpine-компоненты `packageCatalogFilter` и `addonBuilder` в `resources/js/app.js`.
  - Реализованы все 8 типов страниц в единой дизайн-системе Брендбука v2.0 (7 языков + RTL):
    - **`/{locale}/packages` (`pages/packages.blade.php`):** витрина 4 базовых пакетов + живой фильтр по городам (`tbilisi`/`batumi`/`kutaisi`) и форматам (`registration`/`ceremony`/`wedding_day`), актуальные цены CRM (`price_eur`, `weekend_price_eur`, `price_is_from`, `processing_days`, `includes`), прозрачный блок «Входит в базовый пакет / Оплачивается отдельно», CTA к `F03` (`?mode=estimate&city=...&package=...#estimate-form`) и ссылки на 3 города.
    - **`/{locale}/cities/{slug}` (`pages/city.blade.php`):** локализованный hero с аутентичным фото и стартовой ценой, локации из `places_json`, советы по маршруту `route_advice`, городские пакеты на светлом фоне с CTA к `F03`, релевантные допуслуги города и ссылки на 2 других города.
    - **`/{locale}/services` (`pages/services.blade.php`):** группировка допуслуг по категориям `AddonCategory` + интерактивный «Конструктор дополнений» на Alpine.js с фильтром по городу/категории, живым суммированием фиксированных позиций (`dir="ltr"`), явной пометкой «по расчёту» для позиций с `price_is_from` и динамической передачей выбранных услуг в `F03` (`?mode=estimate&addons=...[&city=...]#estimate-form`).
    - **`/{locale}/guide` (`pages/guide.blade.php`):** открывается сразу без ввода контактов; контент из `Page(slug=guide)` (7 шагов, 4 категории расходов, чек-лист), таблица сравнения предложений, кнопка печати и аккуратный `@media print`.
    - **`/{locale}/about` (`pages/about.blade.php`):** контент `Page(slug=about)`, блок команды из `TeamMember` (Илья Билецкий 10+ лет практики отдельно от юрлица `Lady Neli LLC` + Евгения) и встроенная форма `F04`.
    - **`/{locale}/stories` (`pages/stories.blade.php`):** карточки структурированных кейсов из `Story` (город, юрисдикции, цитата, раскрываемые этапы) и честное пояснение публикации только с письменного разрешения пары.
    - **`/{locale}/contacts` (`pages/contacts.blade.php`):** официальные каналы из `SiteSettingsService` (WhatsApp, Telegram, Viber, телефон с `dir="ltr"`, Email), часы работы, юрданные `Lady Neli LLC`, чек-лист первого сообщения и встроенная форма `F04`.
    - **`/{locale}/pages/{slug}`, `/{locale}/privacy`, `/{locale}/terms` (`pages/cms-page.blade.php`):** универсальный шаблон управляемых из Filament страниц (`documents-overview`, `apostille-translation` с якорями `#for-germany`/`#for-israel`, `privacy`, `terms` и любых новых страниц `PageResource`) с оглавлением, перелинковкой и контекстным CTA.
  - **CSS-находка из живого браузерного QA:** `public/assets/system.css` задавал фиксированную высоту `100svh`/`100lvh` на все `main > section` (с повышенной специфичностью `:not(.hero)` на `<=1279px`), что ломало вертикальный поток многокарточных внутренних страниц и вызывало наложение на футер. Добавлены целевые переопределения `main#top > section.ln-inner-hero` и `main#top > section.ln-page-section` (`height: auto; min-height: 0;`) в `resources/css/app.css`, не затрагивающие ритм Главной страницы, а также перенос длинных кнопок в карточках и при `<=639px` + правила `@media print`.
  - В `app/Models/AddonService.php` добавлен PHPDoc `@property AddonCategory $category` (по конвенции `LeadSubmission`) для точного вывода типов под Larastan `level: max`.
- **Ключевые файлы и артефакты:**
  - `app/Http/Controllers/{PackagesController,CityController,ServicesController,GuideController,AboutController,StoriesController,ContactsController,CmsPageController,SiteSectionController}.php`
  - `routes/web.php`, `app/Models/AddonService.php`
  - `resources/views/components/site/{breadcrumbs,package-card,inline-f04}.blade.php`
  - `resources/views/pages/{packages,city,services,guide,about,stories,contacts,cms-page}.blade.php`
  - `resources/css/app.css`, `resources/js/app.js`
  - `lang/{ru,en,de,tr,ka,he,ar}/pages.php`
  - `tests/Feature/{CommercialAndInfoPagesTest,TranslationParityTest}.php`
- **Проверки (тесты, линтеры, браузер):**
  - Живой Chrome QA через `playwriter` на `https://ladyneli-web.test`: 53 прогона по 20 маршрутам (`1440px`, `390px`, `320px` + RTL `/he/*` и `/ar/*`) — `0` переполнений, `0` битых изображений, `0` консольных/JS-ошибок, `0` сетевых ошибок 4xx/5xx; проверены фильтры `/ru/packages` (4 Тбилиси / 3 Батуми / 9 всего), конструктор допуслуг `/ru/services` (`+ 270 €` + «по расчёту» + передача `addons=` в URL `F03`), эмуляция `@media print` на `/ru/guide`, RTL и `dir="ltr"` телефона/логотипа на `/he/contacts`, визуально проверены скриншоты desktop/mobile/RTL.
  - `task all` — все проверки зелёные: Rector (`0 errors`), Pint (`passed`), PHPLint (`267 files OK`), Composer/npm audit (`0 advisories`), PHPStan/Larastan `level: max` (`0 errors`), Blade `view:cache`, Prettier, ESLint, Vite build, Pest (`108 passed`, `13715 assertions`).
- **Заметки и ограничения для следующей сессии:**
  - Контракт query-параметров ссылок в `F03` (`/{locale}/documents?mode=estimate...#estimate-form`) зафиксирован для Этапа 7: `mode=estimate`, `city={city.slug}` (`tbilisi`/`batumi`/`kutaisi`), `package={package.slug}` (`tbilisi-classic-for-two` и т.д.), `addons={comma-separated addon slugs}` (например, `urgent-apostille,second-certificate-with-apostille,live-floral-arch`).
  - Встроенные формы `F04` на `/about` (`source_topic=about`) и `/contacts` (`source_topic=contacts`) уже используют `POST /{locale}/leads` и `inlineLeadForm`.
  - Следующий шаг: запуск **Этапа 7** в `/data/web/ladyneli-web` (интерактивные формы `F01`–`F06` на `/documents` и мультиязычный Блог `B01`–`B16`).

### 2026-12-09 — Этап 7: Интерактивный хаб форм (`F01`–`F06`) и мультиязычный Блог (`B01`–`B16`)
- **Репозиторий / Коммит:** `/data/web/ladyneli-web` · ветка `main`
- **Что сделано:**
  - Усилен единый backend-приёмник заявок `POST /{locale}/leads` (`LeadSubmissionController` + `SubmitLeadRequest`, заменивший `StoreLeadSubmissionRequest`): строгая валидация по `form_id` (`F01`–`F06`), канальная проверка контакта (`WhatsApp`/`Telegram`/`Viber`/`Phone`/`Email`), защита от спама **без CAPTCHA** (невидимый honeypot `website_url`, минимальное время заполнения `form_started_at >= 2s` через компонент `<x-site.lead-guard />`, именованный `RateLimiter::for('lead-submissions')` по IP и сессии в `AppServiceProvider`), поддержка AJAX JSON (`201`) и обычного POST с graceful fallback (`session('lead_submitted')`), резолв `package_slug` → CRM `PackageTier` и `addons` → `crm_code` из `CatalogCacheService`, сохранение всех 27 полей атрибуции контракта + GDPR-согласий в `SubmitLeadAction` → очередь `SyncLeadToVtigerJob`.
  - Обновлены клиентские модули `resources/js/attribution.js`, `resources/js/lead-form.js`, `resources/js/forms-hub.js` и `resources/js/app.js`: автозахват `source_article`/`source_topic`/`cta_id` из query-параметров и CTA-кнопок, строго без PII пуш события `lead_submitted` (`form_id`, `city`, `package`) в `window.dataLayer` при активном согласии Consent Mode v2 (`analytics`), отображение номера заявки `external_lead_id` на экранах подтверждения всех форм `F01`–`F06` (`modal-f04`, `inline-f04`, `home.blade.php`, `documents.blade.php`).
  - Реализован интерактивный хаб документов и форм `/{locale}/documents` (`DocumentsController`, `resources/views/pages/documents.blade.php` + партиалы `form-f01`, `form-f02`, `form-f03`):
    - Переключатель режимов `?mode=plan|check|estimate` и якоря `#plan-form`, `#check-form`, `#estimate-form` с синхронизацией URL + баннер перехода к общей памятке `/{locale}/guide` без контактов.
    - **`F01` (`f01Wizard`):** по одному вопросу на экран с прогресс-баром (`Вопрос X из Y`), кнопкой «Назад», условным ветвлением по предыдущему браку (если «Да» → «Развод / Смерть партнёра») отдельно для Партнёра 1 и Партнёра 2, основанием пребывания, страной легализации, городом, выбором даты (конкретная / диапазон с валидацией `end >= start` / без даты), контактом и экраном «Проверьте ответы» с кнопкой «Изменить» без потери остальных ответов.
    - **`F02` (`f02CheckForm`):** компактная 1-экранная форма без загрузки файлов с контекстным баннером и подстановкой `source_article`/`source_topic`/`cta_id` при переходе из статей блога (`B02`–`B05`, `B09`).
    - **`F03` (`f03EstimateWizard`):** 2-шаговый расчёт формата и бюджета с подхватом `?city=...&package=...&addons=...` (из `/packages`, `/cities/*`, `/services`), живым прозрачным подсчётом ориентира в EUR из актуальных CRM-цен (с `dir="ltr"` и пометкой для позиций «от»).
  - Реализован мультиязычный Блог (`BlogController`, `pages/blog/index.blade.php`, `pages/blog/show.blade.php`, полностью очищен `SiteSectionController` и удалён устаревший `section-preview.blade.php`):
    - Индекс `/{locale}/blog` с фильтрацией по категориям `PostCategory`, счётчиками, журнальной сеткой, временем чтения и пагинацией (`9` статей на страницу).
    - Страница статьи `/{locale}/blog/{slug}` для всех 16 материалов `B01`–`B16` на 7 языках (включая RTL `he`, `ar`): комфортная колонка `68ch`, хлебные крошки, обложка WebP без подписи под фото, оглавление с якорями `#p01`–`#p07`, контекстный CTA по `post.target_form` с передачей `source_article`/`source_topic`/`cta_id` (и открытием модалки `F04` для `B08`/`B11`/`B13`) и блок связанных статей.
  - Добавлены 7-язычные переводы для хаба форм, валидации и блога в `lang/{ru,en,de,tr,ka,he,ar}/{forms,pages}.php` (100% паритет ключей, 0 упоминаний `Bineli`); добавлены `@property` аннотации для enum-полей в `Post` и `Package` под Larastan `level: max`.
- **Ключевые файлы и артефакты:**
  - `app/Http/Requests/SubmitLeadRequest.php`, `app/Http/Controllers/{LeadSubmissionController,DocumentsController,BlogController,SiteSectionController}.php`, `app/Providers/AppServiceProvider.php`, `routes/web.php`
  - `app/Models/{Post,Package}.php`
  - `resources/views/components/site/{lead-guard,modal-f04,inline-f04}.blade.php`
  - `resources/views/pages/documents.blade.php`, `resources/views/pages/partials/{form-f01,form-f02,form-f03}.blade.php`
  - `resources/views/pages/blog/{index,show}.blade.php`, `resources/views/pages/home.blade.php`
  - `resources/js/{attribution,lead-form,forms-hub,app}.js`, `resources/css/app.css`
  - `lang/{ru,en,de,tr,ka,he,ar}/{forms,pages}.php`
  - `tests/Feature/{LeadSubmissionHubTest,DocumentsAndBlogPagesTest}.php`
- **Проверки (тесты, линтеры, браузер):**
  - `task all` — все проверки зелёные: Rector (`0 errors`), Pint (`passed`), PHPLint (`277 files OK`), Composer/npm audit (`0 advisories`), PHPStan/Larastan `level: max` (`0 errors`), Blade `view:cache`, Prettier, ESLint, Vite build (`169ms`), Pest (`144 passed`, `16882 assertions` — включая все 16 статей `B01`–`B16` × 7 локалей, все формы `F01`–`F06`, валидацию каналов, honeypot, min-fill-time и rate-limiter).
  - Сквозная проверка в реальном Chrome через `playwriter` на `https://ladyneli-web.test`:
    - `F01`: пройден условный поток (предыдущий брак = «Да» → «Развод», проверка блокировки диапазона `end < start`), отредактирован город на экране проверки (`Тбилиси` → `Батуми`) без потери ответов, подтверждён `dataLayer` (`lead_submitted` без PII) и успешная отправка;
    - `/services` → `F03`: выбраны 2 допуслуги (`150 € + 120 € = 270 €`) → переход в `F03` → добавлен пакет «Классика для двоих» (`1 450 €` → итог `1 720 €`) → успешная отправка;
    - Блог `B02` на `/ru` и `/he` (RTL): проверены оглавление `#p01`–`#p07`, ширина колонки (`622px`), `0` переполнений на `1440px`/`390px`/`320px`, клик по CTA → переход в `F02` с `source_article=B02` и `source_topic=second-marriage-divorce-documents` → успешная отправка;
    - `/admin/lead-submissions` (`LeadSubmissionResource`): подтверждено сохранение всех 3 тестовых заявок со всей атрибуцией (`gclid`, `utm_*`, `source_article=B02`, `package_tier`, `inquiry_topics`, GDPR-согласия), затем тестовые записи удалены из локальной БД (`0` ошибок приложения и `0` 4xx/5xx запросов).
- **Заметки и ограничения для следующей сессии:**
  - Все маршруты публичного сайта и формы `F01`–`F06` + 16 статей `B01`–`B16` на 7 языках полностью реализованы; превью-шаблонов больше нет.
  - В `RateLimiter::for('lead-submissions')` лимиты разделены по IP (`10/min`, `60/hour`) и по сессии (`10/min`), чтобы исключить обход лимита при сбросе cookies.
  - Следующий шаг: запуск **Этапа 8** в `/data/web/ladyneli-web` (SEO, sitemap/robots/JSON-LD, Google PageSpeed Core Web Vitals, финальный QA по брендбуку и продакшен-деплой).

### 2026-12-09 — Этап 8 (финальный): Техническое SEO, Core Web Vitals / PageSpeed, полный QA по Брендбуку v2.0 и продакшен-релиз
- **Репозиторий / Коммит:** `/data/web/ladyneli-web` · `4c43d59` (ветка `main`, CD Run `48394421870`)
- **Что сделано:**
  - Реализовано техническое SEO на всех 7 языках (`ru`, `en`, `de`, `tr`, `ka`, `he`, `ar`):
    - Динамический кэшируемый stateless-эндпоинт `GET /sitemap.xml` (`App\Services\SitemapService`, `App\Http\Controllers\SitemapController`, `CacheKeys::SITEMAP_XML`, 224 `<url>` записи с `<xhtml:link rel="alternate" hreflang="..." />` + `x-default`, `lastmod`, `Cache-Control: public, max-age=3600`, без `Set-Cookie`) с автоинвалидацией при изменении городов, статей и страниц (`CatalogCacheService`, `ContentCacheService`).
    - Динамический stateless-эндпоинт `GET /robots.txt` (`App\Http\Controllers\RobotsController`, удалён статический `public/robots.txt`) с `Disallow: /admin`, `Disallow: /api` и `Sitemap: https://ladyneli-web.bineli.de/sitemap.xml`.
    - Структурированные данные **JSON-LD** (`App\Services\StructuredDataService`): глобальный `Organization` + `LocalBusiness` (`Lady Neli LLC`, Грузия), автоматический `BreadcrumbList` из `<x-site.breadcrumbs>`, `FAQPage` на главной, `Article` на статьях `B01`–`B16`, `Service` + `Offer` / `OfferCatalog` на страницах городов, пакетов и допуслуг.
    - Очистка `canonical` и `hreflang` от tracking/UTM/mode-параметров и нормализация CMS-алиасов (`LocalizedUrlService::canonicalUrlForLocale`, `canonicalHreflangAlternates`, `resolveCanonicalRelativePath`), расширенные OpenGraph (`og:locale:alternate`, `og:type=article`, `article:*`, `og:image`) и Twitter-карточки в `resources/views/layouts/app.blade.php`.
    - Локализованные брендированные страницы ошибок `404` и `500` (`resources/views/errors/{layout,404,500}.blade.php`) с поддержкой RTL (`he`, `ar`), `noindex, follow`, локальным шрифтом `Noto Sans` и нулевой зависимостью от БД/кэша при `500`.
  - Оптимизированы производительность, N+1, изображения и Octane-безопасность:
    - Включён `Model::preventLazyLoading(! $this->app->isProduction())` в `AppServiceProvider::boot()`.
    - Убран конструкторный `Request` из `App\View\Composers\LayoutComposer` (разрешается через `request()` внутри `compose()`, Octane-safe).
    - Создан `App\Support\ResponsiveImage`, сгенерированы адаптивные WebP-варианты (`catalog-batumi-*`, `catalog-kutaisi-1080w`, `blog-category-atlas-*`), пересжаты мобильный/десктопный hero и городские фото, добавлены `srcset`/`sizes`, `width`/`height` (CLS = 0) и `<link rel="preload" as="image">` для LCP; удалена неиспользуемая таблица `/assets/icons/icon.css`; исправлена WCAG Label-in-Name на переключателе языков в `header.blade.php` и мобильные высоты CTA / tap-targets (`min-h-[44px]` на `max-md`, компактная подпись `F06` в `lang/ru/forms.php`).
    - Настроены заголовки `Cache-Control: public, max-age=31536000, immutable` для `/build/*`, `/fonts/*`, `/images/*`, `/assets/*`, `/favicon.{svg,ico}` в `deploy/Caddyfile` (в паре с `encode zstd br gzip`) и `public/.htaccess`.
  - В `database/factories/PostFactory.php` диапазон генерации `code` сдвинут в `B100`–`B999`, чтобы исключить случайные коллизии с сидированными `B01`–`B16` в тестах.
- **Ключевые файлы и артефакты:**
  - `app/Services/{SitemapService,StructuredDataService,LocalizedUrlService,CatalogCacheService,ContentCacheService}.php`
  - `app/Http/Controllers/{SitemapController,RobotsController}.php`, `app/Support/{CacheKeys,ResponsiveImage}.php`, `app/View/Composers/LayoutComposer.php`, `app/Providers/AppServiceProvider.php`, `routes/web.php`
  - `resources/views/errors/{layout,404,500}.blade.php`, `resources/views/layouts/app.blade.php`, `resources/views/components/site/{breadcrumbs,header}.blade.php`, `resources/views/pages/{home,city,packages,services,about,stories,blog/index,blog/show}.blade.php`
  - `deploy/Caddyfile`, `public/.htaccess`, `public/images/content/*`
  - `tests/Feature/TechnicalSeoAndPerformanceTest.php`
- **Проверки (тесты, линтеры, брендбук, продакшен и PageSpeed/Lighthouse):**
  - `task all` — 100% зелёный: Rector (`0 errors`), Pint (`passed`), PHPLint (`286 files OK`), Composer/npm audit (`0 advisories`), PHPStan/Larastan `level: max` (`0 errors`), Blade `view:cache`, Prettier, ESLint, Vite build (`175ms`), Pest (**`152 passed`, `17034 assertions`**).
  - `design-taste-frontend`: `gate.mjs` → **`GATE: PASS`** (`0` open FAIL); `perf.mjs` по 6 маршрутам → **`0 FAIL`** на всех страницах.
  - Полный браузерный аудит Брендбука v2.0 (раздел 7) через `playwriter`: **84/84** проверок (`320px`, `390px`, `414px` × 7 языков × главная, пакеты, длинная статья `B02`, `F01`) — `0` переполнений, `0` CTA < 48px, `0` упоминаний `Bineli`, RTL (`he`, `ar`) и локализованная `404` подтверждены.
  - Продакшен-деплой (`https://ladyneli-web.bineli.de`, CD Run `48394421870`):
    - HTTP `200 OK` по HTTP/2 + Brotli + `immutable` на `/up`, `/ru`, `/en`, `/de`, `/tr`, `/ka`, `/he`, `/ar`, `/sitemap.xml` (224 URL), `/robots.txt`, `/admin`; контент наполнен сидером.
    - `php8.5 artisan crm:healthcheck` → `OK` по всем 4 модулям (`Leads` 87, `Products` 48, `Services` 34, `Faq` 17); `php8.5 artisan crm:sync-catalog` → синхронизированы `9` пакетов, `10` допуслуг, `6` FAQ (`0` ошибок).
    - Живой end-to-end тест лида `TEST` через боевую форму `F05` с `utm_*`/`gclid` → доставка в `https://ladyneli.bineli.de` за 4 сек (`10x31`, `leadsource=Google Ads`, все `ln_*` поля заполнены) → тестовый лид полностью удалён из БД сайта и CRM.
  - **Боевые метрики Lighthouse на `https://ladyneli-web.bineli.de` (Mobile / Desktop):**
    - `/ru`: Perf **`99` / `100`**, A11y **`100`**, BP **`100`**, SEO **`100`** (Mobile LCP `1.8 s`, CLS `0`; Desktop LCP `0.6 s`, CLS `0`)
    - `/he` (RTL): Perf **`99` / `99`**, A11y **`100`**, BP **`100`**, SEO **`100`** (Mobile LCP `1.9 s`, CLS `0`; Desktop LCP `0.6 s`, CLS `0`)
    - `/ru/cities/tbilisi`: Perf **`92` / `100`**, A11y **`100`**, BP **`100`**, SEO **`100`** (Mobile LCP `1.9 s`, CLS `0`; Desktop LCP `0.4 s`, CLS `0.013`)
    - `/en/packages`: Perf **`98` / `100`**, A11y **`100`**, BP **`100`**, SEO **`100`** (Mobile LCP `1.9 s`, CLS `0`; Desktop LCP `0.5 s`, CLS `0`)
    - `/ru/blog/02-previous-marriage`: Perf **`99` / `100`**, A11y **`100`**, BP **`100`**, SEO **`100`** (Mobile LCP `1.7 s`, CLS `0`; Desktop LCP `0.4 s`, CLS `0`)
    - `/ru/documents`: Perf **`99` / `100`**, A11y **`100`**, BP **`100`**, SEO **`100`** (Mobile LCP `1.3 s`, CLS `0`; Desktop LCP `0.4 s`, CLS `0.048`)
- **Итог проекта:**
  - Все 9 этапов (Этап 0 в CRM + Этапы 1–8 в веб-приложении) завершены и выведены в продакшен. Оставшиеся открытые пункты в разделе 4 носят чисто контентно-организационный характер (боевые каналы связи, клиентский фотоархив вместо stand-in фото, боевые ID GA4/GTM/Google Ads в Filament).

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
