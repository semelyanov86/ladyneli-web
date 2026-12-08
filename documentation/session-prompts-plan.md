# План разработки и готовые промпты для сессий — Lady Neli LLC

> **Назначение документа:** готовая архитектура и **9 самодостаточных промптов** (1 для CRM-сессии в `/data/vtiger/ladyneli` и 8 для веб-сессий в `/data/web/ladyneli-web`), которые запускаются последовательно — каждый в новой сессии.
>
> **Живой статус и история всех сессий:** [`documentation/development-status.md`](./development-status.md) — каждый агент обязан прочитать его в начале сессии и обновить перед коммитом в конце.

---

## 1. Что найдено в `documentation/` и ключевые расхождения

### Исходные материалы
1. **Брендбук v2.0** (`documentation/brandbook/Брендбук Lady Neli LLC (v2.0 — Единый эталон RU).docx`) + логотипы (`Lady-Neli-Wordmark.svg`, `Lady-Neli-Logo-Compact.svg`, `favicon.svg`, `favicon.ico`):
   - **Бренд:** `Lady Neli` (строго латиницей на всех 7 языках, всегда LTR), юрлицо **Lady Neli LLC** (Грузия).
   - **7 языков:** `ru`, `en`, `de`, `tr`, `ka`, `he` (RTL), `ar` (RTL).
   - **Палитра:** терракота `#984830`, песочный фон `#FAF5EF`, тёмный текст `#302923`, белый `#FFFFFF`, границы `#EEE6D8`, поля форм `#D9D8CF`, статус `#DCE8DC`, бейджи `#F3D9C8`.
   - **Типографика:** `Noto Sans` (`ru/en/de/tr`), `Noto Sans Hebrew` (`he`), `Noto Sans Arabic` (`ar`), `Noto Sans Georgian` (`ka`).
   - **Контур доверия:** 10+ лет международной практики основателя Ильи Билецкого (Дания и Грузия) описываются **отдельно** от возраста грузинского юрлица Lady Neli LLC; только реальные сотрудники и реальные истории, никаких «гарантий визы».
   - **Утверждённая матрица цен (эталон):**
     - Города: **Тбилиси** — от `800 €`, **Батуми** — от `900 €`, **Кутаиси** — от `850 €`.
     - 4 основных пакета: «Юридический минимум» (`800 €`), «Классика для двоих» (`1 450 €`), «Торжество в кругу близких» (`2 800 €`), «Премиум под ключ» (`от 4 900 €`).
     - 10 фиксированных/стартовых допуслуг в 5 категориях (Легализация, Логистика, Стиль и образ, Фото и видео, Церемония).
2. **HTML-макет** (`documentation/bineli-mockup/bineli-mockup/`):
   - Схема маршрутов и блоков: главная, документы (`F01`/`F02`/`F03`), памятка (`guide`), пакеты, 3 города, допуслуги, блог (`B01`–`B16`), SEO-страницы (`dokumenty-dlya-braka`, `apostil-perevod`), о компании, истории, контакты; формы `F01`–`F06`.
   - **Важные расхождения (побеждает Брендбук v2.0!):**
     - В макете встречаются упоминания `BINELI` и жёлтые согласовательные метки `B/L` — их **категорически нельзя** переносить на публичный сайт (Брендбук п. 7.4).
     - В макете другие цены по городам (`city-offers.json` / `catalog_data.py`: Батуми 800/960, Кутаиси 950/790) — в качестве стартовой истины берём матрицу **Брендбука v2.0** (Тбилиси от 800 €, Батуми от 900 €, Кутаиси от 850 €), а сами цены управляются из CRM.
3. **Контракт CRM** (`documentation/crm-analytics-contract.md` + `/data/vtiger/ladyneli`):
   - В Vtiger 8.4 уже готовы 53 кастомных поля `ln_*` на `Leads`/`Potentials` (8 на `Contacts`), маппинг конвертации, `leadsource`, outbox офлайн-конверсий (GA4/Google Ads) и работающий `webservice.php`.
   - **Не настроено на стороне CRM:** отдельный сервисный пользователь `api_website`, а также кастомные поля/категории для `Products` (пакеты), `Services` (допуслуги) и `Faq` (сейчас там дефолтные IT-категории `Hardware`/`Software`/`Support` и нет флага публикации на сайт, города, кода, языка и цены выходного дня).

---

## 2. Ключевые архитектурные решения

| Вопрос | Решение | Почему именно так |
|---|---|---|
| **Блог в Filament 5: плагин или свой ресурс?** | **Свой чистый модуль на Filament 5** (`PostResource` + `PostCategoryResource`) без сторонних блог-плагинов | В проекте **PHP 8.5 + Laravel 13 + Filament 5.12 + PHPStan `level: max` + Rector**. Сторонние блог-плагины либо не совместимы с Filament 5 / Laravel 13, либо плохо работают с 7 языками (включая RTL) и ломают PHPStan `max`. Свой ресурс на Filament 5 даёт идеальный UX, 7-язычные вкладки, привязку к `B01`–`B16` и формам `F01`–`F04`, и нулевой риск при обновлениях. |
| **Что в админке vs в `lang/*.php`?** | **В Filament:** Блог (`B01`–`B16` + новые), Страницы (О компании, Памятка, SEO-лендинги, Политика/Условия), Истории пар, Команда, FAQ, Пакеты и Допуслуги (гибрид с CRM), Входящие заявки (`Leads` + статус синка), Настройки сайта (контакты, юрданные, аналитика). **В `lang/{locale}/*.php`:** навигация, кнопки, заголовки интерфейса, вопросы/валидация форм `F01`–`F06`, баннер куки, 404/500. | Админка остаётся простой и интуитивной, не превращаясь в монстра из 500 полей, а всё, что реально меняется бизнесом, редактируется в 2 клика. |
| **Граница CRM ↔ Сайт (производительность)** | **Лиды (`Сайт → CRM`):** сначала запись в локальную БД (`lead_submissions`), затем асинхронный `SyncLeadToVtigerJob` с идемпотентностью по `ln_external_lead_id`. **Пакеты (`Products`), Допуслуги (`Services`), FAQ (`Faq`) (`CRM → Сайт`):** периодическая синхронизация (`crm:sync-catalog` каждые 15 мин + кнопка в Filament) в локальные таблицы-зеркала + Laravel Cache. | Публичные страницы **никогда** не ходят в CRM синхронно — время ответа минимальное, Google PageSpeed 95+, и сайт работает стабильно даже при перезапуске CRM. Цены и доступность правятся в одном месте (CRM), а 7-язычные маркетинговые тексты живут в Laravel/Filament и не затираются при синке. |
| **Заполнение сайта после деплоя** | Идемпотентный `SiteContentSeeder` (`firstOrCreate` по стабильным `slug`/`code`), вызываемый в `deploy/deploy.sh` | После первого деплоя сайт сразу заполнен всеми текстами, статьями, пакетами и настройками; при повторных деплоях ручные правки из Filament **не перезаписываются**. |
| **PageSpeed и 7 языков (вкл. RTL)** | Self-hosted WOFF2 шрифты **раздельно по локали** (Hebrew/Arabic/Georgian грузятся только на своих языках), WebP/AVIF с явными `width`/`height`, `fetchpriority="high"` на hero, минимальный JS (Alpine.js), Octane-safe middleware | Убирает лишние сотни килобайт шрифтов, держит CLS = 0 и LCP < 1.8s на мобильных. |

---

## 3. Порядок запуска сессий

```mermaid
flowchart LR
    P0["Промпт 0\nCRM (/data/vtiger/ladyneli)\nAPI-пользователь + Схема\nProducts/Services/FAQ"]
    P1["Промпт 1\nWeb: Ядро, 7 локалей,\nБД и Модели"]
    P2["Промпт 2\nWeb: Бренд-ассеты\nи Сидеры контента"]
    P3["Промпт 3\nWeb: Админка\nFilament 5"]
    P4["Промпт 4\nWeb: Сквозная\nинтеграция с CRM"]
    P5["Промпт 5\nWeb: Дизайн-система\n+ Главная (tasteskill)"]
    P6["Промпт 6\nWeb: Города, Пакеты,\nУслуги, О нас, Контакты"]
    P7["Промпт 7\nWeb: Формы F01–F06\nи Блог B01–B16"]
    P8["Промпт 8\nWeb: SEO, PageSpeed,\nQA и Деплой в прод"]

    P0 --> P4
    P1 --> P2 --> P3 --> P4 --> P5 --> P6 --> P7 --> P8
```

> **Совет:** **Промпт 0 (CRM)** можно запустить самым первым — или параллельно с Промптами 1–3, главное завершить его **до запуска Промпта 4**, чтобы на этапе интеграции уже можно было прогнать реальный end-to-end тест с локальной CRM (`https://ladyneli.test/webservice.php`).

---

## 4. Готовые промпты для каждой сессии

### Промпт 0 — Сторона CRM (`/data/vtiger/ladyneli`)

> **Где запускать:** новая сессия в репозитории `/data/vtiger/ladyneli`  
> **Результат:** в Vtiger CRM 8.4 готовы кастомные поля, категории и стартовые данные для `Products` (пакеты), `Services` (допуслуги) и `Faq`, настроен сервисный API-пользователь `api_website`, проверены все эндпоинты `webservice.php`, обновлён контракт и статус разработки.

