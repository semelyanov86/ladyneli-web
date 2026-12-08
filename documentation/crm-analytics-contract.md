# Lady Neli CRM — Website, Call Tracking & Offline Conversions API Contract

Технический контракт интеграции между будущим сайтом **Lady Neli** (Laravel + Filament, 7 языков), провайдером коллтрекинга и **Vtiger CRM 8.4** (`ladyneli`, PHP 8.5), а также архитектура обратной отправки офлайн-конверсий в **Google Ads** и **GA4**.

---

## 1. Подключение и аутентификация (`webservice.php`)

- **Endpoint (production):** `https://ladyneli.bineli.de/webservice.php`
- **Endpoint (local):** `https://ladyneli.test/webservice.php`
- **Формат:** `application/x-www-form-urlencoded` (GET для `getchallenge`, `describe`, `retrieve`, `query`; POST для `login`, `create`, `update`, `revise`, `convertlead`).

### Рекомендация по безопасности (сервисный пользователь)

Не используйте учётную запись `admin` для интеграций. Для сайта используется выделенный сервисный пользователь `api_website` с минимально необходимыми правами (роль `Website API`, профиль `Website API Profile`), который создаётся и обновляется идемпотентным CLI-скриптом:

```bash
php scripts/provision-api-user.php --print-key
```

Матрица прав профиля `Website API Profile`:
- `Leads`: `create`, `read`/`query`, `update`/`revise` (`delete` запрещён).
- `Products`, `Services`, `Faq`: только чтение (`describe`, `query`, `retrieve`; `create`/`update`/`delete` запрещены).
- Остальные модули CRM (включая `Potentials`, `Contacts`, `Accounts`, системные настройки): доступ закрыт.
- Access Key хранится **только** в `.env` / secrets-хранилище Laravel (`VTIGER_API_URL`, `VTIGER_API_USER`, `VTIGER_API_ACCESS_KEY`) и никогда не коммитится в Git. Для ротации ключа используйте `php scripts/provision-api-user.php --rotate-key --print-key`.

### Шаг 1. Получить challenge-токен (`GET`)

```http
GET /webservice.php?operation=getchallenge&username=<API_USERNAME>
```

Ответ:

```json
{
  "success": true,
  "result": {
    "token": "<CHALLENGE_TOKEN>",
    "serverTime": 1796658892,
    "expireTime": 1796659192
  }
}
```

### Шаг 2. Выполнить вход (`POST`)

Вычислить `accessKey = md5("<CHALLENGE_TOKEN>" + "<USER_ACCESS_KEY>")` (строка в нижнем регистре, 32 hex-символа).

```http
POST /webservice.php
Content-Type: application/x-www-form-urlencoded

operation=login&username=<API_USERNAME>&accessKey=<MD5_HASH>
```

Ответ:

```json
{
  "success": true,
  "result": {
    "sessionName": "<SESSION_NAME>",
    "userId": "19x1",
    "version": "0.22",
    "vtigerVersion": "8.4.0"
  }
}
```

Значения `sessionName` и `userId` (для поля `assigned_user_id`) используются во всех последующих запросах. При ошибке `INVALID_SESSIONID` Laravel-клиент должен прозрачно повторить цикл `getchallenge` + `login`.

### Проверка доступных полей (`describe`)

```http
GET /webservice.php?operation=describe&sessionName=<SESSION_NAME>&elementType=Leads
GET /webservice.php?operation=describe&sessionName=<SESSION_NAME>&elementType=Products
GET /webservice.php?operation=describe&sessionName=<SESSION_NAME>&elementType=Services
GET /webservice.php?operation=describe&sessionName=<SESSION_NAME>&elementType=Faq
GET /webservice.php?operation=describe&sessionName=<SESSION_NAME>&elementType=Potentials
GET /webservice.php?operation=describe&sessionName=<SESSION_NAME>&elementType=Contacts
```

---

## 2. Источники лидов (`leadsource`)

В стандартный справочник `vtiger_leadsource` добавлены значения (доступны для всех ролей):

| Значение (`leadsource`) | Когда передавать |
|---|---|
| `Google Ads` | Заявка с сайта или звонок при наличии `gclid` / `gbraid` / `wbraid` или `utm_source=google` + `utm_medium=cpc` |
| `Website Form` | Заявка с формы сайта (F01–F06) без платной рекламы (прямой трафик / прочие источники) |
| `Call Tracking` | Входящий звонок с подменного номера (если нет прямой рекламной атрибуции) |
| `WhatsApp` | Обращение, поступившее напрямую в WhatsApp |
| `Telegram` | Обращение, поступившее напрямую в Telegram |
| `Viber` | Обращение, поступившее напрямую в Viber |
| `Organic Search` | Органический поиск (Google/Bing/Yandex organic) |
| `Social Media` | Социальные сети (Instagram, Facebook, TikTok и т. п.) |
| `Referral` | Рекомендация / партнёрский переход |

---

## 3. Справочник кастомных полей `ln_*`

Все поля имеют детерминированные имена с префиксом `ln_` (одинаковые на `local` и `prod`) и хранятся в `vtiger_leadscf`, `vtiger_potentialscf`, `vtiger_contactscf`.
Все 53 поля настроены в `vtiger_convertleadmapping` для переноса **Leads → Potentials**, а 8 ключевых полей дополнительно переносятся в **Contacts**.

### 3.1. Блок `LBL_LN_INQUIRY_INFO` — Детали заявки с сайта

