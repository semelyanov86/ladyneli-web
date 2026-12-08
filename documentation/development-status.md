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
| **0** | `/data/vtiger/ladyneli` | Подготовка CRM: `api_website`, поля/категории и сид `Products`, `Services`, `Faq` | `pending` | — | — |
| **1** | `/data/web/ladyneli-web` | Ядро приложения, 7 языков (с RTL), схема БД, модели и переводы UI | `pending` | — | — |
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
- **Коды пакетов (`crm_code` / `ln_web_code`):** будут подтверждены по итогам Этапа 0.
- **Коды допуслуг (`crm_code` / `ln_web_code`):** будут подтверждены по итогам Этапа 0.
- **Коды FAQ (`crm_code` / `ln_web_code`):** будут подтверждены по итогам Этапа 0.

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