```text
Работай в репозитории Vtiger CRM `/data/vtiger/ladyneli` (PHP 8.5, Vtiger 8.4, Phinx-миграции).
Перед началом работы:
1. Изучи `AGENTS.md`, проверь `shared-memory` по проекту `ladyneli` и прочитай `documentation/crm-analytics-contract.md`.
2. Прочитай `/data/web/ladyneli-web/documentation/development-status.md`, чтобы знать общий контекст и текущий статус проекта.

Задача этапа 0: подготовить сторону CRM к полноценной двусторонней интеграции с мультиязычным сайтом Lady Neli LLC (`ladyneli-web`): сайт будет не только отправлять лидов (`Leads`), но и кэшировать/синхронизировать из CRM тарифные пакеты (`Products`), дополнительные услуги (`Services`) и частые вопросы (`Faq`).

Что необходимо сделать:

1. **Проверить текущие модули и Webservices API (`webservice.php`) на PHP 8.5:**
   - Убедиться, что `describe` и `query` для `Products`, `Services` и `Faq` работают без PHP 8.5 ошибок/предупреждений.

2. **Спроектировать и добавить через Phinx-миграцию детерминированные `ln_*` поля и категории (одинаковые на local и prod):**
   - **Модуль `Products` (основные свадебные пакеты):**
     - Категории (`vtiger_productcategory`): добавить `Wedding Package` (не ломая существующие).
     - Блок `LBL_LN_WEBSITE_CATALOG` с полями:
       - `ln_web_code` (`VARCHAR(64)`, уникальный стабильный код для привязки переводов сайта, например `PKG-TBILISI-MIN`, с индексом в БД)
       - `ln_publish_web` (checkbox/boolean, публиковать ли на сайте)
       - `ln_city` (picklist: `Tbilisi`, `Batumi`, `Kutaisi`, `All`)
       - `ln_package_tier` (picklist: `Legal Minimum`, `Classic for Two`, `Intimate Celebration`, `Premium Turnkey`, `Custom`)
       - `ln_price_is_from` (checkbox/boolean: цена «от X €» или фиксированная)
       - `ln_weekend_price` (`DECIMAL(12,2)`, опциональная цена выходного дня в EUR)
       - `ln_processing_days` (`VARCHAR(100)`, например `1-4 business days`, `8 business days`)
       - `ln_sort_order` (`INT(11)`, порядок сортировки)
   - **Модуль `Services` (дополнительные услуги):**
     - Категории (`vtiger_servicecategory`): добавить категории по брендбуку Lady Neli: `Legalization`, `Logistics`, `Style & Beauty`, `Photo & Video`, `Ceremony`, `Documents`.
     - Блок `LBL_LN_WEBSITE_CATALOG` с полями:
       - `ln_web_code` (`VARCHAR(64)`, индекс в БД, например `ADDON-URGENT-APOSTILLE`)
       - `ln_publish_web` (checkbox/boolean)
       - `ln_city` (picklist: `All`, `Tbilisi`, `Batumi`, `Kutaisi`)
       - `ln_price_is_from` (checkbox/boolean)
       - `ln_price_unit` (picklist: `per_order`, `per_couple`, `per_hour`, `per_document`, `per_route`, `on_request`)
       - `ln_sort_order` (`INT(11)`)
   - **Модуль `Faq` (частые вопросы для сайта):**
     - Категории (`vtiger_faqcategories`): добавить `Documents`, `Pricing & Payment`, `Timeline & Travel`, `Legalization`, `Ceremony`.
     - Блок `LBL_LN_WEBSITE_FAQ` с полями:
       - `ln_web_code` (`VARCHAR(64)`, индекс в БД, например `FAQ-COST`, `FAQ-TIMING`)
       - `ln_publish_web` (checkbox/boolean)
       - `ln_language` (picklist: `ru`, `en`, `de`, `tr`, `ka`, `he`, `ar`)
       - `ln_sort_order` (`INT(11)`)
   - Добавить переводы всех новых блоков, лейблов и picklist-значений в `languages/{en_us,ru_ru,de_de}/{Products,Services,Faq}.php`.

3. **Идемпотентная Phinx-миграция стартового наполнения каталога CRM (по Брендбуку Lady Neli v2.0):**
   - Цены строго в `EUR` и строго по утверждённой матрице брендбука (`/data/web/ladyneli-web/documentation/brandbook/`):
     - Пакеты (`Products`, `ln_publish_web=1`; обязательно проверь семантику колонки `discontinued` в Vtiger 8.4 — в Vtiger `discontinued=1` обычно означает активный продукт!):
       - Тбилиси: `PKG-TBILISI-MIN` («Юридический минимум», `800 €`), `PKG-TBILISI-CLASSIC` («Классика для двоих», `1450 €`), `PKG-TBILISI-INTIMATE` («Торжество в кругу близких», `2800 €`), `PKG-TBILISI-PREMIUM` («Премиум под ключ», `от 4900 €`).
       - Батуми: `PKG-BATUMI-MIN` («Юридический минимум — Батуми», `900 €`), `PKG-BATUMI-CLASSIC` («Классика для двоих — Батуми», `1550 €`), `PKG-BATUMI-COAST` («Церемония у моря — Батуми», `2800 €`).
       - Кутаиси: `PKG-KUTAISI-MIN` («Юридический минимум — Кутаиси», `850 €`), `PKG-KUTAISI-CLASSIC` («Классика для двоих — Кутаиси», `1450 €`).
     - 10 допуслуг (`Services`, `ln_publish_web=1`):
       - Срочный апостиль (`150 €`), Второй экземпляр свидетельства с апостилем (`120 €`), Консульская легализация (`250 €`), Встреча в аэропорту Тбилиси (`50 €`), Индивидуальный трансфер Тбилиси — Батуми/Казбеги/Кахетия (`180 €`), Макияж и причёска с выездом (`220 €`), Доп. час фотосъёмки (`100 €/час`), Аэросъёмка с дрона (`200 €`), Арка из живых цветов (`от 400 €`), Услуги церемониймейстера (`180 €`).
     - Стартовые FAQ (`Faq`, `status=Published`, `ln_publish_web=1`, `ln_language=ru`) — 6 ключевых вопросов по стоимости, срокам, небольшому бюджету, легализации, документам после свадьбы и доставке почтой.
   - Миграция должна быть строго идемпотентной (проверять существование по `ln_web_code` + `ln_language` и не дублировать записи).

4. **Сервисный API-пользователь `api_website`:**
   - Написать идемпотентный CLI-скрипт `scripts/provision-api-user.php` (без секретов в Git!), который создаёт/обновляет сервисного пользователя `api_website` с минимально необходимой ролью/профилем:
     - `Leads`: create, read/query, update
     - `Products`, `Services`, `Faq`: read/query
   - Запустить миграции локально (`task migrate`, `task privileges`), создать `api_website` на локальном стенде `https://ladyneli.test` и проверить реальным запросом к `https://ladyneli.test/webservice.php` операции `getchallenge`, `login`, `describe`, `query` по `Products`, `Services`, `Faq` и `create`+`delete` тестового лида в `Leads` (удалить тестовый лид после проверки).

5. **Обновить контракт, статус и память:**
   - Дополнить `documentation/crm-analytics-contract.md` (и синхронизировать копию в `/data/web/ladyneli-web/documentation/crm-analytics-contract.md`) разделом по `Products`, `Services` и `Faq`: точные имена `ln_*`, значения `ln_web_code`, примеры VTQL-запросов.
   - Прогнать `task check` (`phplint` + `composer validate`), убедиться в чистоте PHP 8.5.
   - Обновить `/data/web/ladyneli-web/documentation/development-status.md`: перевести Этап 0 в `done`, записать точные коды `ln_web_code` в раздел 3 и добавить запись в журнал сессий (раздел 5).
   - Сохранить проверенные факты в `shared-memory` (сущность `Integration:ladyneli:WebsiteCatalogAndFaq`).
```

---

### Промпт 1 — Ядро приложения, 7 языков (с RTL), БД и Модели

> **Где запускать:** новая сессия в `/data/web/ladyneli-web`  
> **Результат:** выстроена мультиязычная маршрутизация (7 локалей, Octane-safe), все таблицы БД, модели, фабрики, переводы интерфейса, тесты и обновлён статус разработки.

```text
Работай в репозитории `/data/web/ladyneli-web` (PHP 8.5, Laravel 13, Filament 5, Octane + FrankenPHP, Tailwind CSS v4, Pest 5, PHPStan level max).
Перед началом работы:
1. Прочитай `AGENTS.md`, `README.md`, `documentation/development-status.md` (обязательно!) и проверь `shared-memory` по `ladyneli-web` и `ladyneli`.
2. Активируй скиллы `laravel-best-practices`, `laravel-patterns`, `octane-development`, `testing-best-practices`.
3. Изучи структуру `documentation/brandbook/` и `documentation/bineli-mockup/bineli-mockup/content-map.md`.

Задача этапа 1: спроектировать и реализовать ядро домена, мультиязычную инфраструктуру (7 языков с RTL), схему базы данных, Eloquent-модели, фабрики и базовые файлы переводов UI.

Требования:

1. **Мультиязычная инфраструктура (7 языков, Octane-safe):**
   - Поддерживаемые локали в `App\Enums\Locale` (TitleCase ключи: `Ru`, `En`, `De`, `Tr`, `Ka`, `He`, `Ar` со значениями `ru`, `en`, `de`, `tr`, `ka`, `he`, `ar`):
     - Методы enum: `label()`, `nativeLabel()`, `isRtl(): bool` (`he`, `ar`), `direction(): string` (`rtl`/`ltr`), `hreflang(): string`, `fontFamily(): string` (`Noto Sans`, `Noto Sans Hebrew`, `Noto Sans Arabic`, `Noto Sans Georgian`), `ogLocale(): string`.
   - Конфиг `config/locales.php` (`default`, `fallback`, `supported`).
   - Middleware `SetLocale`: определяет локаль из префикса URL `/{locale}/...`, устанавливает `App::setLocale(...)`, делится `currentLocale` и `isRtl` с Blade-вьюхами. **Критично для Octane:** никакого статического/синглтон-состояния локали между запросами!
   - Корневой маршрут `/`: редирект (`302`) на наиболее подходящую локаль по `Accept-Language` (fallback — `config('locales.default')`).
   - Сервис/хелпер генерации локализованных URL и `hreflang`-альтернатив для текущей страницы.

2. **Типизированные переводы в моделях (под PHPStan level `max`):**
   - Реализовать чистый, строго типизированный trait `App\Models\Concerns\HasTranslations` для JSON-колонок (`array<string, string>` и `array<string, list<string>>` для списков вроде `includes`), с методами `getTranslation(string $attribute, ?string $locale = null, bool $useFallback = true)` и `setTranslation(...)`.
   - Без сторонних несовместимых пакетов — максимум чистоты, типизации и совместимости с Laravel 13 + Filament 5 + PHPStan `max`.

3. **Миграции, Eloquent-модели и Фабрики:**
   Создать через `php artisan make:model` / `make:migration` (с индексами и внешними ключами):
   - `site_settings` (`SiteSetting` — кэшируемые настройки сайта: бренд, телефон, email, WhatsApp/Telegram/Viber URL, часы работы, юрданные Lady Neli LLC на 7 языках, соцсети, `ga4_measurement_id`, `gtm_id`, `google_ads_id`, `last_crm_sync_at`).
   - `cities` (`City`: `slug` unique [`tbilisi`, `batumi`, `kutaisi`], `crm_code`, `hero_image`, `sort_order`, `is_active`, JSON-переводы: `name`, `locative`, `region`, `tagline`, `intro`, `route_advice`, `places_json`, `seo_title`, `seo_description`).
   - `packages` (`Package`: `city_id` nullable FK, `crm_code` unique, `vtiger_id` nullable, `slug`, `tier` enum [`LegalMinimum`, `ClassicForTwo`, `IntimateCelebration`, `PremiumTurnkey`, `Custom`], `format` enum [`Registration`, `Ceremony`, `WeddingDay`], `price_eur` decimal nullable, `weekend_price_eur` decimal nullable, `price_is_from` bool, `processing_days` string nullable, `is_featured` bool, `is_active` bool, `sort_order` int, `synced_at` timestamp nullable, JSON-переводы: `title`, `pitch`, `description`, `includes`, `note`).
   - `addon_services` (`AddonService`: `crm_code` unique, `vtiger_id` nullable, `slug`, `category` enum [`Legalization`, `Logistics`, `StyleBeauty`, `PhotoVideo`, `Ceremony`, `Documents`], `city_scope` string [`all`, `tbilisi`, `batumi`, `kutaisi`], `price_eur` decimal nullable, `price_is_from` bool, `price_unit` string, `is_active` bool, `sort_order` int, `synced_at` timestamp nullable, JSON-переводы: `title`, `description`, `note`).
   - `faqs` (`Faq`: `crm_code` nullable, `vtiger_id` nullable, `locale` string(5), `category` string, `question` text, `answer` text, `source` enum [`Local`, `Crm`], `is_active` bool, `sort_order` int, `synced_at` timestamp nullable; составной индекс `(locale, is_active, sort_order)` и уникальный индекс на `(crm_code, locale)`).
   - `post_categories` (`PostCategory`: `slug` unique, `sort_order`, JSON `name`, `description`).
   - `posts` (`Post`: `category_id` FK, `code` nullable unique [`B01`..`B16`], `slug` unique, `cover_image` nullable, `target_form` enum [`F01`, `F02`, `F03`, `F04`, `F05`, `F06`], `source_topic` nullable, `reading_time_minutes` int, `is_published` bool, `published_at` timestamp nullable, `sort_order` int, JSON-переводы: `title`, `lead`, `audience`, `goal`, `body`, `sections_json`, `cta_title`, `cta_button`, `seo_title`, `seo_description`).
   - `pages` (`Page`: `slug` unique [`about`, `guide`, `documents-overview`, `apostille-translation`, `privacy`, `terms`], `template` string, `is_published` bool, JSON-переводы: `title`, `subtitle`, `body`, `sections_json`, `seo_title`, `seo_description`).
   - `stories` (`Story`: `city_id` nullable FK, `slug` unique, `photo` nullable, `jurisdictions` string, `couple_label` string, `is_published` bool, `sort_order` int, JSON-переводы: `title`, `summary`, `quote`, `body`).
   - `team_members` (`TeamMember`: `photo` nullable, `is_founder` bool, `is_published` bool, `sort_order` int, JSON-переводы: `name`, `role`, `bio`).
   - `lead_submissions` (`LeadSubmission`: `external_lead_id` unique string, `form_id` enum [`F01`..`F06`, `Call`], `locale` string(5), `first_name` nullable, `last_name` string, `email` nullable, `phone` nullable, `contact_channel` string, `city` nullable, `package_tier` nullable, `desired_date` date nullable, `desired_date_note` nullable, `partner1_citizenship` nullable, `partner2_citizenship` nullable, `legalization_country` nullable, `message` text nullable, `inquiry_topics` json nullable, `form_payload` json, `attribution` json, `consent_analytics` bool, `consent_marketing` bool, `lead_source` string, `crm_status` enum [`Pending`, `Synced`, `Failed`], `vtiger_lead_id` nullable, `crm_attempts` int default 0, `crm_synced_at` timestamp nullable, `crm_last_error` text nullable, `ip_hash` nullable).

4. **Кэш-слой и сервис настроек:**
   - `App\Services\SiteSettingsService` (Octane-safe, cache-backed чтение настроек + `clearCache()`).
   - Продуманные ключи кэша для каталога, городов, FAQ и настроек (со сбросом при сохранении в Filament или синхронизации с CRM).

5. **Файлы переводов UI (`lang/{ru,en,de,tr,ka,he,ar}/`):**
   - Создать структурированные файлы переводов `nav.php`, `site.php`, `forms.php`, `footer.php` для всех 7 языков (полные качественные переводы; строго без упоминания `Bineli`, бренд — строго `Lady Neli`).
   - В `forms.php` перенести и локализовать на все 7 языков структуру анкеты `F01`–`F06` (опираясь на `documentation/bineli-mockup/bineli-mockup/assets/data/intake-i18n.json`).

6. **Проверка качества и фиксация статуса:**
   - Написать Pest-тесты: переключение и редирект 7 локалей, RTL-флаги, `HasTranslations` с fallback, валидность всех миграций/фабрик/связей, паритет ключей между 7 языками в `lang/`.
   - Прогнать `task all` (Pint, PHPStan `max`, Rector, phplint, Prettier, ESLint, Vite build, Pest) — все проверки зелёные.
   - **Обязательно обновить `documentation/development-status.md`** (статус Этапа 1 → `done` + запись в журнал сессий) и `shared-memory` (`Project:ladyneli-web`).
```

---

### Промпт 2 — Фирменные ассеты и идемпотентные сидеры контента

> **Где запускать:** новая сессия в `/data/web/ladyneli-web`  
> **Результат:** логотипы/фавиконки и фото из `documentation/` оптимизированы, все тексты макета и брендбука перенесены в идемпотентные сидеры, а `deploy/deploy.sh` автоматически наполняет сайт при деплое без перезаписи ручных правок.

```text
Работай в репозитории `/data/web/ladyneli-web`.
Перед началом работы прочитай `AGENTS.md`, `documentation/development-status.md` (обязательно!), проверь `shared-memory` по `ladyneli-web` и `ladyneli`, и изучи модели/миграции из этапа 1.

Задача этапа 2: подготовить фирменные ассеты бренда и написать полные, 100% идемпотентные сидеры, чтобы сразу после деплоя сайт был полностью наполнен всеми необходимыми текстами, пакетами, допуслугами, 16 статьями блога, страницами, FAQ, командой и настройками без ручного ввода.

КРИТИЧЕСКИЕ ПРАВИЛА КОНТЕНТА (Брендбук v2.0 п. 1.2, 2.3, 6, 7.4):
- Источник истины по бренду, формулировкам и ценам — **Брендбук Lady Neli LLC v2.0** (`documentation/brandbook/Брендбук Lady Neli LLC (v2.0 — Единый эталон RU).docx`), а **НЕ** старые упоминания в макете!
- В сидерах **запрещены любые упоминания `Bineli` / `BINELI`** (и жёлтые маркеры согласования `B0051`, `★ № 01★` из макета). Только **Lady Neli** / **Lady Neli LLC**.
- Контур доверия: более 10 лет международной практики основателя Ильи Билецкого (Дания и Грузия) описываются **отдельно** от юрлица Lady Neli LLC (зарегистрировано в Доме Юстиции Грузии). Никаких вымышленных отзывов и никаких обещаний «100% гарантии визы».
- Стартовые цены городов: **Тбилиси — от 800 €**, **Батуми — от 900 €**, **Кутаиси — от 850 €**.
- Коды `crm_code` пакетов, допуслуг и FAQ должны **точно совпадать** с кодами `ln_web_code` из CRM (проверь `documentation/development-status.md` и `shared-memory`).

Что необходимо сделать:

1. **Фирменные ассеты и оптимизация медиа:**
   - Скопировать из `documentation/brandbook/`:
     - `favicon.ico` и `favicon.svg` → `public/`
     - `Lady-Neli-Wordmark.svg`, `Lady-Neli-Wordmark.png`, `Lady-Neli-Logo-Compact.svg`, `Lady-Neli-Logo-Compact-480.png`, `Lady-Neli-Logo-Compact-960.png` → `public/images/brand/`
   - Отобрать реальные фото из `documentation/bineli-mockup/bineli-mockup/assets/images/` (кроме устаревших SVG-заглушек), скопировать и сконвертировать их в оптимизированные WebP (+ fallback JPG) в `public/images/content/`.

2. **Идемпотентные сидеры (`database/seeders/`):**
   Каждый сидер обязан использовать `firstOrCreate` (по `slug` / `code` / `crm_code`) — **никогда** `truncate` и **никогда** не перезаписывать записи, которые админ уже отредактировал в Filament!
   - `SiteSettingsSeeder`: официальные реквизиты Lady Neli LLC (на 7 языках), каналы связи, часы работы, метаданные.
   - `CityAndPackageSeeder`:
     - 3 города (`tbilisi`, `batumi`, `kutaisi`) с локациями, советами по маршруту, SEO-метаданными на 7 языках.
     - Пакеты по матрице Брендбука v2.0 + городские пакеты (Тбилиси от 800 €, Батуми от 900 €, Кутаиси от 850 €; 4 основных пакета: Юридический минимум 800 €, Классика для двоих 1 450 €, Торжество в кругу близких 2 800 €, Премиум под ключ от 4 900 €) с полными списками `includes`, описаниями, сроками и 7-язычными переводами.
   - `AddonServiceSeeder`: 10 дополнительных услуг по Брендбуку v2.0 (Легализация, Логистика, Стиль и образ, Фото и видео, Церемония) с `crm_code`, точными ценами и переводами на 7 языков.
   - `PostCategorySeeder` и `PostSeeder`:
     - Все **16 экспертных статей (`B01`–`B16`)**, аккуратно извлечённые из `documentation/bineli-mockup/bineli-mockup/blog/` и `article-content/`, очищенные от HTML-мусора макета, меток `B/L`, служебных блоков «SEO-метаданные/Ключевые запросы» и упоминаний `Bineli`.
     - Каждая статья содержит: `code` (`B01`–`B16`), `slug`, категорию, `target_form` (`F01`/`F02`/`F03`/`F04` по `content-map.md`), `source_topic`, структурированные секции (`#p01`–`#p07`), полноценный русский текст из макета + качественные переводы заголовков/лидов/структурированного контента на `en`, `de`, `tr`, `ka`, `he`, `ar`.
     - Хранить крупные исходные тексты сидеров чисто в `database/seeders/data/` (JSON/PHP-файлы), чтобы сами PHP-классы сидеров оставались компактными и проходили PHPStan `max`.
   - `PageSeeder`:
     - `about` (О компании Lady Neli LLC — контур доверия, подход, прозрачность)
     - `guide` (Общая памятка «Документы, этапы и расходы» — 7 шагов, 4 категории расходов, чек-лист сравнения)
     - `documents-overview` (Документы для регистрации брака в Грузии — из `ru/dokumenty-dlya-braka/`)
     - `apostille-translation` (Апостиль и перевод свидетельства о браке — включая разделы для Германии и Израиля из `ru/apostil-perevod/` и `page-retirements/18-19`)
     - `privacy` (Политика конфиденциальности и GDPR / Consent Mode v2)
     - `terms` (Правовая информация / Импрессум Lady Neli LLC)
     - Все страницы на 7 языках!
   - `FaqSeeder`: 6+ ключевых вопросов из `documentation/bineli-mockup/bineli-mockup/index.html` и брендбука на всех 7 языках (с `crm_code` для связки с CRM).
   - `TeamMemberSeeder`: основатель Илья Билецкий (10+ лет международной практики в Дании и Грузии) и координатор местной команды в Тбилиси (честные тексты по брендбуку).
   - `StorySeeder`: 2–3 реальных структурированных кейс-сценария (юрисдикции пар: напр. Израиль + Украина / СТУПРО, Германия + третья страна, камерная свадьба в Тбилиси) в строгом соответствии с принципом честности брендбука (без фейковых отзывов).
   - `SiteContentSeeder`: мастер-оркестратор всех контентных сидеров; подключить его также в `DatabaseSeeder`.

3. **Автонаполнение на продакшене (`deploy/deploy.sh`):**
   - Добавить в `deploy/deploy.sh` после `php8.5 artisan migrate --force --no-interaction` безопасный вызов:
     `php8.5 artisan db:seed --class=SiteContentSeeder --force --no-interaction`
   - Убедиться, что повторный запуск `SiteContentSeeder` ничего не дублирует и не затирает пользовательские правки.

4. **Тесты, проверки и фиксация статуса:**
   - Pest-тест `SiteContentSeederTest`:
     - запускает `SiteContentSeeder` дважды подряд и проверяет точную идемпотентность (отредактированный вручную заголовок поста НЕ перезаписывается);
     - проверяет наличие всех 3 городов, пакетов, 10 допуслуг, 16 статей `B01`–`B16`, 6 страниц, FAQ;
     - проверяет, что ни в одной записи БД (ни на одном из 7 языков) не встречается подстрока `bineli` (case-insensitive) и нет артефактов меток `★ №`.
   - Запустить `task seed` и `task all` — все проверки зелёные.
   - **Обязательно обновить `documentation/development-status.md`** (статус Этапа 2 → `done` + запись в журнал сессий) и `shared-memory` (`Project:ladyneli-web`).
```

---

### Промпт 3 — Удобная админ-панель Filament 5

> **Где запускать:** новая сессия в `/data/web/ladyneli-web`  
> **Результат:** фирменная, интуитивно понятная админка `/admin` на Filament 5 для управления блогом, страницами, каталогом, историями, командой, FAQ, входящими лидами и настройками сайта, проверенная тестами и в браузере.

```text
Работай в репозитории `/data/web/ladyneli-web` (PHP 8.5, Laravel 13, Filament 5.12, PHPStan level max).
Перед началом работы:
1. Прочитай `AGENTS.md`, `documentation/development-status.md` (обязательно!) и проверь `shared-memory` по `ladyneli-web`.
2. Обязательно активируй скиллы `filament-development`, `laravel-best-practices`, `testing-best-practices`, `playwriter`.
3. Используй MCP-инструмент `search-docs` (Laravel Boost) для проверки актуального API Filament 5 (`Schemas`, `Actions`, `Forms`, `Tables`, `Infolists`).

Задача этапа 3: построить удобную, интуитивно понятную и визуально брендированную административную панель Filament 5 (`/admin`) для ежедневной работы команды Lady Neli.

Принцип UX: админка должна быть простой для нетехнического редактора — логичные группы навигации, понятные подписи на русском языке, переиспользуемый компонент вкладок по 7 языкам (`RU | EN | DE | TR | KA | HE | AR`, с пометкой `RTL` и `dir="rtl"` для полей `he` и `ar`), предпросмотр/ссылка на страницу сайта, автоматический сброс кэша при сохранении.

Что необходимо сделать:

1. **Брендирование `AdminPanelProvider`:**
   - Основной цвет панели — фирменная терракота Lady Neli (`Color::hex('#984830')`), аккуратный нейтральный фон.
   - Логотип панели — `Lady-Neli-Wordmark.svg`, фавикон — `favicon.svg`.
   - Логичная группировка навигации:
     1. `Заявки и CRM` (Лиды)
     2. `Контент` (Статьи блога, Категории блога, Страницы, Истории пар, FAQ)
     3. `Каталог` (Города, Пакеты, Дополнительные услуги)
     4. `Компания и настройки` (Настройки сайта, Команда, Администраторы)
   - Убрать дефолтный `FilamentInfoWidget`, оставить только полезные бизнес-виджеты.

2. **Переиспользуемые строительные блоки Filament 5:**
   - Создать вспомогательный класс (`App\Filament\Support\TranslatableTabs`), который строит аккуратные вкладки по всем 7 локалям из `App\Enums\Locale` с автоматическим `extraInputAttributes(['dir' => 'rtl'])` для `he`/`ar` и бейджем заполненности перевода.
   - Подключить автоинвалидацию соответствующих кэшей сайта при сохранении/удалении записей.