| API-имя поля | Тип / БД-колонка | Допустимые значения (Picklist) | Модули | Маппинг конвертации | Источник в сайте (`ux_revision.js` / формы) |
|---|---|---|---|---|---|
| `ln_city` | picklist (`VARCHAR(100)`) | `Tbilisi`, `Batumi`, `Kutaisi`, `Undecided` | Leads, Potentials | Lead → Potential | `city` (tbilisi→`Tbilisi`, batumi→`Batumi`, kutaisi→`Kutaisi`) |
| `ln_package` | picklist (`VARCHAR(100)`) | `Legal Minimum`, `Classic for Two`, `Intimate Celebration`, `Premium Turnkey`, `Custom` | Leads, Potentials | Lead → Potential | `package` (по матрице брендбука v2.0) |
| `ln_desired_date` | date (`DATE`, `YYYY-MM-DD`) | — | Leads, Potentials | Lead → Potential | Конкретная желаемая дата (если указана) |
| `ln_desired_date_note` | string (`VARCHAR(255)`) | — | Leads, Potentials | Lead → Potential | `period` / текстовое уточнение диапазона из F01/F03 |
| `ln_partner1_citizenship` | string (`VARCHAR(100)`) | — | Leads, Potentials | Lead → Potential | `citizenship1` (F01) |
| `ln_partner2_citizenship` | string (`VARCHAR(100)`) | — | Leads, Potentials | Lead → Potential | `citizenship2` (F01) |
| `ln_legalization_country` | string (`VARCHAR(100)`) | — | Leads, Potentials | Lead → Potential | Страна признания/легализации брака (напр., `Israel`, `Germany`) |
| `ln_contact_channel` | picklist (`VARCHAR(50)`) | `WhatsApp`, `Telegram`, `Viber`, `Phone`, `Email` | Leads, Potentials, **Contacts** | Lead → Potential + Contact | `channel` (маппинг lowercase → Title Case) |
| `ln_site_language` | picklist (`VARCHAR(20)`) | `ru`, `en`, `de`, `tr`, `he`, `ar`, `ka` | Leads, Potentials, **Contacts** | Lead → Potential + Contact | Текущая локаль сайта (7 языков брендбука v2.0) |
| `ln_form_id` | picklist (`VARCHAR(50)`) | `F01`, `F02`, `F03`, `F04`, `F05`, `F06`, `Call`, `Messenger`, `Manual` | Leads, Potentials | Lead → Potential | `form_id` (или `Call` / `Messenger`) |
| `ln_inquiry_topics` | text (`TEXT`) | — | Leads, Potentials | Lead → Potential | `selected_topics` (JSON-массив выбранных тем/статей из F06 или допуслуг из F03) |

### 3.2. Блок `LBL_LN_ATTRIBUTION_INFO` — Маркетинг и сквозная атрибуция

| API-имя поля | Тип / БД-колонка | Модули | Маппинг конвертации | Индекс БД | Источник в сайте (`ux_revision.js`) |
|---|---|---|---|---|---|
| `ln_gclid` | string (`VARCHAR(255)`) | Leads, Potentials, **Contacts** | Lead → Potential + Contact | Да (все 3 таблицы) | `gclid` (first-touch) |
| `ln_gbraid` | string (`VARCHAR(255)`) | Leads, Potentials | Lead → Potential | — | `gbraid` (iOS app-to-web) |
| `ln_wbraid` | string (`VARCHAR(255)`) | Leads, Potentials | Lead → Potential | — | `wbraid` (iOS web-to-app) |
| `ln_last_gclid` | string (`VARCHAR(255)`) | Leads, Potentials | Lead → Potential | — | `last_gclid` (last-touch) |
| `ln_fbclid` | string (`VARCHAR(255)`) | Leads, Potentials | Lead → Potential | — | `fbclid` |
| `ln_msclkid` | string (`VARCHAR(255)`) | Leads, Potentials | Lead → Potential | — | `msclkid` |
| `ln_yclid` | string (`VARCHAR(255)`) | Leads, Potentials | Lead → Potential | — | `yclid` |
| `ln_ttclid` | string (`VARCHAR(255)`) | Leads, Potentials | Lead → Potential | — | `ttclid` |
| `ln_ga_client_id` | string (`VARCHAR(100)`) | Leads, Potentials, **Contacts** | Lead → Potential + Contact | — | GA4 cookie `_ga` (формат `1234567890.1700000000`) |
| `ln_ga_session_id` | string (`VARCHAR(100)`) | Leads, Potentials | Lead → Potential | — | GA4 cookie `_ga_<CONTAINER>` (числовой session_id) |
| `ln_utm_source` | string (`VARCHAR(150)`) | Leads, Potentials, **Contacts** | Lead → Potential + Contact | — | `utm_source` (first-touch) |
| `ln_utm_medium` | string (`VARCHAR(150)`) | Leads, Potentials | Lead → Potential | — | `utm_medium` (first-touch) |
| `ln_utm_campaign` | string (`VARCHAR(255)`) | Leads, Potentials, **Contacts** | Lead → Potential + Contact | — | `utm_campaign` (first-touch) |
| `ln_utm_content` | string (`VARCHAR(255)`) | Leads, Potentials | Lead → Potential | — | `utm_content` (first-touch) |
| `ln_utm_term` | string (`VARCHAR(255)`) | Leads, Potentials | Lead → Potential | — | `utm_term` (first-touch) |
| `ln_last_utm_source` | string (`VARCHAR(150)`) | Leads, Potentials | Lead → Potential | — | `last_utm_source` |
| `ln_last_utm_medium` | string (`VARCHAR(150)`) | Leads, Potentials | Lead → Potential | — | `last_utm_medium` |
| `ln_last_utm_campaign` | string (`VARCHAR(255)`) | Leads, Potentials | Lead → Potential | — | `last_utm_campaign` |
| `ln_last_utm_content` | string (`VARCHAR(255)`) | Leads, Potentials | Lead → Potential | — | `last_utm_content` |
| `ln_last_utm_term` | string (`VARCHAR(255)`) | Leads, Potentials | Lead → Potential | — | `last_utm_term` |
| `ln_landing_page` | string (`VARCHAR(500)`) | Leads, Potentials | Lead → Potential | — | `landing_page` / `landing_url` |
| `ln_source_page` | string (`VARCHAR(500)`) | Leads, Potentials | Lead → Potential | — | `source_page` |
| `ln_source_article` | string (`VARCHAR(100)`) | Leads, Potentials | Lead → Potential | — | `source_article` (напр., `B02`, `B03`, `B04`) |
| `ln_source_topic` | string (`VARCHAR(150)`) | Leads, Potentials | Lead → Potential | — | `source_topic` (напр., `previous-marriage`) |
| `ln_cta_id` | string (`VARCHAR(100)`) | Leads, Potentials | Lead → Potential | — | `cta_id` (напр., `B0847`, `B0051`) |
| `ln_referrer` | string (`VARCHAR(500)`) | Leads, Potentials | Lead → Potential | — | `landing_referrer` / `referrer_page` |
| `ln_site_session_id` | string (`VARCHAR(100)`) | Leads, Potentials | Lead → Potential | Да (Leads, Potentials) | `session_id` |
| `ln_external_lead_id` | string (`VARCHAR(100)`) | Leads, Potentials | Lead → Potential | Да (Leads, Potentials) | UUID / ID заявки в БД сайта Laravel (ключ идемпотентности) |
| `ln_consent_analytics` | boolean (`0` / `1`) | Leads, Potentials, **Contacts** | Lead → Potential + Contact | — | Consent Mode v2 (`analytics_storage === 'granted'`) |
| `ln_consent_marketing` | boolean (`0` / `1`) | Leads, Potentials, **Contacts** | Lead → Potential + Contact | — | Consent Mode v2 (`ad_user_data === 'granted'` и `ad_storage === 'granted'`) |

### 3.3. Блок `LBL_LN_CALLTRACKING_INFO` — Универсальный коллтрекинг

| API-имя поля | Тип / БД-колонка | Допустимые значения | Модули | Маппинг конвертации | Индекс БД |
|---|---|---|---|---|---|
| `ln_call_provider` | string (`VARCHAR(100)`) | Произвольное имя провайдера (напр. `CallRail`, `Ringostat`, `Zadarma`, `Matelso`) | Leads, Potentials | Lead → Potential | — |
| `ln_call_id` | string (`VARCHAR(150)`) | Уникальный ID звонка у провайдера | Leads, Potentials | Lead → Potential | Да (Leads, Potentials) |
| `ln_tracking_number` | string (`VARCHAR(50)`) | Подменный номер (E.164) | Leads, Potentials | Lead → Potential | — |
| `ln_caller_number` | string (`VARCHAR(50)`) | Номер звонящего (E.164) | Leads, Potentials | Lead → Potential | — |
| `ln_call_status` | picklist (`VARCHAR(50)`) | `Answered`, `Missed`, `Voicemail`, `Busy`, `Failed` | Leads, Potentials | Lead → Potential | — |
| `ln_call_duration` | integer (`INT(11)`) | Длительность в секундах | Leads, Potentials | Lead → Potential | — |
| `ln_call_started_at` | string (`VARCHAR(40)`) | ISO-8601 UTC (напр., `2026-12-07T14:35:00Z`) | Leads, Potentials | Lead → Potential | — |
| `ln_call_recording_url` | url (`VARCHAR(500)`) | HTTPS-ссылка на запись звонка | Leads, Potentials | Lead → Potential | — |

### 3.4. Блок `LBL_LN_CONVERSION_SYNC` — Статус отправки офлайн-конверсий (служебный)

Заполняется автоматически обработчиком `ConversionEventHandler` и CLI-диспатчером `scripts/dispatch-conversions.php`. Внешним системам передавать эти поля **не нужно**.

| API-имя поля | Тип / БД-колонка | Допустимые значения | Модули |
|---|---|---|---|
| `ln_gads_conv_status` | picklist (`VARCHAR(50)`) | `Not Eligible`, `Pending`, `Sent`, `Failed`, `Skipped` | Leads, Potentials |
| `ln_gads_conv_sent_at` | string (`VARCHAR(40)`) | ISO-8601 UTC | Leads, Potentials |
| `ln_ga4_conv_status` | picklist (`VARCHAR(50)`) | `Not Eligible`, `Pending`, `Sent`, `Failed`, `Skipped` | Leads, Potentials |
| `ln_ga4_conv_sent_at` | string (`VARCHAR(40)`) | ISO-8601 UTC | Leads, Potentials |

---

## 4. Примеры JSON-payload и дедупликация

> **Обязательные поля Vtiger `Leads`:** `lastname` (обязательно; если клиент не указал имя в F04/F05/F06 или при звонке, передавайте понятный fallback, например `"Website Inquiry #1042"` или номер телефона) и `assigned_user_id` (`"19x<USER_ID>"`).
>
> **Контактные поля:** для корректного хеширования в Enhanced Conversions for Leads передавайте телефоны в формате **E.164** (`+491701234567`, `+972501234567`, `+995599123456`).

### 4.1. Дедупликация перед созданием (`query`)

Перед вызовом `create` Laravel-job или webhook коллтрекинга обязан проверить, не был ли уже создан лид с тем же `ln_external_lead_id` или `ln_call_id` (защита от повторной доставки вебхуков и ретраев очереди).

**Проверка заявки сайта:**

```http
GET /webservice.php?operation=query&sessionName=<SESSION_NAME>&query=SELECT%20id%2C%20leadstatus%2C%20ln_external_lead_id%20FROM%20Leads%20WHERE%20ln_external_lead_id%20%3D%20'site_20261207_000142'%3B
```

**Проверка звонка коллтрекинга:**

```http
GET /webservice.php?operation=query&sessionName=<SESSION_NAME>&query=SELECT%20id%2C%20ln_call_id%2C%20ln_call_status%20FROM%20Leads%20WHERE%20ln_call_id%20%3D%20'call_prov_987654321'%3B
```