3. **Ресурсы и страницы Filament 5:**
   - **Блог (`PostResource`, `PostCategoryResource`):**
     - `PostResource`: код статьи (`B01`..`B16`, опционально для новых), `slug`, категория, обложка (`FileUpload` в `public` disk с валидацией изображения), время чтения, целевая форма CTA (`F01`–`F06`), `source_topic`, статус публикации + дата публикации.
     - Вкладки по 7 языкам: заголовок, лид, аудитория/цель, редактор контента (`RichEditor` или структурированный Repeater секций + основной текст), CTA-текст и кнопка, SEO-блок (`seo_title`, `seo_description`).
     - Таблица с фильтрами (категория, статус, целевая форма), поиском, быстрым переключением публикации и кнопкой «Открыть на сайте».
   - **Страницы (`PageResource`):**
     - Редактирование ключевых страниц (`about`, `guide`, `documents-overview`, `apostille-translation`, `privacy`, `terms` + возможность добавить новую SEO-страницу): `slug`, шаблон, статус, 7-язычные вкладки (заголовок, подзаголовок, контент, SEO).
   - **Города (`CityResource`), Пакеты (`PackageResource`), Допуслуги (`AddonServiceResource`):**
     - Чёткое визуальное разделение на поля, синхронизируемые из CRM (бейдж `CRM Synced`, `vtiger_id`, `crm_code`, `synced_at`, цена EUR, `price_is_from`, `weekend_price_eur`, активность), и маркетинговые переводы на 7 языках (`title`, `pitch`, `description`, `includes`, `note`).
     - Кнопка в заголовке таблиц Пакетов/Услуг/FAQ: «Синхронизировать с CRM» (подключится к реальному `SyncCrmCatalogAction` на этапе 4).
   - **FAQ (`FaqResource`):**
     - Фильтры по локали (`ru/en/de/tr/ka/he/ar`), категории и источнику (`CRM` / `Local`), редактирование вопроса/ответа, сортировка.
   - **Истории пар (`StoryResource`) и Команда (`TeamMemberResource`):**
     - Простые и быстрые формы: фото, город/юрисдикции, 7-язычные тексты, сортировка, публикация.
   - **Входящие заявки / Лиды (`LeadSubmissionResource`):**
     - Таблица заявок (`F01`–`F06`): дата, форма, имя, контакт и канал, город/пакет, локаль, источник (`lead_source`), статус синка с CRM (`Pending` / `Synced` / `Failed`) с цветными бейджами.
     - Удобный `Infolist` (View page): детали пары и анкеты, полная маркетинговая атрибуция (`gclid`, UTM first/last touch, `source_page`, `source_article`, `cta_id`, GDPR-согласия), прямая ссылка на лид в CRM, текст ошибки при сбое.
     - Экшен «Повторить отправку в CRM» для записей в статусе `Failed`/`Pending`.
   - **Настройки сайта (`App\Filament\Pages\ManageSiteSettings`):**
     - Секции: «Контакты и мессенджеры», «Юридические реквизиты Lady Neli LLC» (7 языков), «Аналитика и маркетинг» (GA4, GTM, Google Ads), «Соцсети».
     - Header-экшен «Очистить кэш сайта».
   - **Администраторы (`UserResource`):**
     - Безопасное управление админами (`is_admin` через `forceFill`, защита от самоудаления).

4. **Виджеты дашборда:**
   - `StatsOverviewWidget`: заявки за 7 дней, заявки с ошибкой синка CRM, опубликованные статьи, статус последней синхронизации каталога с CRM.
   - `RecentLeadsWidget`: 10 последних заявок со статусами и быстрым переходом к просмотру.

5. **Тестирование, визуальная проверка и фиксация статуса:**
   - Написать Pest + Livewire тесты для ключевых ресурсов Filament (авторизация: обычный пользователь → 403, админ → 200; CRUD для `PostResource`, `PageResource`, `StoryResource`, сохранение `ManageSiteSettings`, просмотр `LeadSubmissionResource`).
   - Прогнать `task all` — все проверки зелёные.
   - Открыть локальную админку `https://ladyneli-web.test/admin` через браузер (`playwriter`), авторизоваться, прокликать все разделы, убедиться в отсутствии 500/JS-ошибок и удобстве интерфейса.
   - **Обязательно обновить `documentation/development-status.md`** (статус Этапа 3 → `done` + запись в журнал сессий) и `shared-memory` (`Project:ladyneli-web`).
```

---

### Промпт 4 — Сквозная интеграция с Vtiger CRM (Лиды + Кэшированный каталог и FAQ)

> **Где запускать:** новая сессия в `/data/web/ladyneli-web` (после завершения Промпта 0 в CRM!)  
> **Результат:** полностью рабочая, отказоустойчивая, протестированная end-to-end интеграция с Vtiger CRM (`webservice.php`): асинхронная отправка лидов с идемпотентностью и кэшированная синхронизация `Products`/`Services`/`Faq`.

```text
Работай в репозитории `/data/web/ladyneli-web` (PHP 8.5, Laravel 13, Filament 5, Octane, Laravel Actions, Spatie Laravel Data, Pest 5).
Перед началом работы:
1. Прочитай `AGENTS.md`, `documentation/development-status.md` (обязательно!), `documentation/crm-analytics-contract.md` и проверь `shared-memory` по `ladyneli-web` и `ladyneli`.
2. Активируй скиллы `laravel-actions`, `laravel-best-practices`, `octane-development`, `testing-best-practices`.

Задача этапа 4: реализовать сквозную двустороннюю интеграцию между сайтом `ladyneli-web` и Vtiger CRM 8.4 (`webservice.php`) так, чтобы:
- отправка лидов была 100% надёжной (ни один лид не теряется, строгая идемпотентность, полная атрибуция и Consent Mode v2);
- чтение пакетов (`Products`), допуслуг (`Services`) и `Faq` из CRM происходило асинхронно по расписанию и по кнопке в Filament с кэшированием в локальной БД + Laravel Cache — **ноль синхронных запросов к CRM при открытии публичных страниц**.

Что необходимо сделать:

1. **Конфигурация (`config/vtiger.php` + `.env.example`):**
   - Добавить переменные (без реальных секретов в `.env.example`!):
     - `VTIGER_ENABLED=false`
     - `VTIGER_API_URL=https://ladyneli.test/webservice.php`
     - `VTIGER_CRM_PUBLIC_URL=https://ladyneli.test`
     - `VTIGER_API_USER=api_website`
     - `VTIGER_API_ACCESS_KEY=`
     - `VTIGER_DEFAULT_ASSIGNED_USER_ID=19x1`
     - `VTIGER_TIMEOUT_SECONDS=10`
     - `VTIGER_CATALOG_SYNC_INTERVAL_MINUTES=15`
     - `VTIGER_CALLTRACKING_WEBHOOK_SECRET=`
   - Конфиг читается строго через `config('vtiger.*')` (Octane-safe).

2. **Типизированный HTTP-клиент `App\Services\Vtiger\VtigerClient`:**
   - Работает через Laravel `Http::timeout(...)` (`application/x-www-form-urlencoded`).
   - Прозрачная аутентификация: `getchallenge` → `md5($token . $accessKey)` → `login`; `sessionName` кэшируется в `Cache` с коротким TTL (10 мин) — без статических свойств (Octane!).
   - Автоматический однократный re-login при ответе Vtiger `INVALID_SESSIONID`.
   - Методы: `describe(string $elementType)`, `query(string $vtql)`, `create(string $elementType, array $element)`, `revise(array $element)`, `retrieve(string $id)`.
   - Безопасное экранирование строковых литералов в VTQL и типизированные исключения (`VtigerConnectionException`, `VtigerAuthException`, `VtigerApiException`).

3. **Типизированные DTO (`app/Data/Vtiger/` на `spatie/laravel-data`):**
   - `LeadSubmissionInputData` (универсальный вход от форм `F01`–`F06`)
   - `VtigerLeadPayloadData` (маппинг на стандартные + все `ln_*` поля контракта `crm-analytics-contract.md`)
   - `VtigerProductData`, `VtigerServiceData`, `VtigerFaqData`

4. **Исходящий поток — Заявки с сайта → CRM Leads:**
   - Action `App\Actions\Leads\SubmitLeadAction`:
     - Генерирует детерминированный `external_lead_id` (`site_YYYYMMDD_<ulid>`).
     - Нормализует телефон к E.164 (если возможно) и вычисляет `lead_source` строго по разделу 2 `crm-analytics-contract.md`.
     - Генерирует понятный fallback для обязательного поля Vtiger `lastname` (`"Website Inquiry #1042"`), если клиент не указал имя в `F04`/`F05`/`F06`.
     - Сохраняет `LeadSubmission` в БД со статусом `Pending` и ставит в очередь `SyncLeadToVtigerJob` (`afterCommit()`).
   - Job `App\Jobs\SyncLeadToVtigerJob`:
     - `tries = 5`, экспоненциальный `backoff = [30, 120, 600, 1800, 3600]`.
     - **Дедупликация перед созданием:** `SELECT id, leadstatus, ln_external_lead_id FROM Leads WHERE ln_external_lead_id = '...'`. Если лид уже существует — сохраняет `vtiger_lead_id` и переводит `LeadSubmission` в `Synced` без создания дубля!
     - Иначе вызывает `create('Leads', ...)`, записывает `vtiger_lead_id`, `crm_status = Synced`, `crm_synced_at`.
     - При ошибке фиксирует `crm_attempts`, `crm_last_error`, `crm_status = Failed`.
   - Подключить реальный запуск `SyncLeadToVtigerJob` к кнопке «Повторить отправку в CRM» в Filament `LeadSubmissionResource`.

5. **Входящий поток — Каталог и FAQ из CRM → Локальное зеркало + Cache:**
   - Action `App\Actions\Crm\SyncCrmCatalogAction`:
     - Читает из Vtiger через `query` (с пагинацией `LIMIT offset, 100`):
       - `Products` (`ln_publish_web = '1'`) → обновляет `packages` по `crm_code` (`vtiger_id`, `price_eur`, `weekend_price_eur`, `price_is_from`, `processing_days`, `is_active`, `sort_order`, `synced_at`). **Не затирает** 7-язычные маркетинговые тексты!
       - `Services` (`ln_publish_web = '1'`) → обновляет `addon_services` по `crm_code` без затирания переводов.
       - `Faq` (`status = 'Published'`, `ln_publish_web = '1'`) → обновляет/создаёт записи в `faqs` (`source = Crm`, по `crm_code` + `locale`).
     - Если пакет/услуга сняты с публикации в CRM — деактивирует запись (`is_active = false`), не удаляя её.
     - Обновляет `site_settings.last_crm_sync_at` и сбрасывает кэш каталога/FAQ.
   - Artisan-команды:
     - `php artisan crm:sync-catalog` (зарегистрировать в `routes/console.php` каждые 15 минут с `withoutOverlapping()`).
     - `php artisan crm:healthcheck` (проверяет подключение и `describe` `Leads`/`Products`/`Services`/`Faq`).
   - Подключить `SyncCrmCatalogAction` к кнопкам «Синхронизировать с CRM» в Filament (`PackageResource`, `AddonServiceResource`, `FaqResource`, виджет дашборда).