Если `result` не пуст:
- для формы сайта — вернуть существующий `id` без повторного создания;
- для коллтрекинга — обновить существующий лид (`revise` / `update`), например когда пришло финальное событие завершения звонка с `ln_call_duration` и `ln_call_recording_url`.

---

### 4.2. Пример: форма `F01` (Персональный план для пары)

`POST /webservice.php` с параметрами:
- `operation=create`
- `sessionName=<SESSION_NAME>`
- `elementType=Leads`
- `element=<JSON ниже>`

```json
{
  "firstname": "Anna",
  "lastname": "Keller",
  "email": "anna.keller@example.com",
  "mobile": "+491701234567",
  "leadsource": "Google Ads",
  "leadstatus": "Not Contacted",
  "assigned_user_id": "19x1",
  "description": "F01 Personal Plan inquiry. Previous marriage: partner 1 = yes (divorce decree apostilled).",
  "ln_city": "Tbilisi",
  "ln_package": "Classic for Two",
  "ln_desired_date": "2027-06-15",
  "ln_desired_date_note": "June 2027 (flexible +/- 5 days)",
  "ln_partner1_citizenship": "Israel",
  "ln_partner2_citizenship": "Germany",
  "ln_legalization_country": "Israel",
  "ln_contact_channel": "WhatsApp",
  "ln_site_language": "ru",
  "ln_form_id": "F01",
  "ln_inquiry_topics": "[\"personal-plan\"]",
  "ln_gclid": "example_gclid_first_touch_001",
  "ln_gbraid": "",
  "ln_wbraid": "",
  "ln_last_gclid": "example_gclid_first_touch_001",
  "ln_ga_client_id": "1234567890.1796658000",
  "ln_ga_session_id": "1796658000",
  "ln_utm_source": "google",
  "ln_utm_medium": "cpc",
  "ln_utm_campaign": "georgia_marriage_il_ru",
  "ln_utm_content": "rsa_plan_v1",
  "ln_utm_term": "брак в грузии для израильтян",
  "ln_last_utm_source": "google",
  "ln_last_utm_medium": "cpc",
  "ln_last_utm_campaign": "georgia_marriage_il_ru",
  "ln_last_utm_content": "rsa_plan_v1",
  "ln_last_utm_term": "брак в грузии для израильтян",
  "ln_landing_page": "/ru/",
  "ln_source_page": "/ru/documents.html",
  "ln_source_article": "",
  "ln_source_topic": "personal-plan",
  "ln_cta_id": "B0847",
  "ln_referrer": "https://www.google.com/",
  "ln_site_session_id": "a7f2c1e0-9b34-4d12-8e1a-123456789abc",
  "ln_external_lead_id": "site_20261207_000142",
  "ln_consent_analytics": "1",
  "ln_consent_marketing": "1"
}
```

---

### 4.3. Пример: форма `F02` (Проверка документов со статьи блога B02)

```json
{
  "firstname": "David",
  "lastname": "Cohen",
  "mobile": "+972501234567",
  "leadsource": "Organic Search",
  "leadstatus": "Not Contacted",
  "assigned_user_id": "19x1",
  "description": "Вопрос по документам о завершении предыдущего брака (есть копия решения суда из Германии).",
  "ln_city": "Undecided",
  "ln_contact_channel": "Telegram",
  "ln_site_language": "he",
  "ln_form_id": "F02",
  "ln_source_page": "/he/blog/02-previous-marriage.html",
  "ln_source_article": "B02",
  "ln_source_topic": "previous-marriage",
  "ln_cta_id": "B0051",
  "ln_landing_page": "/he/blog/02-previous-marriage.html",
  "ln_referrer": "https://www.google.co.il/",
  "ln_ga_client_id": "987654321.1796658120",
  "ln_ga_session_id": "1796658120",
  "ln_site_session_id": "b8c3d2f1-1a2b-4c3d-9e8f-abcdef123456",
  "ln_external_lead_id": "site_20261207_000143",
  "ln_consent_analytics": "1",
  "ln_consent_marketing": "0"
}
```

---

### 4.4. Пример: формы `F03`, `F04`, `F05`, `F06`

#### `F03` — Предварительный расчёт формата
```json
{
  "lastname": "Weber",
  "email": "m.weber@example.de",
  "leadsource": "Website Form",
  "leadstatus": "Not Contacted",
  "assigned_user_id": "19x1",
  "description": "Guests: 10, format: outdoor ceremony in Kakheti.",
  "ln_city": "Tbilisi",
  "ln_package": "Intimate Celebration",
  "ln_desired_date_note": "September 2027",
  "ln_contact_channel": "Email",
  "ln_site_language": "de",
  "ln_form_id": "F03",
  "ln_inquiry_topics": "[\"urgent-apostille\",\"drone-video\"]",
  "ln_source_page": "/de/documents.html?mode=estimate",
  "ln_external_lead_id": "site_20261207_000144",
  "ln_consent_analytics": "1",
  "ln_consent_marketing": "1"
}
```

#### `F04` — Обычный вопрос / `F05` — Короткая заявка
```json
{
  "lastname": "Website Inquiry #145",
  "mobile": "+995599123456",
  "leadsource": "Website Form",
  "leadstatus": "Not Contacted",
  "assigned_user_id": "19x1",
  "description": "How many days do we need to stay in Batumi for registration + apostille?",
  "ln_city": "Batumi",
  "ln_contact_channel": "WhatsApp",
  "ln_site_language": "en",
  "ln_form_id": "F05",
  "ln_source_page": "/en/",
  "ln_cta_id": "B1105",
  "ln_external_lead_id": "site_20261207_000145",
  "ln_consent_analytics": "1",
  "ln_consent_marketing": "0"
}
```

#### `F06` — Консультация по выбранным темам статей
```json
{
  "firstname": "Elena",
  "lastname": "Sokolova",
  "mobile": "+491761112233",
  "leadsource": "Google Ads",
  "leadstatus": "Not Contacted",
  "assigned_user_id": "19x1",
  "description": "Интересует полный бюджет и сроки легализации для Германии.",
  "ln_contact_channel": "WhatsApp",
  "ln_site_language": "ru",
  "ln_form_id": "F06",
  "ln_inquiry_topics": "[{\"id\":\"B02\",\"title\":\"Предыдущий брак\"},{\"id\":\"B10\",\"title\":\"Полный бюджет\"}]",
  "ln_source_page": "/ru/#additional-services",
  "ln_source_topic": "consultation-by-articles",
  "ln_gclid": "example_gclid_f06_002",
  "ln_ga_client_id": "555666777.1796658200",
  "ln_external_lead_id": "site_20261207_000146",
  "ln_consent_analytics": "1",
  "ln_consent_marketing": "1"
}
```

---

### 4.5. Пример: входящий звонок от провайдера коллтрекинга

```json
{
  "lastname": "Call +491709998877",
  "phone": "+491709998877",
  "leadsource": "Google Ads",
  "leadstatus": "Not Contacted",
  "assigned_user_id": "19x1",
  "description": "Incoming dynamic call tracking call (duration 214s).",
  "ln_contact_channel": "Phone",
  "ln_site_language": "de",
  "ln_form_id": "Call",
  "ln_gclid": "example_gclid_call_003",
  "ln_ga_client_id": "333444555.1796658300",
  "ln_ga_session_id": "1796658300",
  "ln_utm_source": "google",
  "ln_utm_medium": "cpc",
  "ln_utm_campaign": "heiraten_georgien_de",
  "ln_landing_page": "/de/tbilisi",
  "ln_site_session_id": "c9d4e3f2-5a6b-4c7d-8e9f-001122334455",
  "ln_call_provider": "Matelso",
  "ln_call_id": "call_prov_987654321",
  "ln_tracking_number": "+494012345601",
  "ln_caller_number": "+491709998877",
  "ln_call_status": "Answered",
  "ln_call_duration": "214",
  "ln_call_started_at": "2026-12-07T14:35:00Z",
  "ln_call_recording_url": "https://recordings.provider.example/calls/987654321",
  "ln_consent_analytics": "1",
  "ln_consent_marketing": "1"
}
```

---

### 4.6. Конвертация Лида в Контакт и Сделку (`convertlead`)

При вызове `convertlead` (или конвертации в UI Vtiger) все 53 поля `ln_*` автоматически копируются из `Leads` в `Potentials`, а 8 ключевых полей (`ln_contact_channel`, `ln_site_language`, `ln_gclid`, `ln_ga_client_id`, `ln_utm_source`, `ln_utm_campaign`, `ln_consent_analytics`, `ln_consent_marketing`) — также в `Contacts`.

```json
{
  "leadId": "10x42",
  "assignedTo": "19x1",
  "transferRelatedRecordsTo": "Contacts",
  "entities": {
    "Accounts": { "create": false, "name": "Accounts" },
    "Contacts": {
      "create": true,
      "name": "Contacts",
      "firstname": "Anna",
      "lastname": "Keller",
      "email": "anna.keller@example.com"
    },
    "Potentials": {
      "create": true,
      "name": "Potentials",
      "potentialname": "Anna Keller — Tbilisi Classic for Two",
      "closingdate": "2027-06-15",
      "sales_stage": "Qualification",
      "amount": "1450"
    }
  }
}
```

---

## 5. Архитектура обратной отправки офлайн-конверсий

### 5.1. Таблица `ln_conversion_outbox`

Создана Phinx-миграцией `20261207172000_create_conversion_outbox_and_event_handler.php`.

Ключевые особенности:
- **Строгая идемпотентность:** уникальный индекс `UNIQUE (provider, conversion_type, entity_type, entity_id)` гарантирует, что повторные сохранения Лида/Сделки никогда не создадут дубликатов конверсий.
- **Провайдеры (`provider`):** `google_ads`, `ga4`.
- **Типы конверсий (`conversion_type`):** `lead_qualified`, `lead_converted`, `deal_won`.
- **Статусы (`status`):** `pending`, `sent`, `failed`, `skipped`.
- **PII-хеширование:** `hashed_email` и `hashed_phone` хранятся в SHA-256 (64 hex-символа), нормализованные по спецификации Google Ads Enhanced Conversions for Leads (`PiiNormalizer`: lowercase + trim + удаление точек в локальной части `gmail.com`/`googlemail.com`, телефоны в E.164).

### 5.2. Обработчик событий (`ConversionEventHandler`)

Зарегистрирован в `vtiger_eventhandlers` на событие `vtiger.entity.aftersave` (зависит от `VTEntityDelta`, файл `custom/Analytics/ConversionEventHandler.php`):

1. **Лид (`Leads`)** перешёл в квалифицированный статус (задаётся в `.env` через `ANALYTICS_QUALIFIED_LEAD_STATUSES`, по умолчанию `Qualified`) → постановка в очередь `lead_qualified` (для `google_ads` и `ga4`).
2. **Сделка (`Potentials`)** создана при конвертации Лида (`isconvertedfromlead = 1` и новая запись) → постановка в очередь `lead_converted`.
3. **Сделка (`Potentials`)** переведена в стадию `Closed Won` → постановка в очередь `deal_won` с фактической суммой `amount` и валютой `EUR` (email/телефон для Enhanced Conversions подтягиваются из связанного `Contacts`).

**GDPR и безопасность:**
- При `ANALYTICS_REQUIRE_CONSENT=true` (по умолчанию):
  - `google_ads` требует `ln_consent_marketing = 1`, иначе запись создаётся со статусом `skipped`, а на карточке выставляется `ln_gads_conv_status = Skipped`;
  - `ga4` требует `ln_consent_analytics = 1`, иначе запись создаётся со статусом `skipped`, а на карточке выставляется `ln_ga4_conv_status = Skipped`.