6. **Webhook коллтрекинга (по разделу 4.5 контракта):**
   - `POST /api/webhooks/calltracking` (защищён секретным заголовком / HMAC): принимает данные звонка (`ln_call_id`, `ln_call_provider`, `ln_caller_number`, `ln_tracking_number`, `ln_call_status`, `ln_call_duration`, `ln_call_started_at`, `ln_call_recording_url`, атрибуция) и через queued job создаёт или обновляет (`revise`) лид в Vtiger по `ln_call_id`.

7. **Тесты, сквозная проверка и фиксация статуса:**
   - Полные Pest-тесты с `Http::fake()` на `VtigerClient`, `SubmitLeadAction` + `SyncLeadToVtigerJob` (все формы `F01`–`F06`, дедупликация, релогин при `INVALID_SESSIONID`), `SyncCrmCatalogAction` (сохранение переводов, деактивация, graceful degradation), webhook коллтрекинга.
   - Если локальная CRM (`https://ladyneli.test`) запущена и `.env` настроен — прогнать `php artisan crm:healthcheck` и `php artisan crm:sync-catalog` против живой локальной CRM.
   - Прогнать `task all` — все проверки зелёные.
   - **Обязательно обновить `documentation/development-status.md`** (статус Этапа 4 → `done` + запись в журнал сессий) и `shared-memory` (`Project:ladyneli-web`).
```

---

### Промпт 5 — Дизайн-система, Лейаут и Главная страница (`design-taste-frontend` + Брендбук v2.0)

> **Где запускать:** новая сессия в `/data/web/ladyneli-web`  
> **Результат:** построена премиальная дизайн-система по брендбуку Lady Neli v2.0 через `design-taste-frontend`, реализованы общий лейаут (7 языков + RTL), шрифты (per-locale WOFF2), трекер атрибуции, Cookie Consent Mode v2 и Главная страница, проверенная в реальном браузере и прошедшая finish gate.

```text
Работай в репозитории `/data/web/ladyneli-web` (Laravel 13, Blade, Tailwind CSS v4, Vite 8).
Перед началом работы:
1. Прочитай `AGENTS.md`, `documentation/development-status.md` (обязательно!) и проверь `shared-memory` по `ladyneli-web`.
2. **ОБЯЗАТЕЛЬНО активируй и внимательно прочитай скиллы:**
   - `design-taste-frontend` (включая `copy.md`, `copy-voice.md`, `system.md`, `layout-v4.md`, `sections.md`, `moments.md`, `photos.md`, `perf.md`)
   - `tailwindcss-development` и `tailwind-4-docs`
   - `laravel-blade-component-patterns`
   - `alpine-js`
   - `playwriter`
3. Изучи Брендбук v2.0 (`documentation/brandbook/Брендбук Lady Neli LLC (v2.0 — Единый эталон RU).docx`) и схему блоков главной в `documentation/bineli-mockup/bineli-mockup/index.html` и `content-map.md`.

ВАЖНО: HTML-макет (`bineli-mockup`) — это **только функциональная схема блоков и потоков**, а НЕ утверждённый визуальный стиль! Визуальное исполнение определяют **Брендбук Lady Neli v2.0** и стандарты качества **`design-taste-frontend`**.

Задача этапа 5: спроектировать дизайн-систему сайта, собрать базовый мультиязычный лейаут (7 языков + RTL) и сверстать эталонную Главную страницу (`/{locale}`), проверив её в реальном браузере и через скрипты `design-taste-frontend`.

Требования:

1. **Применение `design-taste-frontend` строго по типу бизнеса:**
   - Тип бизнеса Lady Neli LLC: `page type = service`, `site-kind = other`, `kind = service`.
   - **Запрещено:** tech-шейдеры, WebGL-сцены, тёмные SaaS-герои, «AI-шаблонность», пластиковый сток, подписи под фотографиями (House Rule #1).
   - **Обязательно:** тёплые плоские поверхности брендбука, подлинные/лицензионные фотографии Грузии и пар (`scripts/photos.mjs`, если не хватает живых фото из `public/images/content/` — с одной строкой кредитов в футере), строгая геометрия с минимальным скруглением (`4–6px` по брендбуку), равные левый и правый края, «одна секция на экран», один hero entrance (`data-enter`) и 1–2 dealt-момента (photo/type-led через `moments.mjs`), спокойные hover micro-interactions.
   - Палитру сгенерировать через `start.mjs brand` строго с цветами Брендбука v2.0:
     - `--bg`: `#FAF5EF`, `--ink`: `#302923`, `--accent`: `#984830`, `--surface`: `#FFFFFF`, границы `#EEE6D8`, контуры форм `#D9D8CF`, статус успеха `#DCE8DC`, бейдж `#F3D9C8`.
   - Если `copy-lint` выдаёт ложные FAIL на реальные слова бренда/юрлица/контактов Lady Neli LLC — оформить честные waivers в `.taste-skill/waivers.json` с обоснованием «Брендбук Lady Neli v2.0», не обходя проверки.

2. **Типографика 7 языков и Google PageSpeed (Шрифты):**
   - Подключить семейство `Noto Sans` (400, 500, 600, 700) в формате self-hosted WOFF2 (`public/fonts/`), **строго раздельно по локали**:
     - `ru`, `en`, `de`, `tr` → только `Noto Sans`
     - `he` → `Noto Sans Hebrew` (+ базовая латиница для бренда/цифр)
     - `ar` → `Noto Sans Arabic` (+ базовая латиница)
     - `ka` → `Noto Sans Georgian` (+ базовая латиница)
   - `font-display: swap` + `<link rel="preload" as="font" crossorigin>` для основного начертания текущей локали.
   - Пропорции по брендбуку: H1 30–36px на мобильных (до 52–60px на desktop), H2 22–26px+, Body 16–18px, CTA-кнопки min-height `48px`.

3. **Общий лейаут (`resources/views/layouts/app.blade.php`) и переиспользуемые Blade-компоненты:**
   - `<html lang="{{ $currentLocale->value }}" dir="{{ $currentLocale->direction() }}" ...>`, мета-теги SEO, OG, `canonical`, `hreflang` на все 7 языков, `favicon.svg` + `favicon.ico`.
   - **Шапка (Header):** `Lady-Neli-Wordmark.svg` (всегда `dir="ltr"` с охранным полем), чистая навигация, переключатель 7 языков (сохраняет текущий маршрут при смене языка!), контакты/мессенджеры, кнопка CTA, адаптивное мобильное меню на Alpine.js (от 320px без горизонтального скролла).
   - **Футер (Footer):** `Lady-Neli-Logo-Compact.svg` (всегда LTR, взгляд вправо), навигация, прямые контакты из `SiteSettingsService`, юрреквизиты Lady Neli LLC, ссылки на Политику и Условия, строка фотокредитов (если использованы stand-in фото).
   - **Баннер согласия (Consent Mode v2):** аккуратный, неблокирующий LCP баннер с раздельными согласиями (`analytics_storage`, `ad_storage`/`ad_user_data`), передающий флаги `consent_analytics` / `consent_marketing` во все формы и GA4/GTM.
   - **Клиентский трекер атрибуции (`resources/js/attribution.js`):** сбор и хранение first-touch и last-touch `utm_*`, `gclid`, `gbraid`, `wbraid`, `fbclid`, `msclkid`, `yclid`, `ttclid`, `_ga` (`client_id`, `session_id`), `landing_page`, `referrer`, `site_session_id`, `cta_id` с автоподстановкой в скрытые поля всех форм `F01`–`F06`.
   - **Глобальная модальная форма `F04`** («Задать вопрос»).
   - **RTL-точность (`he`, `ar`):** логические классы Tailwind v4 (`ms-*`, `me-*`, `ps-*`, `pe-*`, `text-start`, `text-end`), `dir="ltr"` + `unicode-bidi: isolate` для телефонов, цен (`800 €`) и логотипа `Lady Neli`.

4. **Главная страница (`/{locale}`) — по структуре брендбука и макета:**
   - **Hero:** заголовок «Регистрация брака и свадьба в Грузии», подзаголовок, главная CTA `#984830` «Получить список документов» (`F01`), быстрый переключатель формата «Только для двоих» / «Свадьба с гостями», живой эмоциональный кадр пары на фоне Грузии (`<picture>` WebP, `fetchpriority="high"`, явные `width`/`height`).
   - **Документы:** объяснение индивидуального списка + переход на `F01` и общую памятку (`guide`).
   - **Форматы и 7 этапов подготовки** + короткая форма **`F05`** под этапами.
   - **Дополнительные услуги:** витрина из кэшированного каталога (`AddonService`) с переходом в `/services`.
   - **Города и пакеты:** карточки Тбилиси (`от 800 €`), Батуми (`от 900 €`), Кутаиси (`от 850 €`) — строго по брендбуку: город и цена в одной строке на однотонном светлом фоне (`Тбилиси · от 800 €`), + обзор 4 пакетов.
   - **Команда и контур доверия Lady Neli:** Илья Билецкий (10+ лет практики отдельно от юрлица Lady Neli LLC) + локальный координатор из `TeamMember`.
   - **FAQ:** аккордеон из кэшированной таблицы `faqs` текущей локали.
   - **Консультация по выбранным темам (`F06`):** выбор/снятие чипов тем до отправки + передача `ln_inquiry_topics`.
   - **Полезные статьи блога:** подборка из `Post` с переходом в блог.

5. **Проверка в реальном браузере, финиш-гейт и фиксация статуса:**
   - Собрать ассеты (`npm run build`), проверить `https://ladyneli-web.test/ru`, `/en`, `/de`, `/he`, `/ar`.
   - Прогнать проверки `design-taste-frontend` (`copy-lint.mjs`, `consistency.mjs`, `check.mjs`, `shoot.mjs`, `perf.mjs`, `gate.mjs`) на `1440x900`, `1024x768`, `820x1180`, `768x1024`, `390x844` и `320px`.
   - Визуально проверить скриншоты desktop + mobile + RTL (`he`/`ar`) через `playwriter` / `shoot.mjs`.
   - Написать Pest Feature-тесты на Главную на всех 7 языках (200, `dir`, `hreflang`, отсутствие `Bineli`).
   - Прогнать `task all` — все проверки зелёные.
   - **Обязательно обновить `documentation/development-status.md`** (статус Этапа 5 → `done` + запись в журнал сессий) и `shared-memory` (`Project:ladyneli-web`).
```

---

### Промпт 6 — Коммерческие и информационные страницы (Пакеты, Города, Допуслуги, Памятка, О компании, Истории, Контакты, CMS-страницы)

> **Где запускать:** новая сессия в `/data/web/ladyneli-web`  
> **Результат:** все основные коммерческие, городские и трастовые страницы работают на 7 языках из кэшированной БД, визуально соответствуют дизайн-системе этапа 5 и проверены в браузере (desktop, mobile, RTL).

```text
Работай в репозитории `/data/web/ladyneli-web`.
Перед началом работы:
1. Прочитай `AGENTS.md`, `documentation/development-status.md` (обязательно!) и проверь `shared-memory` по `ladyneli-web`.
2. Активируй скиллы `design-taste-frontend`, `tailwindcss-development`, `laravel-blade-component-patterns`, `alpine-js`, `playwriter`, `testing-best-practices`.
3. Сверь структуру каждой страницы с `documentation/bineli-mockup/bineli-mockup/sitemap-inventory.json`, соответствующими HTML-макетами (как схемой контента) и Брендбуком v2.0 (как стандартом дизайна и текстов).

Задача этапа 6: реализовать все коммерческие, городские, трастовые и CMS-управляемые страницы сайта в единой дизайн-системе этапа 5 (все 7 языков + RTL, данные из БД/кэша).

Страницы для реализации (все под префиксом `/{locale}`):

1. **Пакеты и цены (`/{locale}/packages`):**
   - Сравнительная витрина 4 основных пакетов брендбука + переключение/фильтр по городам (Тбилиси, Батуми, Кутаиси) и форматам (без церемонии / с церемонией / свадебный день).
   - Актуальные цены из CRM-зеркала (`Package`), цена буднего/выходного дня и пометка «от», сроки и список включённых услуг.
   - Прозрачный блок «Что входит в базовый пакет и что оплачивается отдельно», CTA к `F03` (с предвыбранным пакетом в query) и к страницам городов.

2. **Страницы городов (`/{locale}/cities/{city}` — `tbilisi`, `batumi`, `kutaisi`):**
   - Локализованный hero города с аутентичным фото, описанием региона, локациями регистрации (`places_json`), советами по маршруту.
   - Городские пакеты (`Package` по `city_id`) с чётким отображением цен на светлом фоне и CTA «Рассчитать этот пакет» (`F03` с `?city=...&package=...`).
   - Релевантные допуслуги для города, ссылки на 2 других города.

3. **Каталог дополнительных услуг (`/{locale}/services`):**
   - Группировка по категориям (`Legalization`, `Logistics`, `Style & Beauty`, `Photo & Video`, `Ceremony`, `Documents`) из кэшированной таблицы `addon_services`.
   - Интерактивный «Конструктор дополнений» на Alpine.js: выбор нужных допуслуг, расчёт ориентира фиксированных позиций + пометка «по расчёту» и переход в `F03` с переданными выбранными допуслугами!

4. **Общая памятка (`/{locale}/guide`):**
   - Открывается **сразу, без ввода контактов**.
   - Контент из CMS-модели `Page` (`slug = guide`) — 7 шагов подготовки, 4 категории расходов, таблица сравнения предложений, аккуратный `@media print`.

5. **О компании (`/{locale}/about`):**
   - Контент из `Page` (`slug = about`) + блок команды из `TeamMember` (Илья Билецкий — 10+ лет практики отдельно от юрлица Lady Neli LLC; локальный координатор в Грузии).
   - Встроенная форма вопроса **`F04`**.

6. **Истории и отзывы (`/{locale}/stories`):**
   - Карточки реальных кейсов пар из `Story` (юрисдикции, город, задача, итог, цитата) + честное пояснение публикации только с разрешения пары.

7. **Контакты (`/{locale}/contacts`):**
   - Официальные каналы связи из `SiteSettingsService` (WhatsApp, Telegram, Viber, телефон с `dir="ltr"`, Email), часы работы, юрданные Lady Neli LLC, встроенная форма **`F04`**.

8. **CMS-страницы (`/{locale}/pages/{slug}`, `/{locale}/privacy`, `/{locale}/terms`):**
   - Универсальный контроллер/шаблон для управляемых из Filament страниц (`documents-overview`, `apostille-translation`, `privacy`, `terms` и любых новых страниц из `PageResource`), с аккуратной типографикой, перелинковкой и контекстным CTA.

Проверка качества и фиксация статуса:
- Написать Pest Feature-тесты на все новые маршруты (HTTP 200 на всех 7 локалях, 404 на несуществующий город/страницу, отображение CRM-цен, передача параметров в ссылки на формы).
- Проверить все страницы через браузер (`playwriter`) на desktop (`1440px`), mobile (`390px` и `320px`) и в RTL (`he`/`ar`): адаптивность, отсутствие переполнения, контрастность, работа конструктора допуслуг.
- Прогнать `task all` — все проверки зелёные.
- **Обязательно обновить `documentation/development-status.md`** (статус Этапа 6 → `done` + запись в журнал сессий) и `shared-memory` (`Project:ladyneli-web`).
```

---

### Промпт 7 — Интерактивные формы (`F01`–`F06`) и Мультиязычный Блог (`B01`–`B16`)

> **Где запускать:** новая сессия в `/data/web/ladyneli-web`  
> **Результат:** реализован интерактивный хаб документов и форм (`F01`–`F06` с полным трекингом и отправкой в CRM) и полноценный мультиязычный блог (`B01`–`B16`).

```text
Работай в репозитории `/data/web/ladyneli-web`.
Перед началом работы:
1. Прочитай `AGENTS.md`, `documentation/development-status.md` (обязательно!), `documentation/crm-analytics-contract.md` и проверь `shared-memory` по `ladyneli-web`.
2. Активируй скиллы `design-taste-frontend`, `alpine-js`, `tailwindcss-development`, `laravel-best-practices`, `playwriter`, `testing-best-practices`.
3. Изучи логику форм в `documentation/bineli-mockup/bineli-mockup/assets/data/intake-i18n.json`, `documents.html` и `content-map.md`, а также структуру статей блога в `blog/index.html` и `blog/01-documents.html`.

Задача этапа 7: реализовать интерактивный хаб форм (`F01`–`F06`) с полной сквозной отправкой заявок в Vtiger CRM и полноценный мультиязычный блог (`B01`–`B16`).

Что необходимо сделать:

1. **Единый защищённый backend-приёмник заявок (`LeadSubmissionController`):**
   - `POST /{locale}/leads` (поддерживает и AJAX JSON, и обычный POST с graceful fallback):
     - Строгая валидация (`SubmitLeadRequest`) по `form_id` (`F01`–`F06`), проверка контакта по выбранному каналу (`WhatsApp`/`Telegram`/`Viber`/`Phone`/`Email`).
     - Защита от спама **без CAPTCHA**: невидимое honeypot-поле + минимальное время заполнения + `RateLimiter` по IP/сессии.
     - Передаёт полный пакет данных + скрытые поля атрибуции (`gclid`, `gbraid`, `wbraid`, `last_gclid`, `fbclid`, `msclkid`, `yclid`, `ttclid`, first/last UTMs, `ga_client_id`, `ga_session_id`, `landing_page`, `source_page`, `source_article`, `source_topic`, `cta_id`, `referrer`, `site_session_id`, `consent_analytics`, `consent_marketing`) в `SubmitLeadAction` → запись в БД + постановка `SyncLeadToVtigerJob`.
     - После успешной отправки эмитит событие `window.dataLayer` (при согласии Consent Mode v2: `lead_submitted` с `form_id`, `city`, `package` — без PII!) и показывает чёткий экран подтверждения с номером заявки.

2. **Хаб документов и интерактивных форм (`/{locale}/documents`):**
   - Переключатель режимов через query-параметр `?mode=plan|check|estimate` (и якоря `#plan-form`, `#check-form`, `#estimate-form`):
     - **`F01` — Персональный список документов и план (Alpine.js wizard):**
       - По одному вопросу на экран с прогресс-баром (`Вопрос X из Y`) и возможностью вернуться назад.
       - Условный поток: гражданство и страна проживания Партнёра 1 → предыдущий брак (если «Да» — условный вопрос «Как завершился: развод / смерть партнёра») → основание пребывания в Грузии → аналогично Партнёр 2 → страна признания/легализации брака → желаемый город (`Tbilisi`/`Batumi`/`Kutaisi`/`Undecided`) → дата (конкретная / диапазон с валидацией `end >= start` / без даты) → канал связи, контакт, имя (опционально), комментарий.
       - Экран проверки ответов («Проверьте ответы») с кнопкой «Изменить» напротив каждого пункта (возврат без потери остальных ответов).
       - Ссылка на общую памятку (`/{locale}/guide`) без ввода контактов.
     - **`F02` — Предварительная проверка готового комплекта:**
       - Один компактный экран, без обязательной загрузки файлов, подхватывает `source_article` и `source_topic` при переходе из статей блога (`B02`–`B05`, `B09`).
     - **`F03` — Предварительный расчёт формата и бюджета (2 шага):**
       - Шаг 1: город, пакет (подхватывается из `?city=...&package=...`), формат/количество гостей, предвыбранные допуслуги (из `?addons=...` со страницы `/services`) с живым прозрачным расчётом ориентира в EUR из реальных CRM-цен.
       - Шаг 2: желаемый период, канал связи и контакт → отправка в `SubmitLeadAction`.
   - Убедиться, что формы **`F04`** (встроенная на About/Contacts + глобальная модалка), **`F05`** (главная) и **`F06`** (главная, выбор тем статей) работают через единый контроллер и отправляют всю атрибуцию.

3. **Мультиязычный Блог (`/{locale}/blog` и `/{locale}/blog/{slug}`):**
   - **Индекс блога (`/{locale}/blog`):** фильтрация по категориям (`PostCategory`), чистая журнальная сетка, время чтения, пагинация.
   - **Страница статьи (`/{locale}/blog/{slug}`):** комфортная ширина колонки (`65–72ch`), оглавление с якорями `#p01`–`#p07`, хлебные крошки, обложка (WebP, без подписи под фото), контекстный CTA-блок по `post.target_form` с передачей `source_article` (`B01`–`B16`), `source_topic` и `cta_id`, блок связанных статей. Полная поддержка RTL (`he`, `ar`).

4. **Тесты, сквозная проверка в браузере и фиксация статуса:**
   - Pest Feature-тесты на отправку `F01`–`F06` (валидация, honeypot, rate-limit, сохранение атрибуции, очередь `SyncLeadToVtigerJob`), рендер `/documents` и всех 16 статей `B01`–`B16` на всех 7 локалях.
   - Проверка через реальный браузер (`playwriter`) на `https://ladyneli-web.test`:
     - пройти `F01` с условной веткой, редактированием ответа и отправкой;
     - выбрать 2 допуслуги на `/services` → перейти в `F03` → проверить сумму и отправить;
     - открыть статью `B02` на `/ru` и `/he` (RTL) → нажать CTA → проверить передачу `source_article=B02`;
     - проверить в `/admin` (`LeadSubmissionResource`), что тестовые заявки сохранились со всей атрибуцией.
   - Прогнать `task all` — все проверки зелёные.
   - **Обязательно обновить `documentation/development-status.md`** (статус Этапа 7 → `done` + запись в журнал сессий) и `shared-memory` (`Project:ladyneli-web`).
```

---

### Промпт 8 — SEO, Google PageSpeed (Core Web Vitals), Полный QA и Продакшен-деплой

> **Где запускать:** новая сессия в `/data/web/ladyneli-web`  
> **Результат:** сайт оптимизирован под Google PageSpeed (95+), пройдены все проверки SEO, RTL, мобильной вёрстки и чек-лист Брендбука v2.0, выполнен деплой на `https://ladyneli-web.bineli.de` и проверена сквозная интеграция с боевой CRM `https://ladyneli.bineli.de`.

```text
Работай в репозитории `/data/web/ladyneli-web`.
Перед началом работы:
1. Прочитай `AGENTS.md`, `documentation/development-status.md` (обязательно!), раздел 7 Брендбука v2.0 («Чек-лист перед релизом сайта») и проверь `shared-memory` по `ladyneli-web` и `ladyneli`.
2. Активируй скиллы `design-taste-frontend`, `octane-development`, `playwriter`, `testing-best-practices`.

Задача этапа 8 (финальный): довести SEO, производительность (Google PageSpeed / Core Web Vitals) и адаптивность до продакшен-уровня, провести полный сквозной аудит по чек-листу Брендбука v2.0 и выполнить безопасный релиз на `https://ladyneli-web.bineli.de` с проверкой боевой связки с CRM `https://ladyneli.bineli.de`.

Что необходимо сделать:

1. **Техническое SEO (все 7 языков):**
   - Динамический кэшируемый `GET /sitemap.xml` со всеми публичными URL на 7 языках и `<xhtml:link rel="alternate" hreflang="..." />` + `x-default`.
   - `robots.txt` (запрет `/admin`, `/api`, ссылка на `Sitemap: https://ladyneli-web.bineli.de/sitemap.xml`).
   - Структурированные данные **JSON-LD**:
     - `Organization` / `LocalBusiness` (Lady Neli LLC, Грузия) — глобально
     - `BreadcrumbList` — на внутренних страницах
     - `FAQPage` — на главной
     - `Article` — на страницах блога `B01`–`B16`
     - `Service` / `Offer` — на страницах городов и пакетов
   - Единые OpenGraph / Twitter-карточки, `canonical`, `hreflang`, кастомные локализованные страницы `404` и `500`.

2. **Оптимизация под Google PageSpeed (цель: Mobile & Desktop Performance >= 90–95, Accessibility >= 95, Best Practices >= 95, SEO = 100):**
   - Аудит N+1 запросов (`Model::preventLazyLoading(! app()->isProduction())` в `AppServiceProvider`, кэширование выборок).
   - Проверка Octane-безопасности (нет утечек состояния между запросами, корректный `trustProxies`).
   - Проверка изображений (WebP/AVIF, `srcset`, `width`/`height`, CLS = 0, `fetchpriority="high"` только на LCP, `loading="lazy"` и `decoding="async"` на остальных).
   - Проверка шрифтов (на каждой локали грузится только нужный сабсет `Noto Sans`, нет render-blocking скриптов).
   - HTTP-заголовки кэширования статики (`/build/*`, `/fonts/*`, `/images/*` — `immutable`, `max-age=31536000` в `deploy/Caddyfile` / Apache) и сжатие (Brotli/Gzip).
   - Прогнать `design-taste-frontend` `scripts/perf.mjs` и локальный Lighthouse (если доступен) по ключевым страницам (`/ru`, `/he`, `/ru/cities/tbilisi`, `/en/packages`, `/ru/blog/...`, `/ru/documents`) и устранить все узкие места.

3. **Полный аудит по Чек-листу Брендбука v2.0 (раздел 7) через браузер (`playwriter` + `design-taste-frontend`):**
   - Фирменные ассеты (`Lady-Neli-Wordmark.svg`, `favicon.svg`/`favicon.ico` на 16×16 и 32×32).
   - Мобильная вёрстка (`320px`, `390px`, `414px`) на всех 7 языках: карточки цен, длинная статья блога, `F01`, кнопки CTA >= 48px, нет горизонтального скролла.
   - RTL (`he`, `ar`): зеркальная вёрстка, логотип `Lady Neli` строго LTR, телефоны `+995 ...` и цены `800 €` не искажены.
   - Юридическая и смысловая чистота: 0 упоминаний `Bineli`, цены Тбилиси от 800 € / Батуми от 900 € / Кутаиси от 850 €, контур доверия соблюдён.
   - Запустить `design-taste-frontend` `gate.mjs` и убедиться в `GATE: PASS`.

4. **Финальная проверка кода и CI:**
   - Pest-тесты на `sitemap.xml`, `robots.txt`, JSON-LD, отсутствие lazy-loading исключений на публичных маршрутах.
   - Прогнать `task all` — 100% зелёный.

5. **Продакшен-деплой, сквозная проверка и закрытие статуса:**
   - Вывести пользователю краткий чек-лист переменных `.env` на сервере `/var/www/ladyneli-web/.env` (`VTIGER_ENABLED=true`, `VTIGER_API_URL=https://ladyneli.bineli.de/webservice.php`, `VTIGER_CRM_PUBLIC_URL=https://ladyneli.bineli.de`, `VTIGER_API_USER=api_website`, `VTIGER_API_ACCESS_KEY=...`, `VTIGER_DEFAULT_ASSIGNED_USER_ID=...`).
   - После согласования и деплоя через GitHub Actions CD проверить:
     1. `https://ladyneli-web.bineli.de/up`, `/ru`, `/en`, `/de`, `/tr`, `/ka`, `/he`, `/ar`, `/sitemap.xml`, `/admin` (статус 200, сайт сразу наполнен контентом из сидеров!).
     2. `php8.5 artisan crm:healthcheck` и `php8.5 artisan crm:sync-catalog` на проде.
     3. Отправить одну тестовую заявку через боевую форму с пометкой `TEST` → убедиться, что она появилась в `https://ladyneli.bineli.de` со всеми `ln_*` полями → удалить тестовый лид из БД сайта и CRM.
     4. Прогнать реальный URL через Google PageSpeed Insights / Lighthouse и вывести итоговый отчёт по метрикам.
   - **Обязательно обновить `documentation/development-status.md`** (статус Этапа 8 → `done` + финальная запись с метриками PageSpeed) и `shared-memory` (`Project:ladyneli-web`).
```