- Если на записи отсутствуют идентификаторы (`gclid`/`gbraid`/`wbraid`/валидный email/E.164 телефон для Google Ads; `ga_client_id` для GA4), поле статуса выставляется в `Not Eligible`.
- Служебные поля `ln_gads_conv_status` / `ln_ga4_conv_status` обновляются прямым параметризованным `UPDATE` по `vtiger_leadscf` / `vtiger_potentialscf` (исключает рекурсивные циклы `aftersave`).
- Любые исключения внутри обработчика перехватываются и пишутся в `logs/analytics_conversions.log` — сохранение Лида или Сделки в CRM никогда не прерывается.

### 5.3. Диспатчер и адаптеры

- `custom/Analytics/ConversionSenderInterface.php` — единый контракт отправителя.
- `custom/Analytics/Ga4MeasurementProtocolSender.php` — готовый адаптер GA4 Measurement Protocol v2 (`crm_lead_qualified`, `crm_lead_converted`, `crm_deal_won`).
- `custom/Analytics/GoogleAdsOfflineConversionSender.php` — адаптер Google Ads API `v18` `uploadClickConversions` + Enhanced Conversions for Leads + Consent Mode v2 (формирует валидный payload; OAuth2 HTTP-транспорт помечен `TODO(google-ads-oauth2)` до подключения аккаунта Google Ads).
- `scripts/dispatch-conversions.php` — CLI-скрипт отправки (`--dry-run`, `--limit=N`, `--provider=google_ads|ga4`).

---

## 6. Пошаговая инструкция: как позже включить реальную отправку конверсий

### Шаг 1. Проверить очередь в режиме `--dry-run`

```bash
php scripts/dispatch-conversions.php --dry-run --limit=50
```

Убедитесь, что для квалифицированных лидов и выигранных сделок формируются корректные JSON-payload для Google Ads и GA4 (проверьте `gclid`, `userIdentifiers`, `client_id`, `value`, `currency`).

### Шаг 2. Включить отправку в GA4 (Measurement Protocol v2)

1. В Google Analytics 4: *Admin → Data Streams → Web stream → Measurement Protocol API secrets → Create*.
2. В GA4 отметить события `crm_lead_qualified`, `crm_lead_converted`, `crm_deal_won` как **Key Events** (конверсии).
3. Прописать в `.env` (на сервере, не в Git!):
   ```dotenv
   GA4_MEASUREMENT_ID=G-XXXXXXXXXX
   GA4_API_SECRET=<SECRET_FROM_GA4>
   ANALYTICS_CONVERSION_EXPORT_ENABLED=true
   ANALYTICS_DRY_RUN=false
   ```
4. Проверить отправку для GA4:
   ```bash
   php scripts/dispatch-conversions.php --provider=ga4 --limit=10
   ```
5. Проверить в GA4 *Realtime* / *DebugView* и в карточке CRM (`ln_ga4_conv_status = Sent`).

### Шаг 3. Включить отправку в Google Ads (Offline Conversion Import + Enhanced Conversions for Leads)

1. В Google Ads создать 2 Conversion Actions (тип *Import → CRMs, files, or other data sources → Track conversions from clicks* + включить *Enhanced conversions for leads*):
   - для квалифицированного лида (`GOOGLE_ADS_CONVERSION_ACTION_LEAD`);
   - для выигранной сделки (`GOOGLE_ADS_CONVERSION_ACTION_DEAL`, с динамической ценностью в EUR).
2. Получить **Developer Token** в Google Ads API Center и OAuth2-учётные данные (Desktop/Web client + `refresh_token` со scope `https://www.googleapis.com/auth/adwords`).
3. Заполнить в `.env`:
   ```dotenv
   GOOGLE_ADS_CUSTOMER_ID=123-456-7890
   GOOGLE_ADS_CONVERSION_ACTION_LEAD=<ACTION_ID_LEAD>
   GOOGLE_ADS_CONVERSION_ACTION_DEAL=<ACTION_ID_DEAL>
   GOOGLE_ADS_DEVELOPER_TOKEN=<DEV_TOKEN>
   GOOGLE_ADS_CLIENT_ID=<OAUTH_CLIENT_ID>
   GOOGLE_ADS_CLIENT_SECRET=<OAUTH_CLIENT_SECRET>
   GOOGLE_ADS_REFRESH_TOKEN=<OAUTH_REFRESH_TOKEN>
   ```
4. Реализовать OAuth2 HTTP-транспорт в помеченном блоке `TODO(google-ads-oauth2)` в `custom/Analytics/GoogleAdsOfflineConversionSender.php` и протестировать с `validateOnly: true`, затем переключить в боевой режим.

### Шаг 4. Поставить диспатчер в системный cron на production

Пример `/etc/cron.d/ladyneli-conversions` (запуск каждые 15 минут от `www-data`):

```cron
*/15 * * * * www-data cd /var/www/ladyneli && php8.5 scripts/dispatch-conversions.php --limit=100 >> /var/www/ladyneli/logs/analytics_conversions.log 2>&1
```

---

## 7. Синхронизация каталога и FAQ (`Products`, `Services`, `Faq`)

Сайт Lady Neli LLC (`ladyneli-web`) периодически (асинхронно, каждые 15 минут через `crm:sync-catalog` и по кнопке в Filament) забирает из CRM актуальные тарифы, активность, порядок сортировки и опубликованные FAQ, кэшируя их в локальной БД Laravel. Публичные страницы **не делают** синхронных запросов к `webservice.php`.

> **Критическая особенность Vtiger 8.4 (`discontinued`):**
> В модулях `Products` и `Services` колонка `discontinued` соответствует чекбоксу *Product Active* / *Service Active*: значение `'1'` означает **активную** позицию, `'0'` — отключённую. В VTQL-запросах для витрины сайта всегда фильтруйте `discontinued = '1' AND ln_publish_web = '1'`.

Все поля и категории созданы Phinx-миграцией `db/migrations/20261208170000_add_website_catalog_and_faq_fields.php`, а стартовые данные по Брендбуку v2.0 — идемпотентной миграцией `db/migrations/20261208171000_seed_website_catalog_and_faq_data.php`. Базовая валюта всех цен — **EUR** (`currency_id = 1`).

### 7.1. Модуль `Products` (Основные свадебные пакеты)

- **Категория (`productcategory`):** добавлено значение `Wedding Package` (существующие сохранены).
- **Блок:** `LBL_LN_WEBSITE_CATALOG` (таблица `vtiger_productcf`).

| API-имя поля | Тип / БД-колонка | Допустимые значения / формат | Индекс БД | Назначение |
|---|---|---|---|---|
| `ln_web_code` | string (`VARCHAR(64)`) | Стабильный код (`PKG-*`) | Да (`idx_productcf_ln_web_code`) | Ключ связки с таблицей `packages.crm_code` и 7-язычными переводами на сайте |
| `ln_publish_web` | boolean (`VARCHAR(3)`) | `'0'` / `'1'` | Да (`idx_productcf_ln_publish_web`) | Публиковать ли пакет на сайте |
| `ln_city` | picklist (`VARCHAR(100)`) | `Tbilisi`, `Batumi`, `Kutaisi`, `All` (общий справочник `vtiger_ln_city`) | — | Город оказания услуги |
| `ln_package_tier` | picklist (`VARCHAR(100)`) | `Legal Minimum`, `Classic for Two`, `Intimate Celebration`, `Premium Turnkey`, `Custom` | — | Уровень пакета |
| `ln_price_is_from` | boolean (`VARCHAR(3)`) | `'0'` / `'1'` | — | `'1'` — отображать как «от X €», `'0'` — фиксированная цена |
| `ln_weekend_price` | currency (`DECIMAL(12,2)`) | Опциональная цена в EUR (может быть `""`/пусто) | — | Доплата/тариф выходного дня |
| `ln_processing_days` | string (`VARCHAR(100)`) | Напр., `1-4 business days`, `8 business days` | — | Ориентировочный срок оформления |
| `ln_sort_order` | integer (`INT(11)`) | Целое число (по умолчанию `0`) | — | Порядок сортировки на витрине |

#### Утверждённые коды пакетов (`ln_web_code`, Брендбук v2.0, EUR)

| `ln_web_code` | Город (`ln_city`) | Уровень (`ln_package_tier`) | Цена (`unit_price`, EUR) | `ln_price_is_from` | Название в CRM |
|---|---|---|---|---|---|
| `PKG-TBILISI-MIN` | `Tbilisi` | `Legal Minimum` | `800.00` | `0` | Юридический минимум |
| `PKG-TBILISI-CLASSIC` | `Tbilisi` | `Classic for Two` | `1450.00` | `0` | Классика для двоих |
| `PKG-TBILISI-INTIMATE` | `Tbilisi` | `Intimate Celebration` | `2800.00` | `0` | Торжество в кругу близких |
| `PKG-TBILISI-PREMIUM` | `Tbilisi` | `Premium Turnkey` | `4900.00` | `1` | Премиум под ключ |
| `PKG-BATUMI-MIN` | `Batumi` | `Legal Minimum` | `900.00` | `0` | Юридический минимум — Батуми |
| `PKG-BATUMI-CLASSIC` | `Batumi` | `Classic for Two` | `1550.00` | `0` | Классика для двоих — Батуми |
| `PKG-BATUMI-COAST` | `Batumi` | `Intimate Celebration` | `2800.00` | `0` | Церемония у моря — Батуми |
| `PKG-KUTAISI-MIN` | `Kutaisi` | `Legal Minimum` | `850.00` | `0` | Юридический минимум — Кутаиси |
| `PKG-KUTAISI-CLASSIC` | `Kutaisi` | `Classic for Two` | `1450.00` | `0` | Классика для двоих — Кутаиси |

### 7.2. Модуль `Services` (Дополнительные услуги)

- **Категории (`servicecategory`):** добавлены `Legalization`, `Logistics`, `Style & Beauty`, `Photo & Video`, `Ceremony`, `Documents`.
- **Блок:** `LBL_LN_WEBSITE_CATALOG` (таблица `vtiger_servicecf`).

| API-имя поля | Тип / БД-колонка | Допустимые значения / формат | Индекс БД | Назначение |
|---|---|---|---|---|
| `ln_web_code` | string (`VARCHAR(64)`) | Стабильный код (`ADDON-*`) | Да (`idx_servicecf_ln_web_code`) | Ключ связки с `addon_services.crm_code` на сайте |
| `ln_publish_web` | boolean (`VARCHAR(3)`) | `'0'` / `'1'` | Да (`idx_servicecf_ln_publish_web`) | Публиковать ли услугу на сайте |
| `ln_city` | picklist (`VARCHAR(100)`) | `All`, `Tbilisi`, `Batumi`, `Kutaisi` | — | Область действия по городам |
| `ln_price_is_from` | boolean (`VARCHAR(3)`) | `'0'` / `'1'` | — | `'1'` — «от X €», `'0'` — фиксированная цена |
| `ln_price_unit` | picklist (`VARCHAR(50)`) | `per_order`, `per_couple`, `per_hour`, `per_document`, `per_route`, `on_request` | — | Единица тарификации |
| `ln_sort_order` | integer (`INT(11)`) | Целое число (по умолчанию `0`) | — | Порядок сортировки на витрине |

#### Утверждённые коды допуслуг (`ln_web_code`, Брендбук v2.0, EUR)

| `ln_web_code` | Категория (`servicecategory`) | Город (`ln_city`) | Цена (`unit_price`, EUR) | `ln_price_is_from` | `ln_price_unit` | Название в CRM |
|---|---|---|---|---|---|---|
| `ADDON-URGENT-APOSTILLE` | `Legalization` | `All` | `150.00` | `0` | `per_document` | Срочный апостиль (1 рабочий день) |
| `ADDON-SECOND-CERTIFICATE` | `Legalization` | `All` | `120.00` | `0` | `per_document` | Второй экземпляр свидетельства с апостилем |
| `ADDON-CONSULAR-LEGALIZATION` | `Legalization` | `All` | `250.00` | `0` | `per_document` | Консульская легализация |
| `ADDON-TBILISI-AIRPORT-TRANSFER` | `Logistics` | `Tbilisi` | `50.00` | `0` | `per_route` | Встреча в аэропорту Тбилиси |
| `ADDON-INTERCITY-TRANSFER` | `Logistics` | `All` | `180.00` | `0` | `per_route` | Индивидуальный трансфер Тбилиси — Батуми / Казбеги / Кахетия |
| `ADDON-BRIDAL-MAKEUP-HAIR` | `Style & Beauty` | `All` | `220.00` | `0` | `per_order` | Макияж и причёска невесты с выездом |
| `ADDON-EXTRA-PHOTO-HOUR` | `Photo & Video` | `All` | `100.00` | `0` | `per_hour` | Дополнительный час свадебной фотосъёмки |
| `ADDON-DRONE-VIDEO` | `Photo & Video` | `All` | `200.00` | `0` | `per_order` | Аэросъёмка с квадрокоптера (дрон) |
| `ADDON-FLORAL-ARCH` | `Ceremony` | `All` | `400.00` | `1` | `per_order` | Арка из живых сезонных цветов |
| `ADDON-CEREMONY-MASTER` | `Ceremony` | `All` | `180.00` | `0` | `per_order` | Услуги церемониймейстера |

### 7.3. Модуль `Faq` (Частые вопросы для сайта)

- **Категории (`faqcategories`):** добавлены `Documents`, `Pricing & Payment`, `Timeline & Travel`, `Legalization`, `Ceremony` (существующая `General` сохранена).
- **Статус (`faqstatus`):** для сайта используются только записи со статусом `Published`.
- **Блок:** `LBL_LN_WEBSITE_FAQ` (таблица `vtiger_faqcf`).

| API-имя поля | Тип / БД-колонка | Допустимые значения / формат | Индекс БД | Назначение |
|---|---|---|---|---|
| `ln_web_code` | string (`VARCHAR(64)`) | Стабильный код (`FAQ-*`) | Да (`idx_faqcf_ln_web_code`, `idx_faqcf_ln_web_code_lang`) | Ключ связки с `faqs.crm_code` (уникален в паре с `ln_language`) |
| `ln_publish_web` | boolean (`VARCHAR(3)`) | `'0'` / `'1'` | Да (`idx_faqcf_ln_publish_web`) | Публиковать ли вопрос на сайте |
| `ln_language` | picklist (`VARCHAR(20)`) | `ru`, `en`, `de`, `tr`, `ka`, `he`, `ar` | Составной (`ln_web_code`, `ln_language`) | Язык текста вопроса и ответа |
| `ln_sort_order` | integer (`INT(11)`) | Целое число (по умолчанию `0`) | — | Порядок отображения |

#### Утверждённые стартовые коды FAQ (`ln_web_code`, `ln_language = ru`, `faqstatus = Published`)

| `ln_web_code` | Категория (`faqcategories`) | `ln_sort_order` | Вопрос |
|---|---|---|---|
| `FAQ-COST` | `Pricing & Payment` | `10` | Сколько стоит регистрация брака в Грузии? |
| `FAQ-TIMING` | `Timeline & Travel` | `20` | Как быстро можно организовать регистрацию брака в Грузии? |
| `FAQ-BUDGET` | `Pricing & Payment` | `30` | Возможна ли официальная регистрация брака с небольшим бюджетом? |
| `FAQ-LEGALIZATION` | `Legalization` | `40` | Нужна ли легализация свидетельства о браке из Грузии? |
| `FAQ-AFTER-REGISTRATION` | `Documents` | `50` | Как проходит оформление документов после бракосочетания? |
| `FAQ-DELIVERY` | `Documents` | `60` | Можно ли получить свидетельство о браке по почте? |

### 7.4. Примеры VTQL-запросов (`operation=query`)

> **Примечание по пагинации VTQL:** Vtiger возвращает максимум 100 записей за один `query`. Для обхода используйте `LIMIT <offset>, 100;` (например, `LIMIT 0, 100;`). Для всех запросов обязательна точка с запятой `;` в конце.

**Получить все активные свадебные пакеты для сайта:**

```sql
SELECT id, productname, productcategory, unit_price, discontinued, description,
       ln_web_code, ln_publish_web, ln_city, ln_package_tier,
       ln_price_is_from, ln_weekend_price, ln_processing_days, ln_sort_order
FROM Products
WHERE ln_publish_web = '1' AND discontinued = '1'
LIMIT 0, 100;
```

**Получить все активные дополнительные услуги для сайта:**

```sql
SELECT id, servicename, servicecategory, unit_price, discontinued, description,
       ln_web_code, ln_publish_web, ln_city, ln_price_is_from, ln_price_unit, ln_sort_order
FROM Services
WHERE ln_publish_web = '1' AND discontinued = '1'
LIMIT 0, 100;
```

**Получить все опубликованные FAQ для сайта (все языки или конкретный язык):**

```sql
SELECT id, question, faq_answer, faqcategories, faqstatus,
       ln_web_code, ln_publish_web, ln_language, ln_sort_order
FROM Faq
WHERE ln_publish_web = '1' AND faqstatus = 'Published'
LIMIT 0, 100;
```

```sql
SELECT id, question, faq_answer, faqcategories, faqstatus,
       ln_web_code, ln_publish_web, ln_language, ln_sort_order
FROM Faq
WHERE ln_publish_web = '1' AND faqstatus = 'Published' AND ln_language = 'ru'
LIMIT 0, 100;
```
