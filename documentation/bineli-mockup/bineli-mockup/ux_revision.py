"""Second-pass UX, forms, editorial plans and control registry for BINELI.

This module is invoked by build_site.py after the base pages are generated.
The review brief's editorial data lives in editorial-plans.json so future builds
do not depend on the original attachment in Downloads.
"""

from __future__ import annotations

import csv
import html
import json
import posixpath
import re
from html.parser import HTMLParser
from pathlib import Path
from urllib.parse import parse_qs, urlencode, urlsplit, urlunsplit


CITY_NAMES = {"tbilisi": "Тбилиси", "kutaisi": "Кутаиси", "batumi": "Батуми"}
PACKAGE_NAMES = {
    "registration": "Регистрация и документы",
    "ceremony": "Регистрация и церемония",
    "wedding-day": "Свадебный день",
}
CHANNELS = [
    ("whatsapp", "WhatsApp"),
    ("telegram", "Telegram"),
    ("email", "Электронная почта"),
    ("phone", "Телефон"),
]
FORM_META = {
    "F01": {"name": "Список и план", "steps": 16, "required": 2, "optional": 13, "conditional": 2, "time": "до 16 экранов · оценка зависит от ответов"},
    "F02": {"name": "Предварительная проверка", "steps": 1, "required": 3, "optional": 1, "conditional": 0, "time": "около минуты · UX-оценка"},
    "F03": {"name": "Предварительный расчёт", "steps": 2, "required": 2, "optional": 5, "conditional": 0, "time": "1–2 минуты · UX-оценка"},
    "F04": {"name": "Обычный вопрос", "steps": 1, "required": 3, "optional": 1, "conditional": 0, "time": "один экран"},
    "F05": {"name": "Короткая заявка на главной", "steps": 1, "required": 2, "optional": 2, "conditional": 0, "time": "один короткий экран"},
    "F06": {"name": "Консультация по выбранным темам статей", "steps": 1, "required": 2, "optional": 2, "conditional": 0, "time": "один экран"},
}
F02_ARTICLE_CONTEXT = {
    "B02": {
        "topic": "previous-marriage",
        "page": "blog/02-previous-marriage.html",
        "title": "Повторный брак в Грузии: что уточнить по предыдущему браку",
        "topic_label": "Документы по предыдущему браку",
        "question": "Документы по предыдущему браку",
    },
    "B03": {
        "topic": "missing-original",
        "page": "blog/03-missing-original.html",
        "title": "Нет оригинала документа: с чего начать подготовку к браку",
        "topic_label": "Недостающий оригинал документа",
        "question": "Оригинал документа отсутствует; хочу обсудить, какие копии или сведения сохранились.",
    },
    "B04": {
        "topic": "name-differences",
        "page": "blog/04-name-differences.html",
        "title": "Разные фамилии и написание имени в документах: что проверить",
        "topic_label": "Расхождения в имени или фамилии",
        "question": "Есть расхождение в имени или фамилии между документами.",
    },
}


def rel_href(current: str, target: str) -> str:
    """Convert a root-relative brief path to a local relative href."""
    parsed = urlsplit(target)
    path = posixpath.relpath(parsed.path, posixpath.dirname(current) or ".")
    return urlunsplit(("", "", path, parsed.query, parsed.fragment))


def local_crumbs(path: str, title: str, parent: tuple[str, str] | None = None) -> str:
    parent = parent or ("Главная", "index.html")
    bits = [f'<a href="{rel_href(path, "index.html")}">Главная</a>']
    if parent[1] != "index.html":
        bits.extend(["<span aria-hidden=\"true\">/</span>", f'<a href="{rel_href(path, parent[1])}">{html.escape(parent[0])}</a>'])
    bits.extend(["<span aria-hidden=\"true\">/</span>", f'<span aria-current="page">{html.escape(title)}</span>'])
    return '<nav class="crumbs shell" aria-label="Хлебные крошки">' + "".join(bits) + "</nav>"


def field(label: str, name: str, control: str, *, required: bool = False, hint: str = "", classes: str = "", aria: str = "") -> str:
    req = ' required aria-required="true"' if required else ""
    req_label = '<span class="required-mark" aria-hidden="true">*</span>' if required else '<span class="optional-mark">Необязательно</span>'
    described = f' aria-describedby="{aria}"' if aria else ""
    hint_html = f'<small class="field-hint" id="{aria}">{hint}</small>' if hint and aria else (f'<small class="field-hint">{hint}</small>' if hint else "")
    control = re.sub(r"<(input|select|textarea)\b", lambda match: match.group(0) + f' aria-label="{html.escape(label, quote=True)}"' + req + described, control, count=1)
    return f'<label class="form-field {classes}"><span>{html.escape(label)} {req_label}</span>{control}{hint_html}</label>'


def input_field(label: str, name: str, *, required: bool = False, placeholder: str = "", hint: str = "", kind: str = "text", classes: str = "") -> str:
    control = f'<input type="{kind}" name="{name}" autocomplete="off" placeholder="{html.escape(placeholder, quote=True)}">'
    return field(label, name, control, required=required, hint=hint, classes=classes, aria=f"hint-{name}" if hint else "")


def select_field(label: str, name: str, options: list[tuple[str, str]], *, required: bool = False, classes: str = "", hint: str = "", placeholder: str = "Выберите вариант") -> str:
    items = [f'<option value="">{html.escape(placeholder)}</option>']
    items.extend(f'<option value="{html.escape(value, quote=True)}">{html.escape(title)}</option>' for value, title in options)
    return field(label, name, f'<select name="{name}">' + "".join(items) + "</select>", required=required, classes=classes, hint=hint, aria=f"hint-{name}" if hint else "")


def textarea_field(label: str, name: str, *, required: bool = False, placeholder: str = "", rows: int = 4, classes: str = "", hint: str = "") -> str:
    control = f'<textarea name="{name}" rows="{rows}" placeholder="{html.escape(placeholder, quote=True)}"></textarea>'
    return field(label, name, control, required=required, classes=classes, hint=hint, aria=f"hint-{name}" if hint else "")


def channel_options() -> list[tuple[str, str]]:
    return CHANNELS[:]


def contact_field(instance: str) -> str:
    control = '<input type="text" name="contact" autocomplete="off" placeholder="Выберите канал — подскажем формат">'
    return field("Контакт для ответа", "contact", control, required=True, hint="Укажите только один контакт для выбранного канала.", classes="contact-field", aria=f"hint-{instance}-contact")


def demo_note(extra: str = "") -> str:
    suffix = f" {html.escape(extra)}" if extra else ""
    return f'<p class="demo-note"><b>Демонстрация: данные не отправлены.</b>{suffix} Поля формы остаются только в открытой вкладке и не сохраняются.</p>'


def form_progress(form_id: str, labels: list[str]) -> str:
    if len(labels) <= 1:
        return f'<p class="form-count">Один экран · {len(labels)} этап</p>'
    return '<ol class="form-progress" aria-label="Этапы формы">' + "".join(
        f'<li data-progress-step="{i}" class="{"is-current" if i == 0 else ""}"><span>{i + 1:02}</span><b>{html.escape(label)}</b></li>' for i, label in enumerate(labels)
    ) + '</ol><p class="step-status" aria-live="polite" data-step-status>Шаг 1 из ' + str(len(labels)) + "</p>"


def f01_form() -> str:
    i18n_path = Path(__file__).resolve().parent / "assets" / "data" / "intake-i18n.json"
    translations = json.loads(i18n_path.read_text(encoding="utf-8"))
    translation_blob = json.dumps(translations, ensure_ascii=False).replace("</script", "<\\/script")

    def choices(screen: str, person: str, question: str, field_name: str, values: list[tuple[str, str]]) -> str:
        display_names = {"p1": "партнёра 1", "p2": "партнёра 2", "couple": "пары", "contact": "пары"}
        question_names = {
            "citizenship": "гражданство", "residence": "страна проживания", "marriage": "предыдущий брак",
            "marriageEnd": "завершение предыдущего брака", "stay": "основание пребывания в Грузии",
            "channel": "канал ответа",
        }
        context = display_names.get(person, "пары")
        question_label = question_names.get(question, question)
        buttons = "".join(
            f'<span class="intake-answer-wrap"><button class="intake-answer" type="button" data-intake-choice="{field_name}" value="{value}" data-intake-copy="answers.{copy_key}" aria-label="{html.escape(translations["ru"]["answers"][copy_key], quote=True)}" data-action-purpose="Сохраняет ответ для вопроса «{question_label}» ({context}) и автоматически открывает следующий вопрос." aria-pressed="false"><span data-intake-copy="answers.{copy_key}">{html.escape(translations["ru"]["answers"][copy_key])}</span></button></span>'
            for value, copy_key in values
        )
        return f'''<section class="intake-screen" data-intake-screen="{screen}" data-intake-kind="choice" hidden>
<p class="intake-person" data-intake-person="{person}"></p><h3 tabindex="-1" data-intake-question="{question}"></h3><div class="intake-answers">{buttons}</div></section>'''

    screens = []
    for number in (1, 2):
        person = f"p{number}"
        screens.extend(
            choices(f"{question}{number}", person, question, f"{question}{number}", answers)
            for question, answers in (
                ("marriage", [("no", "no"), ("yes", "yes")]),
                ("marriageEnd", [("divorce", "divorce"), ("death", "death")]),
                ("stay", [("georgian", "georgian"), ("visaFree", "visaFree"), ("visa", "visa"), ("permit", "permit")]),
            )
        )
    from build_site import home_request_form

    application = home_request_form().replace(
        'id="home-request"', 'id="f01-application" lang="ru" dir="ltr"', 1
    )
    application = re.sub(r'<button class="home-request-close"[^>]*>.*?</button>', '', application, count=1)
    return f'''<section class="form-panel intake-panel" id="plan-form" data-form-mode="plan" aria-labelledby="f01-title">
<p class="eyebrow" data-intake-copy="ui.eyebrow">F01 · персональный список и план</p><h2 id="f01-title" data-intake-copy="ui.title">Получите список документов для регистрации в Грузии</h2>
<p class="form-result-copy" data-intake-copy="ui.intro">Поможем определить, какие документы подготовить для регистрации брака в Грузии.</p>
<form id="f01-form" data-form-id="F01" data-intake-form novalidate>
<script type="application/json" data-intake-i18n>{translation_blob}</script>
<div class="intake-progress-wrap"><div class="intake-progress" role="progressbar" aria-label="Продвижение по анкете" aria-valuemin="1" aria-valuemax="1" aria-valuenow="1"><span data-intake-progress-fill></span></div><p class="step-status" data-intake-progress-text aria-live="polite"></p></div>
{''.join(screens)}
<div class="form-controls intake-controls"><span class="intake-action-wrap"><button class="button button-outline" type="button" data-intake-back data-intake-copy="ui.back" data-action-purpose="Возвращает к предыдущему вопросу и сохраняет введённые ответы." hidden>Назад</button></span></div>
</form>{application}</section>'''


def f02_form() -> str:
    article_context_json = json.dumps(F02_ARTICLE_CONTEXT, ensure_ascii=False, separators=(",", ":"))
    return f'''<section class="form-panel" id="check-form" data-form-mode="check" aria-labelledby="f02-title">
<p class="eyebrow">F02 · предварительная проверка</p><h2 id="f02-title">Уточним, что проверить в ваших документах</h2>
<p class="form-result-copy">Расскажите, что уже есть и что вызывает сомнение. Специалист согласует материалы для проверки, её объём и следующий шаг.</p>
<div class="form-source-context" data-f02-source-context hidden><p><b>Тема обращения:</b> <span data-f02-source-topic></span></p><p><b>Источник:</b> <span data-f02-source-title></span></p><p>Мы уже подставили вопрос по этой теме — при желании его можно изменить.</p></div>
{form_progress("F02", ["Короткая заявка"])}<p class="form-facts">1 экран · 3 обязательных поля и 1 необязательное · без файлов · около минуты — UX-оценка, пока не проверенная.</p>
{demo_note()}
<script type="application/json" data-f02-article-context>{article_context_json}</script>
<form id="f02-form" data-form-id="F02" data-single-form novalidate>
<input type="hidden" name="source_page" value=""><input type="hidden" name="source_article" value=""><input type="hidden" name="source_topic" value="">
<div class="form-grid">
{textarea_field("Что требуется проверить?", "question", required=True, placeholder="Опишите вопрос без имён, паспортных номеров и сканов", rows=4, classes="span-2")}
{select_field("Канал ответа", "channel", channel_options(), required=True)}
{contact_field("f02")}
{textarea_field("Что уже есть и что вызывает сомнение?", "materials", placeholder="Документы не прикладывайте", rows=3, classes="span-2")}
</div><p class="form-error" role="alert" aria-live="polite" data-form-error></p><button class="button button-primary" type="submit" data-form-submit>Показать результат заявки</button>
<div class="demo-result" data-form-result role="status" aria-live="polite" hidden><b>Демонстрация: данные не отправлены.</b><p>В макете нет проверки документов. До реального разбора нужно согласовать объём, возможную стоимость и безопасный способ передачи материалов.</p></div></form></section>'''


def f03_form() -> str:
    cities = [(key, title) for key, title in CITY_NAMES.items()]
    packages = [(key, title) for key, title in PACKAGE_NAMES.items()]
    periods = [("flexible", "Гибкий период"), ("soon", "Ближайшее время"), ("month", "Есть примерный месяц"), ("later", "Позже")]
    guest_choices = [("two", "Только пара"), ("small", "До 10 гостей"), ("many", "Больше 10 гостей"), ("unknown", "Пока не знаем")]
    return f'''<section class="form-panel" id="estimate-form" data-form-mode="estimate" aria-labelledby="f03-title">
<p class="eyebrow">F03 · предварительный расчёт</p><h2 id="f03-title">Сравним сценарий по вашим вводным</h2>
<p class="form-result-copy">Вы увидите выбранные город и пакет до заполнения контакта и сможете их изменить. Результат — запрос предварительного расчёта, не окончательная стоимость. Вопросы о документах уточняются отдельно.</p>
<div class="selection-banner" data-selection-summary aria-live="polite"><span>Город и пакет ещё не выбраны.</span><button class="button button-quiet button-small" type="button" data-selection-reset>Сбросить выбор</button></div>
{form_progress("F03", ["Сценарий", "Куда ответить"])}<p class="form-facts">2 шага · 2 обязательных поля и 5 необязательных · 1–2 минуты — UX-оценка, пока не проверенная.</p>
{demo_note()}
<form id="f03-form" data-form-id="F03" data-wizard="F03" novalidate>
<fieldset class="wizard-step" data-step="0"><legend>Сценарий свадьбы</legend><p class="field-hint">Все поля на этом шаге можно пропустить. Выбор из предыдущей страницы подставлен явно и остаётся доступен для изменения.</p><div class="form-grid">
{select_field("Город", "city", cities, placeholder="Пока не выбрали")}
{select_field("Пакет", "package", packages, placeholder="Пока не выбрали")}
{select_field("Желаемый период", "period", periods, placeholder="Пока не выбрали")}
{select_field("Количество гостей", "guests", guest_choices, placeholder="Пока не выбрали")}
</div><p class="selection-reset-note">Изменение города или пакета здесь обновит только ваш выбор, не отправляя форму.</p></fieldset>
<fieldset class="wizard-step" data-step="1" hidden><legend>Куда ответить</legend><p class="field-hint">Достаточно одного канала и одного контакта.</p><div class="form-grid">
{select_field("Канал ответа", "channel", channel_options(), required=True)}
{contact_field("f03")}
{textarea_field("Пожелания к формату и дню", "wishes", placeholder="Необязательно", rows=3, classes="span-2")}
</div><section class="summary-card" aria-labelledby="f03-summary-title"><h3 id="f03-summary-title">Вы запросите предварительный расчёт</h3><p data-estimate-summary>Проверьте выбранные параметры; их можно изменить в первом шаге.</p><button class="button button-outline" type="button" data-edit-step="0">Изменить сценарий</button></section></fieldset>
<div class="form-controls"><button class="button button-outline" type="button" data-step-back hidden>Назад</button><span class="form-error" role="alert" aria-live="polite" data-form-error></span><button class="button button-outline" type="button" data-step-next>Далее</button><button class="button button-primary" type="submit" data-form-submit hidden>Показать результат заявки</button></div>
<div class="demo-result" data-form-result role="status" aria-live="polite" hidden><b>Демонстрация: данные не отправлены.</b><p>Предварительный расчёт не сформирован и цены не показаны. В рабочем сценарии состав и внешние расходы нужно подтвердить письменно.</p></div></form></section>'''


def f04_form(form_id: str = "f04-inline", topic: str = "") -> str:
    hidden_topic = f'<input type="hidden" name="topic" value="{html.escape(topic, quote=True)}">' if topic else ""
    return f'''<form id="{html.escape(form_id, quote=True)}" class="contact-form" data-form-id="F04" data-single-form novalidate>{hidden_topic}
<div class="form-grid">{textarea_field("Ваш вопрос", "question", required=True, placeholder="Без паспортных номеров и файлов", rows=3, classes="span-2")}<div class="channel-field">{select_field("Канал ответа", "channel", channel_options(), required=True)}</div><div class="contact-field-wrap">{contact_field(form_id)}</div>{input_field("Как к вам обращаться?", "name", placeholder="Необязательно")}</div>
<p class="form-facts">Вопрос и один контакт для ответа · 1 экран · 3 обязательных поля, имя необязательно.</p>{demo_note("Макет не отправляет сообщение и не подтверждает получение вопроса.")}
<p class="form-error" role="alert" aria-live="polite" data-form-error></p><button class="button button-primary" type="submit" data-form-submit>Показать результат вопроса</button>
<div class="demo-result" data-form-result role="status" aria-live="polite" hidden><b>Демонстрация: сообщение не отправлено.</b><p>Ни один специалист не получил введённые данные.</p></div></form>'''


def documents_page(frame) -> str:
    p = "documents.html"
    body = f'''<main id="main" class="documents-page">{local_crumbs(p, "Формы и памятка")}
<section class="page-hero"><div class="shell page-hero-grid"><div><h1>Регистрация брака в Грузии</h1><p class="lead">Поможем подготовить документы и организовать официальную регистрацию брака в Грузии. Начните с заявления или узнайте, какие документы потребуются вашей паре.</p><div class="button-row"><a class="button button-primary" href="{rel_href(p, "documents.html?mode=plan#plan-form")}" data-mode-link="plan" data-registry-semantic="guide.html">Подать заявление</a></div></div><div class="form-mode-cards" aria-label="Сценарии обращения">
<a href="{rel_href(p, "documents.html?mode=plan#plan-form")}" data-mode-link="plan"><b>F01 · Список и план</b><span>До 16 вопросов по одному · один контакт в конце · без файлов</span></a><a href="{rel_href(p, "documents.html?mode=check#check-form")}" data-mode-link="check"><b>F02 · Предварительная проверка</b><span>1 экран · файлы не нужны</span></a><a href="{rel_href(p, "documents.html?mode=estimate#estimate-form")}" data-mode-link="estimate"><b>F03 · Расчёт формата</b><span>2 шага · документы не спрашиваем</span></a></div></div></section>
<section class="section section-paper"><div class="shell form-switcher" role="tablist" aria-label="Выберите сценарий формы"><a role="tab" data-mode-link="plan" href="documents.html?mode=plan#plan-form">Список и план</a><a role="tab" data-mode-link="check" href="documents.html?mode=check#check-form">Предварительная проверка</a><a role="tab" data-mode-link="estimate" href="documents.html?mode=estimate#estimate-form">Предварительный расчёт</a></div><div class="shell forms-stack">{f01_form()}{f02_form()}{f03_form()}</div></section>
<section class="section section-sand"><div class="shell split"><div><p class="eyebrow">ПОЛЕЗНО ЗНАТЬ</p><h2>Какие документы нужны для брака в Грузии?</h2><p>Основные требования, документы после развода и подготовка к регистрации. Прочитайте общую информацию, прежде чем запрашивать персональный список.</p></div><div class="button-row"><a class="button button-outline" href="{rel_href(p, "ru/dokumenty-dlya-braka/index.html")}" data-registry-semantic="guide.html">Какие документы подготовить</a></div></div></section></main>'''
    return frame(p, "Список документов и формы BINELI", "Отдельные сценарии для персонального плана, предварительной проверки, расчёта и общей памятки.", body, "documents")


def article_display() -> dict:
    source = Path(__file__).with_name("article-display.json")
    return json.loads(source.read_text(encoding="utf-8"))


def popular_articles_section(path: str, plans: dict) -> str:
    home_feature = path == "index.html"
    display = article_display()["articles"]
    home_copy = {
        "B01": (
            "Подготовка документов для бракосочетания в Грузии",
            "Каждая пара имеет свои особенности, поэтому универсального списка документов недостаточно. Объясняем, какие сведения необходимо проверить, когда требуются переводы и легализация и как правильно подготовиться к регистрации брака.",
        ),
        "B02": (
            "Какие документы нужны для повторного брака в Грузии?",
            "Если один или оба партнёра ранее состояли в браке, могут потребоваться дополнительные документы. Объясняем, как подтвердить развод или смерть предыдущего супруга, какие переводы и заверения необходимы и как подготовиться к повторному бракосочетанию.",
        ),
        "B05": (
            "Как избежать ошибок при переводе документов для брака в Грузии?",
            "Неправильно подготовленные переводы и заверения могут привести к дополнительным расходам и задержкам. Объясняем, какие требования важно проверить перед оформлением документов, когда необходима легализация и почему некоторые переводы лучше выполнять в Грузии.",
        ),
        "B08": (
            "Как подготовить свидетельство о браке из Грузии для Израиля?",
            "Для внесения сведений о браке в израильский реестр необходимо правильно подготовить свидетельство о браке. Объясняем, когда требуется апостиль, какие переводы и заверения могут понадобиться и как оформить документы для предъявления в израильских учреждениях.",
        ),
        "B10": (
            "Как рассчитать полный бюджет свадьбы в Грузии?",
            "Помимо регистрации брака, важно предусмотреть расходы на документы, переводы, легализацию, перелёт, проживание и свадебные услуги. Объясняем, как правильно рассчитать общий бюджет и избежать непредвиденных расходов.",
        ),
    }
    cover_images = {
        "B01": ("city-tbilisi.svg", "Иллюстрация свадьбы и подготовки в Тбилиси"),
        "B02": ("city-kutaisi.svg", "Иллюстрация свадебного маршрута в Кутаиси"),
        "B05": ("city-batumi.svg", "Иллюстрация свадебного маршрута в Батуми"),
        "B08": ("hero.svg", "Иллюстрация пары в Грузии"),
        "B10": ("hero.svg", "Иллюстрация пары в Грузии"),
    }
    features = [
        (
            "B01",
            "Документы",
            "Начните с понятного списка вопросов, а не с чужого универсального чек-листа.",
            "Какие сведения о паре влияют на подготовку и что стоит уточнить до оформления документов.",
            "Парам, которые только изучают регистрацию брака в Грузии.",
        ),
        (
            "B02",
            "Предыдущий брак",
            "Поймите, какие обстоятельства важно сообщить заранее и что подготовить к проверке.",
            "Чем отличаются ситуации после развода и утраты супруга и почему важно содержание подтверждения.",
            "Тем, у кого уже был брак или семейная история связана с несколькими странами.",
        ),
        (
            "B05",
            "Перевод и заверение",
            "Согласуйте, что именно нужно сделать с документом, прежде чем оплачивать работу.",
            "Какие вопросы задать о документе, его цели и подходящем формате перевода или заверения.",
            "Парам, которые собираются переводить или заверять документы.",
        ),
        (
            "B08",
            "После регистрации",
            "Заранее разберитесь, какие вопросы остаются после свадьбы и что нужно уточнить для Израиля.",
            "Какие сведения о браке и документах обсудить до следующего этапа подтверждения.",
            "Парам, которым важно подтвердить брак в Израиле после регистрации.",
        ),
        (
            "B10",
            "Бюджет",
            "Соберите расходы в понятную картину до выбора формата и города.",
            "Как разделить стоимость организации и внешние расходы и какие позиции проверить в расчёте.",
            "Парам, которые сравнивают варианты и планируют общий бюджет свадьбы.",
        ),
    ]
    cards = []
    for index, (ident, topic, benefit, learn, audience) in enumerate(features, start=1):
        article = plans[ident]
        href = html.escape(rel_href(path, article["file"]), quote=True)
        title = html.escape(display[ident]["title"])
        cover = ""
        if home_feature:
            home_title, home_description = home_copy[ident]
            title = html.escape(home_title)
            copy = f'<p class="blog-teaser-benefit">{html.escape(home_description)}</p>'
        else:
            copy = (
                f'<p class="blog-teaser-benefit">{html.escape(benefit)}</p>'
                f'<div class="blog-teaser-detail"><b>Что узнаете</b><p>{html.escape(learn)}</p></div>'
                f'<div class="blog-teaser-detail"><b>Кому пригодится</b><p>{html.escape(audience)}</p></div>'
            )
        if home_feature:
            image, image_alt = cover_images[ident]
            cover = f'<img class="blog-teaser-image" src="{html.escape(rel_href(path, "assets/images/" + image), quote=True)}" alt="{html.escape(image_alt, quote=True)}" loading="lazy">'
        cards.append(
            f'''<article class="blog-teaser-card" data-blog-slide role="group" aria-roledescription="слайд" aria-label="{index} из {len(features)}">
{cover}<span class="blog-teaser-topic">{html.escape(topic)}</span><h3>{title}</h3>
{copy}
<a class="blog-teaser-cta" href="{href}">Читать статью <span aria-hidden="true">↗</span></a></article>'''
        )
    dots = '<div class="blog-carousel-dots" data-blog-carousel-dots aria-label="Страницы популярных статей"></div>' if home_feature else ""
    home_class = " blog-feature-home" if home_feature else ""
    home_heading = '<div class="section-heading blog-feature-heading"><div><p class="eyebrow">Блог</p><h2 id="blog-feature-title">Полезные статьи о бракосочетании в Грузии</h2></div><p>Наши специалисты подготовили статьи о регистрации брака, необходимых документах, стоимости услуг и организации свадеб в Грузии. Здесь вы найдёте практические рекомендации и ответы на важные вопросы.</p></div>' if home_feature else '<div class="section-heading blog-feature-heading"><div><p class="eyebrow">БЛОГ · ПОПУЛЯРНЫЕ СТАТЬИ</p><h2 id="blog-feature-title">Разберитесь в главном до подготовки</h2></div><p>Выберите тему, которая сейчас важна вашей паре: документы, бюджет или следующий этап после регистрации.</p></div>'
    return f'''<section class="section section-paper blog-feature{home_class}" aria-labelledby="blog-feature-title"><div class="shell">
{home_heading}
<div class="blog-carousel" data-blog-carousel aria-roledescription="карусель" aria-label="Популярные статьи BINELI">
<div class="blog-carousel-toolbar"><p data-blog-carousel-status aria-live="polite">1–3 из {len(features)} статей</p><div class="blog-carousel-buttons"><button class="blog-carousel-button" type="button" data-blog-carousel-prev aria-label="Предыдущая статья" disabled><span aria-hidden="true">←</span></button><button class="blog-carousel-button" type="button" data-blog-carousel-next aria-label="Следующая статья"><span aria-hidden="true">→</span></button></div></div>
<div class="blog-carousel-viewport" data-blog-carousel-viewport tabindex="0" aria-label="Карточки статей; можно листать горизонтально">
<div class="blog-carousel-track">{"".join(cards)}</div></div>{dots}
<div class="blog-feature-bottom"><span>Листайте карточки кнопками или свайпом</span><a href="{html.escape(rel_href(path, "blog/index.html"), quote=True)}">Все статьи <span aria-hidden="true">↗</span></a></div>
</div></div></section>'''


def about_page(frame) -> str:
    p = "about.html"
    body = f'''<main id="main">{local_crumbs(p, "О компании")}
<section class="page-hero">
  <div class="shell page-hero-grid"><div>
    <p class="eyebrow">О компании</p>
    <h1>LadyNeli — ваша свадьба, наша забота</h1>
    <p class="lead"><strong>Международный опыт. Индивидуальный подход. Решения для самых разных ситуаций.</strong></p>
    <p>LadyNeli — компания по организации бракосочетаний в Грузии и официальный партнёр немецкой компании Bineli.</p>
    <p>Вместе мы опираемся на более чем 10-летний опыт организации международных браков. За эти годы мы помогли множеству пар из разных стран заключить брак, в том числе в Дании. Теперь этот опыт мы используем и в Грузии.</p>
  </div></div></section>
<section class="section section-paper">
  <div class="shell two-col">
    <div>
      <h2>Мы знаем, что каждая история особенная</h2>
      <p>За годы работы мы познакомились с самыми разными жизненными ситуациями. У каждой пары свои обстоятельства, документы, сроки, возможности и мечты.</p>
      <p>Кому-то важно заключить брак как можно быстрее. Кто-то ищет доступное и простое решение. А кто-то мечтает о красивой церемонии или роскошной свадьбе.</p>
      <p>Мы умеем слушать, понимать пожелания и находить оптимальные решения даже там, где стандартный подход не работает.</p>
    </div>
    <div>
      <h2>Нам доверяют<br>И возвращаются</h2>
      <p>Доверие клиентов — самое ценное, что мы приобрели за годы работы.</p>
    </div>
  </div>
</section>
<section class="section" aria-labelledby="about-team-title">
  <div class="shell">
    <h2 id="about-team-title">За LadyNeli стоят люди и опыт</h2>
    <p><strong>Более 10 лет международного опыта. Два года совместной работы в Грузии. Одно общее отношение к клиентам — забота и ответственность.</strong></p>
    <p>LadyNeli появилась как естественное продолжение нашего сотрудничества. Ещё за два года до основания компании мы вместе помогали международным парам организовывать бракосочетания в Грузии. За это время мы научились понимать друг друга, выстроили совместную работу и убедились, что разделяем главное — стремление найти лучшее решение для каждой пары.</p>
    <div class="team-slots">
      <article>
        <h3>Илья Билецки</h3>
        <p><strong>Основатель LadyNeli, руководитель BINELI (Германия)</strong></p>
        <p>За более чем десять лет работы в сфере международных бракосочетаний Илья познакомился с сотнями самых разных жизненных ситуаций. Его опыт помогает находить решения даже в непростых обстоятельствах, учитывать пожелания пар и делать процесс заключения брака понятным и комфортным.</p>
        <p>Создание LadyNeli стало следующим шагом — возможностью предложить клиентам ещё больше вариантов организации бракосочетания.</p>
      </article>
      <article>
        <h3>Евгения</h3>
        <p><strong>Руководитель организации услуг LadyNeli в Грузии</strong></p>
        <p>Евгения — наш надёжный партнёр, с которым мы уже два года успешно организуем бракосочетания в Грузии.</p>
        <p>Она хорошо знает местные особенности, процедуры и возможности, а также имеет широкую сеть проверенных исполнителей. Евгения координирует организацию на месте, помогает решать нестандартные вопросы и внимательно относится к пожеланиям каждой пары.</p>
      </article>
    </div>
    <p>Нас объединяет простая идея: не бывает двух одинаковых историй любви, а значит, не должно быть и одинаковых решений для всех.</p>
  </div>
</section>
<section class="section section-sand" aria-labelledby="about-approach-title">
  <div class="shell">
    <h2 id="about-approach-title">Для каждой пары — своё решение</h2>
    <p>Мы знаем, что организация международного бракосочетания не всегда бывает простой. Разное гражданство, особенности документов, ограниченные сроки или необычные пожелания — за годы работы мы сталкивались с самыми разными ситуациями.</p>
    <p><em>Наша задача — не просто предложить стандартный пакет услуг, а найти решение, которое подходит именно вам.</em></p>
    <div class="outcomes">
      <article><i>1.</i><h3>Сначала мы вас выслушаем</h3><p>Разберёмся в вашей ситуации, узнаем о пожеланиях, сроках и бюджете. Для нас важно понять, что действительно необходимо именно вам.</p></article>
      <article><i>2.</i><h3>Предложим оптимальное решение</h3><p>Быстрая регистрация без лишних расходов, красивая церемония для двоих или роскошная свадьба с гостями — мы поможем выбрать подходящий вариант.</p></article>
      <article><i>3.</i><h3>Возьмём организацию на себя</h3><p>Поможем с документами, скоординируем необходимые услуги в Грузии и будем сопровождать вас на согласованных этапах подготовки и проведения бракосочетания.</p></article>
    </div>
    <p><em>Вы наслаждаетесь ожиданием важного события — мы заботимся об организации.</em></p>
  </div>
</section>
</main>'''
    contact_action = (
        '<div class="section section-paper"><div class="shell">'
        '<a class="button button-primary" href="contacts.html#contact-form" data-open-f04>Связаться</a>'
        '</div></div>'
    )
    body = body.replace("</main>", contact_action + "</main>", 1)
    body = body.replace('<section class="page-hero">', '<section class="page-hero section-dark">', 1)
    return frame(p, "О компании LadyNeli", "LadyNeli — компания по организации бракосочетаний в Грузии и официальный партнёр немецкой компании Bineli.", body, "about")


def contacts_page(frame) -> str:
    p = "contacts.html"
    body = f'''<main id="main">{local_crumbs(p, "Контакты")}
<section class="page-hero"><div class="shell page-hero-grid"><div><p class="eyebrow">Контакты BINELI</p><h1>Задайте вопрос удобным способом</h1><p class="lead">Для обычного вопроса не нужно заполнять анкету о семейной истории. Выберите канал и укажите один контакт.</p></div></div></section>
<section class="section section-paper"><div class="shell contact-layout"><div><p class="eyebrow">Опубликованные каналы</p><h2>Связаться с BINELI</h2><ul class="contact-list"><li><b>WhatsApp</b><a href="https://api.whatsapp.com/send?phone=4917643313426" target="_blank" rel="noopener noreferrer">Написать в WhatsApp ↗</a></li><li><b>Telegram</b><a href="https://t.me/heiratendanemark" target="_blank" rel="noopener noreferrer">Открыть Telegram ↗</a><small>Адрес опубликован компанией; приём вопросов по Грузии нужно подтвердить.</small></li><li><b>Viber</b><a href="https://viber.me/4917643313426" target="_blank" rel="noopener noreferrer">Открыть Viber ↗</a><small>Ссылка использует опубликованный номер; нужно подтвердить, что он подключён к Viber Business.</small></li><li><b>Телефон</b><a href="tel:+4917643313426">Позвонить: +49 176 4331 3426</a></li><li><b>Электронная почта</b><a href="mailto:mail@bineli.de">Написать на mail@bineli.de</a></li></ul><p class="address-note"><b>Адрес, указанный на сайте компании:</b> Beethovenstraße 14, 22083 Hamburg. Подтвердить актуальность, юридическое лицо и применимость к направлению Грузии перед публикацией.</p><a class="text-link" href="{rel_href(p, "review.html#contacts")}">Открытые вопросы по контактам →</a></div><section class="contact-form-card" id="contact-form" aria-labelledby="contacts-form-title"><p class="eyebrow">F04 · один экран</p><h2 id="contacts-form-title">Задайте вопрос</h2><p>Вопрос и один контакт для ответа. Имя необязательно.</p>{f04_form("f04-contacts")}</section></div></section></main>'''
    return frame(p, "Контакты BINELI", "Опубликованные каналы связи и короткая демонстрационная форма F04.", body)


def article_action(plan: dict, path: str) -> str:
    form_id = plan["primary_form"]
    specific_check_ctas = {
        "B02": (
            "Уже были в браке? Уточним, какие сведения о его завершении понадобятся для разбора вашей ситуации.",
            "Обсудить документы по предыдущему браку",
            "Открывает F02 для обсуждения документов по предыдущему браку.",
        ),
        "B03": (
            "Нет оригинала? Опишите, какой документ отсутствует и какие копии или сведения сохранились.",
            "Обсудить недостающий документ",
            "Открывает F02 для обсуждения недостающего документа.",
        ),
        "B04": (
            "Имя или фамилия отличаются? Укажите, в каких документах обнаружено расхождение.",
            "Обсудить расхождения в документах",
            "Открывает F02 для обсуждения расхождений в документах.",
        ),
    }
    specific_copy = ""
    specific_purpose = ""
    if form_id == "F02" and plan.get("id") in specific_check_ctas:
        specific_copy, custom_label, specific_purpose = specific_check_ctas[plan["id"]]
    elif form_id == "F03" and plan.get("id") == "B10":
        custom_label = "Получить расчёт для нашей пары"
        specific_purpose = "Открывает F03 для получения расчёта для пары."
    else:
        custom_label = ""
    label_by_form = {
        "F01": "Получить список и план для нашей пары",
        "F02": "Запросить предварительную проверку",
        "F03": "Запросить предварительный расчёт",
        "F04": "Уточнить вопрос по теме статьи",
    }
    text = html.escape(custom_label or label_by_form.get(form_id, plan["primary_action"]))
    preview = {
        "F01": "F01 · до 16 вопросов по одному + итоговый экран · один контакт в конце · без загрузки документов",
        "F02": "F02 · 1 экран · 3 обязательных поля · без файлов · около минуты — UX-оценка",
        "F03": "F03 · 2 шага · 2 обязательных и 5 необязательных полей · 1–2 минуты — UX-оценка",
        "F04": "F04 · 1 экран · вопрос и один контакт · 3 обязательных поля",
    }[form_id]
    if form_id == "F04":
        return f'<button class="button button-outline" type="button" data-open-f04 data-topic="{html.escape(plan["title"], quote=True)}" data-action-purpose="Открывает короткую форму F04 по теме статьи {plan["id"]}.">{text}</button><small class="action-preview">{preview}</small>'
    modes = {"F01": "plan", "F02": "check", "F03": "estimate"}
    anchor = {"F01": "plan-form", "F02": "check-form", "F03": "estimate-form"}[form_id]
    article_context = F02_ARTICLE_CONTEXT.get(plan.get("id")) if form_id == "F02" else None
    registry_semantic = ""
    if article_context:
        query = urlencode({"mode": modes[form_id], "source": plan["id"], "topic": article_context["topic"]})
        target = rel_href(path, f"documents.html?{query}#{anchor}")
        canonical_target = rel_href(path, f"documents.html?mode={modes[form_id]}#{anchor}")
        registry_semantic = f' data-registry-semantic="{html.escape(canonical_target, quote=True)}"'
    else:
        target = rel_href(path, f"documents.html?mode={modes[form_id]}#{anchor}")
    action_purpose = specific_purpose or f'Открывает F{form_id[1:]} — {html.escape(plan["primary_action"], quote=True)}.'
    supporting_copy = f'<p class="article-action-copy">{html.escape(specific_copy)}</p>' if specific_copy else ""
    return f'{supporting_copy}<a class="button button-primary" href="{html.escape(target, quote=True)}" data-action-purpose="{html.escape(action_purpose, quote=True)}"{registry_semantic}>{text}</a><small class="action-preview">{preview}</small>'


def published_documents_article(frame, path):
    data_path = Path(__file__).with_name("published-b01.json")
    content = json.loads(data_path.read_text(encoding="utf-8"))

    def inline(text):
        return re.sub(r'\*([^*]+)\*', r'<em>\1</em>', html.escape(text))

    def render_blocks(blocks):
        return "\n".join(
            "<ul>" + "".join(f"<li>{inline(item)}</li>" for item in block) + "</ul>"
            if isinstance(block, list) else f"<p>{inline(block)}</p>"
            for block in blocks
        )

    title = content["title"]
    lead = content["lead"]
    sections = []
    for anchor, heading, blocks in content["sections"]:
        legacy_anchor = '<span id="p04" class="control-anchor" aria-hidden="true"></span>' if anchor == "p07" else ""
        sections.append(
            f'<section class="published-article-section" id="{anchor}">'
            f'{legacy_anchor}<h2>{html.escape(heading)}</h2>{render_blocks(blocks)}</section>'
        )
    body = f"""<main id="main">{local_crumbs(path, title, ("Статьи", "blog/index.html"))}
<article class="editorial-article shell published-article">
  <header class="article-header" id="p01">
    <p class="eyebrow">B01 · Документы</p>
    <h1>{html.escape(title)}</h1>
    <p class="lead"><em>{html.escape(lead)}</em></p>
    {render_blocks(content["intro"])}
    <!-- b01-consultation -->
  </header>
  <div id="draft-text">
    {"".join(sections)}
    <!-- b01-document-list -->
    <p>{html.escape(content["closing"])}</p>
  </div>
</article></main>"""
    return frame(path, title, lead, body, "blog")


def article_page(frame, plans: dict, article: tuple, draft_html: list[str]) -> str:
    ident, slug = article[0], article[1]
    item = plans[ident]
    path = "blog/" + slug
    title = item["title"]
    category = article[5]
    source_basis = item["research_basis"]
    para_cards = []
    for para in item["paragraphs"]:
        links = "".join(
            f'<p class="planned-link"><b>Плановая ссылка:</b> <a href="{rel_href(path, link["target"])}">{html.escape(link["text"])} →</a> <small>Назначение: <code>{html.escape(link["target"])}</code>. Ссылка относится к редакционному плану, не к готовому абзацу.</small></p>'
            for link in para["links"]
        )
        para_cards.append(f'<article class="paragraph-plan" id="{para["anchor"]}"><h3>{para["id"]} · План абзаца</h3><p>{html.escape(para["plan"])}</p>{links}</article>')
    useful = []
    for resource in item["useful_materials"]:
        title_text = html.escape(resource["title"])
        desc = html.escape(resource["description"])
        destination = rel_href(path, resource["target"])
        useful.append(f'<a class="useful-card" href="{destination}"><small>{html.escape(resource["id"])}</small><b>{title_text}</b><span>{desc}</span></a>')
    draft = "".join(f"<p>{paragraph}</p>" for paragraph in draft_html)
    if not draft:
        draft = "<p>Предварительный материал исходного макета не найден; восстановить его по исходной версии перед редактурой.</p>"
    plan_html = "".join(para_cards)
    plan_form = article_action({**item, "id": ident}, path)
    action_heading = html.escape(item["primary_action"])
    action_intro = ""
    action_controls = plan_form
    if ident == "B10":
        action_heading = "Сравните предложения по одинаковому составу"
        action_intro = '<p>Отметьте, что включено в пакет, что оплачивается отдельно и какие суммы ещё предстоит уточнить.</p>'
        budget_link = rel_href(path, "guide.html#budget-template")
        action_controls = f'<div class="article-action-options"><a class="button button-outline" href="{html.escape(budget_link, quote=True)}">Открыть таблицу расходов</a>{plan_form}</div>'
    body = f'''<main id="main">{local_crumbs(path, title, ("Статьи", "blog/index.html"))}
<article class="editorial-article shell"><header class="article-header"><p class="eyebrow">{ident} · редакционный план · {html.escape(category)}</p><h1>{html.escape(title)}</h1><p class="lead">{html.escape(item["lead"])}</p><button class="button button-quiet button-small" type="button" data-set-review-mode="visitor">Показать вид посетителя</button></header>
<section class="editorial-card" data-editorial aria-labelledby="editorial-card-title"><p class="eyebrow">Согласование · статья {ident}</p><h2 id="editorial-card-title">Карточка редакционного задания</h2><dl class="editorial-facts"><div><dt>Аудитория</dt><dd>{html.escape(item["audience"])}</dd></div><div><dt>Стадия</dt><dd>Определена по ситуации читателя; не является оценкой готовности конкретного клиента.</dd></div><div><dt>Цель</dt><dd>{html.escape(item["goal"])}</dd></div><div><dt>Целевое действие</dt><dd>{html.escape(item["primary_form"])} · {html.escape(item["primary_action"])}</dd></div><div><dt>Объём плана</dt><dd>7 абзацных заданий; это план, не готовая статья.</dd></div><div><dt>Тематическая опора</dt><dd>{html.escape(source_basis)}</dd></div></dl><p class="editorial-seo-note">Перелинковка предложена по смыслу. Распределение ссылочного веса, частотность и приоритет ключевых запросов пока не проработаны. Текст ниже — предварительная информация для будущей статьи.</p><p class="source-caveat">Исследовательская тема не подтверждает юридическое требование и не описывает опыт BINELI. Нормативные сведения необходимо проверить по официальным источникам до публикации.</p></section>
<section class="paragraph-plan-list" data-editorial aria-labelledby="plan-list-title"><p class="eyebrow">Задание редактору</p><h2 id="plan-list-title">План основного текста</h2><p>Якоря P01–P07 закреплены за карточками и должны перейти к соответствующим абзацам после будущей редакции. Плановые ссылки пока показаны отдельно, чтобы не создавать впечатление готовых контекстных переходов.</p>{plan_html}</section>
<section class="article-action-block"><p class="eyebrow">Следующий шаг</p><h2>{action_heading}</h2>{action_intro}{action_controls}</section>
<section class="draft-material" id="draft-text" aria-labelledby="draft-title"><p class="eyebrow">Предварительный текст</p><h2 id="draft-title">Предварительные материалы для статьи — требуется редактура и проверка</h2><p class="draft-warning">Это текст из прежней версии макета. Он не является окончательной статьёй; фактические и юридические сведения необходимо проверить.</p>{draft}</section>
<section class="useful-materials" aria-labelledby="useful-title"><p class="eyebrow">Продолжить чтение</p><h2 id="useful-title">Полезные материалы</h2><div class="useful-grid">{"".join(useful)}</div></section></article></main>'''
    return frame(path, title, item["goal"], body, "blog")


def review_page(frame, questions: list[tuple[str, str, str]]) -> str:
    p = "review.html"
    rows = "".join((('<span id="israel-scope" class="control-anchor" aria-hidden="true"></span>' if key == "service-scope" else "") + f'<article id="{html.escape(key)}"><b>?</b><div><h3>{html.escape(title)}</h3><p>{html.escape(description)}</p><small>Нужно подтверждение до публикации</small></div></article>') for key, title, description in questions)
    body = f'''<main id="main">{local_crumbs(p, "Режим согласования")}
<section class="page-hero"><div class="shell"><p class="eyebrow">Для согласования владельцем</p><h1>Что подтвердить перед рабочим запуском</h1><p class="lead">Здесь собраны факты и решения, которые нужно подтвердить перед публикацией.</p><p><a class="text-link" href="sitemap.html">Карта сайта</a></p><div class="review-mode-card"><button class="button button-primary" type="button" data-review-toggle aria-pressed="true">Режим согласования: включён</button><p>Жёлтые номера видны только в режиме согласования и служат внутренними пометками. Они не открывают ссылки или подсказки.</p><button class="button button-outline" type="button" data-set-review-mode="visitor">Вид посетителя</button></div></div></section>
<section class="section"><div class="shell review-content"><p class="eyebrow">Вопросы владельцу</p><h2>Данные для следующей редакции</h2><div class="review-items">{rows}</div></div></section>
<section class="section section-sand"><div class="shell"><p class="eyebrow">Как использованы исследования</p><h2>Отзывы — основа тем, не истории BINELI</h2><p>Шесть подборок отзывов и вопросов используются как качественные основания для содержания. Они не являются репрезентативной статистикой и не используются как отзывы или кейсы компании. Отдельные факты и правовые требования требуют проверки по исходным материалам и официальным источникам.</p></div></section></main>'''
    return frame(p, "Согласование макета BINELI", "Факты и решения, которые нужно подтвердить перед публикацией.", body)


def extract_draft(source: str) -> list[str]:
    hit = re.search(r'<div class="article-content">(.*?)<div class="editor-note"', source, re.S)
    if not hit:
        return []
    paras = re.findall(r"<p(?:\s+[^>]*)?>(.*?)</p>", hit.group(1), re.S)
    kept = [p.strip() for p in paras if re.sub(r"<[^>]+>", "", p).strip()]
    short = re.search(r'<aside\b[^>]*>.*?<p(?:\s+[^>]*)?>(.*?)</p>', source, re.S)
    if short and re.sub(r"<[^>]+>", "", short.group(1)).strip():
        kept.append('<b>Короткий ответ из прежнего макета:</b> ' + short.group(1).strip())
    return kept


def escape_attr(value: str) -> str:
    return html.escape(str(value), quote=True)


def set_attr(raw_tag: str, name: str, value: str) -> str:
    if re.search(rf"\s{re.escape(name)}=", raw_tag, re.I):
        return re.sub(rf"\s{re.escape(name)}=(?:\"[^\"]*\"|'[^']*'|[^\s>]+)", f' {name}="{escape_attr(value)}"', raw_tag, count=1, flags=re.I)
    pos = raw_tag.rfind("/>")
    if pos < 0:
        pos = raw_tag.rfind(">")
    return raw_tag[:pos] + f' {name}="{escape_attr(value)}"' + raw_tag[pos:]


def text_from_html(fragment: str) -> str:
    text = re.sub(r"<[^>]*>", " ", fragment)
    return re.sub(r"\s+", " ", html.unescape(text)).strip()


def form_teaser(form_id: str) -> str:
    copy = {
        "F01": "F01 · до 16 вопросов по одному + итоговый экран · один контакт в конце · без загрузки документов",
        "F02": "F02 · 1 экран · 3 обязательных поля и 1 необязательное · файлы не нужны · около минуты — UX-оценка",
        "F03": "F03 · 2 шага · 2 обязательных и 5 необязательных полей · 1–2 минуты — UX-оценка",
        "F04": "F04 · 1 экран · вопрос и один контакт · 3 обязательных поля, имя необязательно",
    }
    return f'<small class="action-preview" data-form-preview="{form_id}">{copy[form_id]}</small>'


def rewrite_form_links(source: str, page: str) -> str:
    pattern = re.compile(r"<a\b([^>]*)>(.*?)</a>", re.I | re.S)
    output = []
    last = 0
    for match in pattern.finditer(source):
        attrs, inner = match.group(1), match.group(2)
        if "data-mode-link" in attrs or "data-action-purpose" in attrs or "data-language-link" in attrs:
            continue
        custom_caption_match = re.search(r'\bdata-caption-copy=("([^"]*)"|\'([^\']*)\')', attrs, re.I)
        custom_caption = (custom_caption_match.group(2) or custom_caption_match.group(3) or "") if custom_caption_match else ""
        custom_label = text_from_html(inner) if custom_caption else ""
        suppress_preview = bool(re.search(r"\bdata-suppress-form-preview(?:\s|$)", attrs, re.I))
        attrs = re.sub(r'\sdata-caption-copy=(?:"[^"]*"|\'[^\']*\')', "", attrs, flags=re.I)
        attrs = re.sub(r"\sdata-suppress-form-preview(?:\s*=\s*(?:\"[^\"]*\"|'[^']*'))?", "", attrs, flags=re.I)
        href_match = re.search(r'\bhref=("([^"]*)"|\'([^\']*)\')', attrs, re.I)
        if not href_match:
            continue
        old_href = href_match.group(2) if href_match.group(2) is not None else href_match.group(3)
        parsed = urlsplit(old_href)
        if parsed.scheme or posixpath.basename(parsed.path).lower() != "documents.html":
            continue
        query = parse_qs(parsed.query, keep_blank_values=False)
        if query.get("mode", [""])[0] == "check":
            mode = "check"
        elif query.get("mode", [""])[0] == "estimate" or query.get("package") or query.get("city"):
            mode = "estimate"
        else:
            mode = "plan"
        allowed = {"mode": mode}
        pkg = query.get("package", [None])[0]
        city = query.get("city", [None])[0]
        src = query.get("source", [None])[0]
        if pkg in PACKAGE_NAMES:
            allowed["package"] = pkg
        if city in CITY_NAMES:
            allowed["city"] = city
        if page.startswith("packages/") and page.removesuffix(".html").split("/")[-1] in PACKAGE_NAMES and mode == "estimate":
            allowed["package"] = page.removesuffix(".html").split("/")[-1]
        if page.startswith("cities/") and page.removesuffix(".html").split("/")[-1] in CITY_NAMES and mode == "estimate":
            allowed["city"] = page.removesuffix(".html").split("/")[-1]
        if re.fullmatch(r"B(?:0[1-9]|1[0-6])", src or ""):
            allowed["source"] = src
        topic = query.get("topic", [None])[0]
        if topic in {entry["topic"] for entry in F02_ARTICLE_CONTEXT.values()}:
            allowed["topic"] = topic
        in_header = source.rfind("<header", 0, match.start()) > source.rfind("</header>", 0, match.start())
        form_anchor = "" if in_header else {"plan": "plan-form", "check": "check-form", "estimate": "estimate-form"}[mode]
        new_href = urlunsplit(("", "", parsed.path, urlencode(allowed), form_anchor))
        attrs = attrs[:href_match.start()] + f'href="{escape_attr(new_href)}"' + attrs[href_match.end():]
        label = {
            "plan": "Получить список и план для нашей пары",
            "check": "Запросить предварительную проверку",
            "estimate": "Запросить предварительный расчёт",
        }[mode]
        if in_header:
            label = "Список и план"
        in_footer = source.rfind("<footer", 0, match.start()) > source.rfind("</footer>", 0, match.start())
        if in_footer and mode == "plan" and text_from_html(inner) == "Документы и план":
            label = "Получить список документов"
        if custom_label:
            label = custom_label
        classes = re.search(r'\bclass=("([^"]*)"|\'([^\']*)\')', attrs, re.I)
        class_value = (classes.group(2) or classes.group(3) or "") if classes else ""
        is_button = "button" in class_value.split() or "mobile-cta" in class_value.split()
        if in_header and not is_button:
            new_href = urlunsplit(("", "", parsed.path, "", ""))
            attrs = re.sub(r'\bhref="[^"]*"', f'href="{escape_attr(new_href)}"', attrs, count=1, flags=re.I)
            label = "Документы"
            preview = ""
            attrs += ' data-action-purpose="Открывает страницу выбора между памяткой и сценариями форм. Форма не начинается по этой ссылке."'
        else:
            form_id = {"plan": "F01", "check": "F02", "estimate": "F03"}[mode]
            caption = custom_caption or text_from_html(form_teaser(form_id))
            attrs += f' data-route-form="{form_id}" data-action-purpose="Открывает отдельную форму {form_id}: {label}." data-caption="{escape_attr(caption)}"'
        preview = f'<small class="action-preview" data-form-preview="{form_id}">{html.escape(caption)}</small>' if is_button and not in_header and "mobile-cta" not in class_value and not suppress_preview else ""
        replacement = f'<a{attrs}>{html.escape(label)}</a>{preview}'
        output.extend([source[last:match.start()], replacement])
        last = match.end()
    if not output:
        return source
    output.append(source[last:])
    return "".join(output)


def strengthen_document_check_ctas(source: str, page: str) -> str:
    if page not in ("index.html", "guide.html"):
        return source
    pattern = re.compile(
        r'<a\b(?=[^>]*\bdata-route-form="F02")(?=[^>]*\bhref="documents\.html\?mode=check#check-form")[^>]*>.*?</a>',
        re.I | re.S,
    )
    matches = list(pattern.finditer(source))
    if not matches:
        return source
    replacement_text = "Уточните, какие вопросы к комплекту стоит разобрать до дальнейшего оформления."
    output = []
    last = 0
    for match in matches:
        attrs_match = re.match(r"<a\b([^>]*)>(.*?)</a>", match.group(0), re.I | re.S)
        attrs, _ = attrs_match.groups()
        classes_match = re.search(r'\bclass=("([^"]*)"|\'([^\']*)\')', attrs, re.I)
        classes = (classes_match.group(2) or classes_match.group(3) or "").split() if classes_match else []
        classes = [name for name in classes if name != "inline-link"]
        classes.extend(name for name in ("document-check-button",) if name not in classes)
        class_attr = f'class="{" ".join(classes)}"'
        if classes_match:
            attrs = attrs[:classes_match.start()] + class_attr + attrs[classes_match.end():]
        else:
            attrs += " " + class_attr
        attrs = re.sub(
            r'\bdata-action-purpose="[^"]*"',
            'data-action-purpose="Открывает форму F02 для обсуждения проверки документов по адресу documents.html?mode=check#check-form."',
            attrs,
            count=1,
        )
        anchor = f'<a{attrs}>Обсудить проверку документов</a>'
        if page == "index.html":
            replacement = (
                '<span class="document-check-prompt document-check-inline"><strong>Документы уже собраны?</strong>'
                f'<span>{replacement_text}</span>{anchor}</span>'
            )
        else:
            replacement = (
                '<div class="document-check-prompt guide-check-prompt"><strong>Документы уже собраны?</strong>'
                f'<p>{replacement_text}</p>{anchor}</div>'
            )
        output.extend((source[last:match.start()], replacement))
        last = match.end()
    output.append(source[last:])
    return "".join(output)


def article_consultation_section(plans: dict) -> str:
    topics = []
    topic_options = []
    selected_chips = []
    display = article_display()
    for ident, listing in display["articles"].items():
        article = plans[ident]
        article_title = listing["title"]
        title = html.escape(article_title)
        choice_label = article_title
        href = html.escape(rel_href("index.html", article["file"]), quote=True)
        safe_id = html.escape(ident.lower(), quote=True)
        topics.append(
            f'''<article class="article-topic-chip" data-article-topic-card="{safe_id}">
<input id="article-topic-{safe_id}" type="checkbox" name="article-topic-select" value="{ident}" data-article-topic="{ident}" aria-label="Выбрать тему: {html.escape(article_title, quote=True)}">
<a href="{href}">{title} <span aria-hidden="true">↗</span></a>
<details class="article-topic-description"><summary>Прочитать подробнее</summary><p>{html.escape(listing["description"])}</p></details></article>'''
        )
        topic_options.append(f'<option value="{ident}">{html.escape(choice_label)}</option>')
        selected_chips.append(
            f'''<span class="article-selected-chip" data-selected-topic="{ident}" hidden>
<span>{html.escape(choice_label)}</span><button type="button" data-article-topic-remove="{ident}" aria-label="Убрать выбранную тему: {html.escape(choice_label, quote=True)}">×</button></span>'''
        )
    return f'''<section class="section section-paper article-consultation" id="additional-services" data-article-consultation aria-labelledby="article-consult-title"><div class="shell">
<div class="section-heading"><div><p class="eyebrow">05 · Дополнительные темы</p><h2 id="article-consult-title">{html.escape(display["heading"])}</h2></div><p>{html.escape(display["lead"])}</p></div>
<div class="article-topic-cloud" aria-label="Темы статей">{"".join(topics)}</div>
<div class="article-consult-action"><button class="button" type="button" data-article-consult-open aria-controls="article-consult-form" aria-expanded="false">Получить консультацию <span aria-hidden="true">→</span></button></div>
<section class="article-consult-form" id="article-consult-form" data-article-consult-panel hidden aria-labelledby="article-consult-form-title">
<button class="article-consult-close" type="button" data-article-consult-close>Свернуть ↑</button>
<p class="eyebrow">F06 · консультация по статьям</p><h3 id="article-consult-form-title" tabindex="-1">Обсудим вопросы вашей пары</h3>
<p class="form-result-copy">Проверьте выбранные темы и оставьте удобный контакт для ответа. Если вашего вопроса нет в списке, напишите его ниже.</p>
<form id="f06-form" data-form-id="F06" data-article-consult-form novalidate>
<fieldset class="article-consult-topics"><legend>Вопросы для консультации</legend>
<div class="article-consult-selected" data-article-consult-selected aria-live="polite"><p data-article-consult-empty>Вы ещё не выбрали вопросы.</p><div class="article-consult-selected-list">{"".join(selected_chips)}</div></div>
<label class="form-field article-consult-select-label"><span>Добавить вопрос</span><select data-article-topic-select aria-label="Выберите вопрос для консультации"><option value="">Выберите вопрос</option>{"".join(topic_options)}</select></label>
</fieldset>
<div class="form-grid">
<label class="form-field"><span>Как к вам обращаться? <span class="optional-mark">Необязательно</span></span><input type="text" name="name" autocomplete="given-name" placeholder="Имя"></label>
<label class="form-field"><span>Удобный канал связи <span class="required-mark" aria-hidden="true">*</span></span><select name="channel" required aria-required="true"><option value="">Выберите канал</option><option value="whatsapp">WhatsApp</option><option value="telegram">Telegram</option><option value="email">Электронная почта</option><option value="phone">Телефон</option></select></label>
<label class="form-field"><span>Контакт для ответа <span class="required-mark" aria-hidden="true">*</span></span><input type="text" name="contact" autocomplete="off" required aria-required="true" placeholder="Сначала выберите канал"></label>
<label class="form-field span-2"><span>Что ещё хотите обсудить? <span class="optional-mark">Необязательно</span></span><textarea name="comment" rows="3" placeholder="Добавьте вопрос или контекст"></textarea></label>
</div>
<p class="form-error" role="alert" aria-live="polite" data-form-error></p><div class="demo-note">Демонстрация: данные не отправляются и не сохраняются.</div>
<button class="button button-primary" type="submit" data-form-submit>Отправить вопросы на консультацию</button>
<div class="demo-result" data-form-result role="status" aria-live="polite" hidden><b>Заявка подготовлена в демонстрационном режиме.</b><p>Данные не отправлены. Выбранные темы видны выше, и их можно изменить.</p></div>
</form></section></div></section>'''


CONTACT_ICONS = {
    "whatsapp": '<path d="M20.4 11.8a8.4 8.4 0 0 1-12.4 7.4L3 20.5l1.3-4.8A8.4 8.4 0 1 1 20.4 11.8Z"/><path d="M8.3 7.6c-.3-.7-.6-.7-.9-.7h-.7c-.2 0-.7.1-1 .5s-1.3 1.3-1.3 3.1 1.3 3.6 1.5 3.8 2.5 4 6.2 5.4c3.1 1.2 3.8 1 4.5.9s2.3-.9 2.6-1.8.3-1.7.2-1.8-.4-.3-.9-.5-2.3-1.1-2.6-1.2-.6-.2-.8.2-1 1.2-1.2 1.4-.4.3-.8.1a10.2 10.2 0 0 1-3-1.8 11.1 11.1 0 0 1-2.1-2.6c-.2-.4 0-.6.2-.8l.6-.7c.2-.2.3-.4.4-.6s0-.4 0-.6Z"/>',
    "telegram": '<path d="m21.4 3.4-3.2 16.1c-.2 1.1-.8 1.3-1.7.8l-4.8-3.6-2.3 2.2c-.3.3-.5.5-1 .5l.4-4.9 8.9-8.1c.4-.4-.1-.6-.6-.2L6.1 13.3 1.4 11.8c-1-.3-1-1 .2-1.5L20 3.2c.9-.3 1.7.2 1.4.2Z"/>',
    "viber": '<path d="M6.2 3.3c-.7-.2-1.4.1-1.9.7L3 5.7c-.5.7-.7 1.5-.5 2.3 1.4 6.2 6.2 11 12.4 12.4.8.2 1.6 0 2.3-.5l1.7-1.3c.6-.5.9-1.2.7-1.9l-.5-2.1c-.2-.7-.7-1.2-1.4-1.4l-2.6-.7c-.7-.2-1.4 0-1.8.6l-1.2 1.5a13.2 13.2 0 0 1-4.5-4.5l1.5-1.2c.6-.4.8-1.1.6-1.8L9 5c-.2-.7-.7-1.2-1.4-1.4Z"/><path d="M13 4.2a7 7 0 0 1 6.8 6.8M13.2 7a4.2 4.2 0 0 1 4 4"/>',
    "phone": '<path d="M6.6 2.8 9.3 2a1.6 1.6 0 0 1 1.9 1l1.1 3.1a1.6 1.6 0 0 1-.5 1.8L9.9 9.5a14.5 14.5 0 0 0 4.6 4.6l1.6-1.9a1.6 1.6 0 0 1 1.8-.5l3.1 1.1a1.6 1.6 0 0 1 1 1.9l-.8 2.7a2.2 2.2 0 0 1-2.2 1.6A18.7 18.7 0 0 1 3.4 5a2.2 2.2 0 0 1 1.6-2.2Z"/>',
    "email": '<rect x="2.5" y="4.5" width="19" height="15" rx="2"/><path d="m3.5 6 8.5 7 8.5-7"/>',
    "question": '<path d="M20 11.5a7.5 7.5 0 0 1-8 7.5 9 9 0 0 1-3.5-.7L4 20l1.1-3.6A7.1 7.1 0 0 1 4 12c0-4.1 3.6-7.5 8-7.5s8 3.1 8 7Z"/><path d="M9.7 9.5a2.4 2.4 0 1 1 3.9 1.9c-1 .8-1.6 1.1-1.6 2.2m0 2.5h.01"/>',
}


def contact_icon(name: str) -> str:
    stroke = name in ("whatsapp", "viber", "email", "question")
    style = ' fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"' if stroke else ' fill="currentColor"'
    markup = re.sub(r'<path\b([^>]*)/>', r'<path\1></path>', CONTACT_ICONS[name])
    markup = re.sub(r'<rect\b([^>]*)/>', r'<rect\1></rect>', markup)
    return f'<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"{style}>{markup}</svg>'


def top_contact_bar(page: str) -> str:
    messengers = [
        ("whatsapp", "WhatsApp", "https://api.whatsapp.com/send?phone=4917643313426"),
        ("telegram", "Telegram", "https://t.me/heiratendanemark"),
        ("viber", "Viber", "https://viber.me/4917643313426"),
    ]
    links = "".join(
        f'<span class="top-contact-item"><a class="top-contact-link contact-{name}" href="{href}" target="_blank" rel="noopener noreferrer" aria-label="Написать в {label}" title="{label}">{contact_icon(name)}<span class="sr-only">{label}</span></a></span>'
        for name, label, href in messengers
    )
    return f'''<div class="topline"><div class="shell">
<a class="topline-phone" href="tel:+4917643313426" aria-label="Позвонить BINELI: +49 176 4331 3426">{contact_icon("phone")}<span>+49 176 4331 3426</span></a>
<button class="review-mode-top" type="button" data-review-toggle aria-pressed="true">Режим согласования</button>
<nav class="top-contact-links" aria-label="Мессенджеры BINELI">{links}</nav>
</div></div>'''


CONTACT_CHANNELS = {
    "whatsapp": ("WhatsApp", "https://api.whatsapp.com/send?phone=4917643313426", "Написать в WhatsApp", True),
    "telegram": ("Telegram", "https://t.me/heiratendanemark", "Открыть Telegram", True),
    "viber": ("Viber", "https://viber.me/4917643313426", "Открыть Viber", True),
    "phone": ("Телефон", "tel:+4917643313426", "Позвонить BINELI", False),
    "email": ("Электронная почта", "mailto:mail@bineli.de", "Написать на электронную почту BINELI", False),
}


def contact_channel_links(*names: str) -> str:
    links = []
    for name in names or CONTACT_CHANNELS:
        label, href, _, _ = CONTACT_CHANNELS[name]
        links.append(
            f'<li><a class="contact-choice contact-choice-{name}" href="{href}">'
            f'<span class="contact-choice-logo">{contact_icon(name)}</span><span>{label}</span></a></li>'
        )
    return "".join(links)


def safe_contact_widget(page: str) -> str:
    topic = "Общий вопрос"
    link_items = []
    for name in ("whatsapp", "phone", "telegram", "viber", "email"):
        label, href, aria, external = CONTACT_CHANNELS[name]
        external_attrs = ' target="_blank" rel="noopener noreferrer"' if external else ""
        link_items.append(f'<div class="contact-dock-item"><a class="contact-dock-link contact-{name}" href="{href}" aria-label="{aria}" title="{label}"{external_attrs}>{contact_icon(name)}<span class="sr-only">{label}</span></a></div>')
    link_html = "".join(link_items)
    return f'''<aside class="contact-widget contact-dock" data-component-id="contact-widget" aria-label="Связь с BINELI">
<div class="contact-widget-menu contact-dock-list" id="contact-widget-menu">
{link_html}
<div class="contact-dock-item"><button class="contact-dock-link contact-question" type="button" data-open-f04 data-topic="{topic}" data-action-purpose="Открывает короткую форму F04: вопрос и один контакт для ответа." aria-label="Задать вопрос" title="Задать вопрос">{contact_icon("question")}<span class="sr-only">Задать вопрос</span></button></div>
</div></aside>
<dialog class="contact-dialog" id="contact-dialog" aria-labelledby="contact-dialog-title"><div class="dialog-inner"><button class="dialog-close" type="button" data-dialog-close aria-label="Закрыть форму вопроса">Закрыть</button><p class="eyebrow">F04 · обратная связь</p><h2 id="contact-dialog-title">Задайте вопрос</h2><p data-dialog-topic>Тема: общий вопрос</p><p>Вопрос и один контакт для ответа · 1 экран · 3 обязательных поля, имя необязательно.</p>{f04_form("f04-modal")}</div></dialog>
'''


def add_shared_chrome(source: str, page: str) -> str:
    source = source.replace(
        '<span>BINELI<small>Грузия · Израиль</small>', '<span>BINELI<small>Браки в Грузии</small>', 1
    )
    source = re.sub(r'<a\b[^>]*class="[^"]*mobile-cta[^"]*"[^>]*>.*?</a>', "", source, flags=re.I | re.S)
    source = re.sub(r'<div class="topline"><div class="shell">.*?</div></div>', top_contact_bar(page), source, count=1, flags=re.S)
    source = source.replace(
        '<button class="menu-toggle"', '<span class="site-header-title">Бракосочетание в Грузии</span><button class="menu-toggle"', 1
    )
    if "id=\"contact-widget\"" not in source and "class=\"contact-widget\"" not in source:
        source = source.replace("</body>", safe_contact_widget(page) + "</body>")
    return source


VOID_TAGS = {"area", "base", "br", "col", "embed", "hr", "img", "input", "link", "meta", "param", "source", "track", "wbr"}


class RegistryAnnotator(HTMLParser):
    """Add stable internal IDs and static yellow labels to interactive controls."""

    def __init__(self, source: str, page: str, manifest: dict):
        super().__init__(convert_charrefs=False)
        self.source = source
        self.page = page
        self.manifest = manifest
        self.output: list[str] = []
        self.stack: list[dict] = []
        self.active: list[dict] = []
        self.occurrences: dict[str, int] = {}
        self.records: list[dict] = []

    def context(self, key: str) -> str:
        return next((entry.get(key) for entry in reversed(self.stack) if entry.get(key)), "")

    def current_form(self) -> tuple[str, str]:
        for entry in reversed(self.stack):
            if entry.get("form_id"):
                return entry["form_id"], entry.get("form_mode", "")
        return "", ""

    def ignored(self, attrs: dict) -> bool:
        return attrs.get("data-control-ignore") is not None or any(item.get("ignored") for item in self.stack)

    def category(self, tag: str, attrs: dict) -> str:
        if tag == "a":
            classes = set((attrs.get("class") or "").split())
            href = attrs.get("href", "")
            scheme = urlsplit(href).scheme
            external_contact = any(domain in href for domain in ("whatsapp.com", "t.me/"))
            if (attrs.get("data-registry-category") == "B" or classes.intersection({"button", "mobile-cta"})
                    or scheme in ("tel", "mailto") or external_contact or "data-open-f04" in attrs):
                return "B"
            return "L"
        if tag in ("button", "summary", "select", "textarea"):
            return "B"
        if tag == "input" and (attrs.get("type") or "text").lower() not in ("hidden", "password"):
            return "B"
        if attrs.get("role") == "tab":
            return "B"
        return ""

    def action_type(self, tag: str, attrs: dict, form_id: str) -> str:
        href = attrs.get("href", "")
        if href.startswith("mailto:"):
            return "mailto"
        if href.startswith("tel:"):
            return "tel"
        if tag == "a":
            route = urlsplit(href)
            if route.scheme:
                return "external"
            if posixpath.basename(route.path).lower() == "documents.html":
                return {"plan": "form-page", "check": "form-page", "estimate": "form-page"}.get(parse_qs(route.query).get("mode", ["plan"])[0], "form-page")
            if route.fragment:
                return "anchor"
            return "page"
        if "data-print" in attrs:
            return "print"
        if "data-open-f04" in attrs:
            return "form-modal"
        if attrs.get("type") == "submit":
            return "submit"
        if "data-search" in attrs or "data-filter" in attrs or "data-registry-search" in attrs:
            return "filter"
        if "data-reset" in attrs:
            return "reset"
        if "data-selection-reset" in attrs:
            return "reset"
        if "data-registry-tab" in attrs:
            return "toggle"
        if tag == "input" or tag == "select" or tag == "textarea":
            return "field"
        if tag == "summary":
            return "toggle"
        if "data-step-next" in attrs or "data-step-back" in attrs:
            return "form-step"
        if "data-edit-step" in attrs:
            return "form-edit"
        if attrs.get("data-city") is not None or attrs.get("data-pkg") is not None or attrs.get("data-registry-tab") is not None:
            return "toggle"
        if "data-menu" in attrs or "data-review-toggle" in attrs or "data-contact-toggle" in attrs:
            return "toggle"
        return "toggle" if tag == "button" else ("field" if form_id else "toggle")

    def describe_action(self, tag: str, attrs: dict, action_type: str, label: str, href: str) -> str:
        if attrs.get("data-action-purpose"):
            return attrs["data-action-purpose"]
        if attrs.get("data-city") in CITY_NAMES:
            return f"Переключает содержимое на город {CITY_NAMES[attrs['data-city']]} на текущей странице."
        if attrs.get("data-pkg") in PACKAGE_NAMES:
            return f"Выбирает пакет «{PACKAGE_NAMES[attrs['data-pkg']]}» для отдельного запроса расчёта."
        if "data-step-next" in attrs:
            return "Проверяет обязательные поля текущего шага и, если они заполнены, открывает следующий шаг."
        if "data-step-back" in attrs:
            return "Возвращает к предыдущему шагу; введённые значения остаются на странице."
        if "data-edit-step" in attrs:
            return f"Возвращает к шагу {int(attrs['data-edit-step']) + 1}, чтобы изменить резюме."
        if "data-contact-toggle" in attrs:
            return "Раскрывает подтверждённые каналы связи и запуск короткой формы F04."
        if "data-review-toggle" in attrs:
            return "Переключает режим согласования и вид посетителя."
        if "data-menu" in attrs:
            return "Открывает или закрывает главную навигацию."
        if "data-print" in attrs:
            return "Открывает системный диалог печати памятки."
        if "data-search" in attrs or "data-filter" in attrs:
            return "Фильтрует материалы блога по тексту или категории."
        if "data-reset" in attrs:
            return "Сбрасывает фильтры блога и показывает все материалы."
        if "data-selection-reset" in attrs:
            return "Сбрасывает выбранные город и пакет расчёта."
        if "data-registry-tab" in attrs:
            return f"Переключает реестр на вкладку {attrs['data-registry-tab']}."
        if tag == "summary":
            return f"Раскрывает или сворачивает раздел «{label or 'подробности'}»."
        if "data-open-f04" in attrs:
            return f"Открывает короткую форму F04 по теме «{attrs.get('data-topic', 'общий вопрос')}»."
        if action_type == "submit":
            return f"Проверяет поля {attrs.get('data-form-id', 'текущей')} формы и показывает демонстрационный результат без отправки."
        if action_type == "form-page":
            return f"Открывает форму {attrs.get('data-route-form', 'на следующей странице')} без передачи личных данных в адресе."
        if action_type == "field":
            return f"Поле формы: {label or attrs.get('name', 'ввод данных')}."
        if href:
            return f"Открывает адрес {href}."
        return label or action_type

    def stable_id(self, category: str, tag: str, attrs: dict, parent_id: str, text_hint: str) -> tuple[str, str]:
        special = attrs.get("data-registry-key") or attrs.get("id") or attrs.get("name") or attrs.get("data-form-id")
        if tag == "a":
            semantic = attrs.get("data-registry-semantic") or attrs.get("href", "")
        elif special:
            semantic = special
        else:
            semantic = next((attrs.get(k) for k in ("data-event", "data-action-purpose", "data-city", "data-pkg", "data-menu", "aria-label", "value") if attrs.get(k)), "")
            if not semantic:
                semantic = text_hint
        section = self.context("section") or self.context("special")
        base = "|".join((category, self.page, section, parent_id, tag, semantic.strip().lower()))
        occurrence = self.occurrences.get(base, 0) + 1
        self.occurrences[base] = occurrence
        signature = f"{base}|{occurrence}"
        ids = self.manifest["ids"]
        if signature not in ids:
            family = "button" if category == "B" else "link"
            number = int(self.manifest[f"next_{family}"])
            ids[signature] = f'{"B" if category == "B" else "L"}{number:04d}'
            self.manifest[f"next_{family}"] = number + 1
        return ids[signature], signature

    def badge_html(self, rec: dict) -> str:
        ident = rec["instance_id"]
        return f'<span class="control-badge" aria-hidden="true">{ident}</span>'

    def handle_starttag(self, tag, attrs_list):
        attrs = {key: value for key, value in attrs_list}
        inherited = {
            "ignored": self.ignored(attrs),
            "section": self.context("section"),
            "special": self.context("special"),
            "details": self.context("details"),
            "state": dict(self.stack[-1].get("state", {})) if self.stack else {},
            "form_id": self.context("form_id"),
            "form_mode": self.context("form_mode"),
            "record": None,
            "badge": "",
            "tag": tag,
        }
        if tag == "section":
            inherited["section"] = attrs.get("id") or attrs.get("data-form-mode") or attrs.get("data-section") or inherited["section"]
        if tag in ("header", "footer", "main", "nav", "dialog", "aside"):
            inherited["special"] = attrs.get("data-component-id") or attrs.get("id") or tag
        if tag == "details":
            inherited["details"] = attrs.get("id") or inherited["details"]
        if attrs.get("role") == "tabpanel":
            label_id = attrs.get("aria-labelledby", "")
            city_id = label_id.removeprefix("city-tab-")
            if city_id in CITY_NAMES:
                inherited["state"]["city"] = city_id
        if tag == "form":
            inherited["form_id"] = attrs.get("data-form-id", "")
            inherited["form_mode"] = self.context("section")
        category = self.category(tag, attrs) if not self.ignored(attrs) else ""
        raw = self.get_starttag_text()
        if category:
            form_id, form_mode = self.current_form()
            form_id = attrs.get("data-route-form") or form_id
            if "data-open-f04" in attrs:
                form_id = "F04"
            inherited["form_id"] = form_id
            inherited["form_mode"] = form_mode
            text_hint = attrs.get("aria-label") or attrs.get("title") or attrs.get("value") or attrs.get("name") or ""
            registry_id, signature = self.stable_id(category, tag, attrs, self.context("details") or form_id, text_hint)
            action_kind = self.action_type(tag, attrs, form_id)
            purpose = self.describe_action(tag, attrs, action_kind, attrs.get("aria-label") or text_hint, attrs.get("href", ""))
            raw = set_attr(raw, "data-instance-id", registry_id)
            href = attrs.get("href", "")
            target_page = self.page
            if tag == "a" and href and not urlsplit(href).scheme:
                target_page = posixpath.normpath(posixpath.join(posixpath.dirname(self.page), urlsplit(href).path))
                if target_page == ".":
                    target_page = self.page
            special = inherited["special"]
            position = "header" if special == "main-nav" else (special if special in ("header", "footer", "nav", "dialog", "aside", "contact-widget") else (inherited["section"] or "main"))
            if attrs.get("data-component-id"):
                component = attrs["data-component-id"]
            elif form_id:
                component = f"{form_id}:{tag}:{attrs.get('name') or attrs.get('data-step-next') or attrs.get('data-step-back') or attrs.get('data-edit-step') or 'action'}"
            elif position == "header" and tag == "a" and posixpath.basename(urlsplit(href).path).lower() == "documents.html":
                component = "header-lead"
            elif position == "header" and tag == "a":
                component = "header-navigation:" + urlsplit(href).path
            elif position == "footer" and tag == "a":
                component = "footer-navigation:" + urlsplit(href).path
            else:
                component = f"{self.page}:{inherited['section']}:{tag}:{attrs.get('data-city') or attrs.get('data-pkg') or attrs.get('name') or attrs.get('data-event') or 'action'}"
            priority = "Основная" if "button-primary" in (attrs.get("class") or "").split() else ("Вторичная" if "button" in (attrs.get("class") or "").split() else "Служебная")
            style = "primary fill" if priority == "Основная" else ("secondary outline" if priority == "Вторичная" else "text/control")
            params = parse_qs(urlsplit(href).query) if href else {}
            context = {key: values[0] for key, values in params.items() if key in ("city", "package", "source", "topic") and values}
            if attrs.get("data-topic"):
                context["topic"] = attrs["data-topic"]
            rec = {
                "instance_id": registry_id,
                "signature": signature,
                "component_id": component,
                "page": self.page,
                "block": inherited["section"] or inherited["special"] or "body",
                "position": position,
                "text": text_hint,
                "revised_text": text_hint,
                "tag": tag,
                "type": action_kind,
                "destination": href or ("JavaScript: " + (attrs.get("data-action-purpose") or attrs.get("data-event") or attrs.get("data-action") or tag)),
                "result": purpose or action_kind,
                "form_id": form_id,
                "form_mode": form_mode,
                "form_parameters": context,
                "state": inherited["state"],
                "caption": attrs.get("data-caption", ""),
                "priority": priority,
                "style": style,
                "context": context,
                "analytics": "Не подключена; регистрация действий не выполняется.",
                "verification": "Точная цель считана из итоговой HTML-разметки; браузерная проверка указана в qa-report.md.",
                "_text_parts": [],
                "_is_badged": category == "B",
            }
            self.records.append(rec)
            self.active.append(rec)
            inherited["record"] = rec
            inherited["badge"] = category == "B"
        self.output.append(raw)
        if tag not in VOID_TAGS:
            self.stack.append(inherited)
        elif inherited["record"]:
            rec = inherited["record"]
            rec["text"] = rec["text"] or attrs.get("aria-label") or attrs.get("name") or "Поле ввода"
            rec["revised_text"] = rec["text"]
            if rec in self.active:
                self.active.remove(rec)
            if inherited["badge"]:
                self.output.append(self.badge_html(rec))

    def handle_startendtag(self, tag, attrs_list):
        self.handle_starttag(tag, attrs_list)
        if tag not in VOID_TAGS:
            self.handle_endtag(tag)

    def handle_endtag(self, tag):
        if (tag == "summary" and self.context("details") in ("hero-consultation", "company-consultation")
                and self.stack[-1]["tag"] == "summary" and self.stack[-1]["badge"]):
            self.output.append(self.badge_html(self.stack[-1]["record"]))
            self.stack[-1]["badge"] = False
        self.output.append(f"</{tag}>")
        match_index = next((i for i in range(len(self.stack) - 1, -1, -1) if self.stack[i]["tag"] == tag), -1)
        if match_index < 0:
            return
        ended = self.stack[match_index:]
        self.stack = self.stack[:match_index]
        for entry in ended:
            rec = entry.get("record")
            if rec:
                if rec in self.active:
                    self.active.remove(rec)
                rec["text"] = rec["text"] or re.sub(r"\s+", " ", " ".join(rec["_text_parts"])).strip()
                rec["revised_text"] = rec["text"]
                if rec["result"] == rec["type"] or (rec["tag"] == "summary" and "подробности" in rec["result"]):
                    rec["result"] = f"Активирует элемент «{rec['text'] or rec['type']}»."
                rec.pop("_text_parts", None)
                rec.pop("_is_badged", None)
                if entry["tag"] == tag:
                    if entry.get("badge"):
                        self.output.append(self.badge_html(rec))

    def handle_data(self, data):
        self.output.append(data)
        for record in self.active:
            record["_text_parts"].append(data)

    def handle_entityref(self, name):
        raw = f"&{name};"
        self.output.append(raw)
        for record in self.active:
            record["_text_parts"].append(html.unescape(raw))

    def handle_charref(self, name):
        raw = f"&#{name};"
        self.output.append(raw)
        for record in self.active:
            record["_text_parts"].append(html.unescape(raw))

    def handle_comment(self, data):
        self.output.append(f"<!--{data}-->")

    def handle_decl(self, decl):
        self.output.append(f"<!{decl}>")

    def unknown_decl(self, data):
        self.output.append(f"<![{data}]>")

    def close(self):
        super().close()
        for record in self.active:
            record["text"] = record["text"] or " ".join(record["_text_parts"]).strip()
            record["revised_text"] = record["text"]
            record.pop("_text_parts", None)
            record.pop("_is_badged", None)


def annotate_page(source: str, page: str, manifest: dict) -> tuple[str, list[dict]]:
    parser = RegistryAnnotator(source, page, manifest)
    parser.feed(source)
    parser.close()
    return "".join(parser.output), parser.records


QUESTIONS = [
    ("team", "Основатель и команда", "Подтвердить имена, роли, биографии, фотографии, языки и этапы личного участия."),
    ("service-scope", "Объём услуги и результат в Израиле", "Утвердить ответственных, конкретный документальный результат и границы сопровождения; не обещать гражданство или право проживания."),
    ("check-cost", "Первичная проверка", "Подтвердить стоимость и объём первичного разбора; макет не обещает бесплатную полную проверку."),
    ("packages", "Состав пакетов и исключения", "Подтвердить фактические услуги, внешние расходы, единицы расчёта и исключения."),
    ("contacts", "Контакты и мессенджеры", "Подтвердить приём вопросов по Грузии в WhatsApp, Telegram и Viber, привязку Viber Business к номеру, телефон, email, часы и порядок ответа. Время ответа не обещано."),
    ("address", "Адрес и юридическое лицо", "Проверить актуальность Beethovenstraße 14, 22083 Hamburg, юридическое лицо и применимость адреса к направлению Грузии."),
    ("languages", "Языки и доступность связи", "Утвердить языки консультаций и доступность каждого канала для направления Грузии."),
    ("terms", "Договор, переносы и возвраты", "Согласовать оплату, изменение заказа, переносы, отмены, возвраты и обработку оригиналов."),
    ("privacy", "Данные и юридические уведомления", "Определить рабочие основания обработки данных, согласия и безопасный способ передачи документов."),
    ("stories", "Отзывы и истории", "Передать разрешённые истории BINELI, исходные ссылки, дату и подтверждённые факты. Исследовательские отзывы не являются кейсами компании."),
    ("cities", "Города и логистика", "Подтвердить актуальную доступность форматов и услуг в Тбилиси, Кутаиси и Батуми."),
    ("services", "Дополнительные услуги", "Подтвердить исполнителей, результат, единицы расчёта, ограничения и условия замены по фото, образу, транспорту и ужину."),
    ("timing", "Сроки и изменения расписания", "Проверить сроки по фактическому процессу и определить, кто сообщает об изменениях."),
]


def append_service_questions(source: str) -> str:
    labels = {
        "photography": "Уточнить услугу фотографии",
        "beauty": "Уточнить услугу образа",
        "transport": "Уточнить транспорт",
        "dinner": "Уточнить ужин",
        "documents": "Уточнить документальное сопровождение",
    }
    for topic, label in labels.items():
        pattern = re.compile(rf'(<article\b[^>]*\bid="{re.escape(topic)}"[^>]*>.*?)(</article>)', re.S)
        def add(match):
            if "data-open-f04" in match.group(1):
                return match.group(0)
            btn = f'<button class="button button-outline" type="button" data-open-f04 data-topic="{html.escape(label, quote=True)}" data-action-purpose="Открывает F04 по теме: {label}.">{label}</button><small class="action-preview">F04 · 1 экран · вопрос и один контакт · 3 обязательных поля</small>'
            return match.group(1) + btn + match.group(2)
        source = pattern.sub(add, source, count=1)
    return source


def page_label(page: str, source: str) -> str:
    title = re.search(r"<h1\b[^>]*>(.*?)</h1>", source, re.S | re.I)
    if title:
        return text_from_html(title.group(1))
    return page


def mark_review_only_copy(source: str) -> str:
    paragraph = re.compile(r"<p\b([^>]*)>(.*?)</p>", re.S | re.I)

    def mark_internal_eyebrow(match: re.Match) -> str:
        attrs, content = match.group(1), match.group(2)
        classes = re.search(r'\bclass=("([^"]*)"|\'([^\']*)\')', attrs, re.I)
        if not classes or "eyebrow" not in (classes.group(2) or classes.group(3) or "").split():
            return match.group(0)
        label = text_from_html(content)
        if not (re.match(r"^(?:\d{1,2}|F\d{2})\s*[·.]", label, re.I) or re.search(r"\bF\d{2}\s*[·.]", label, re.I)):
            return match.group(0)
        current_classes = (classes.group(2) or classes.group(3) or "").split()
        if "review-only-copy" not in current_classes:
            current_classes.append("review-only-copy")
            quote = '"' if classes.group(2) is not None else "'"
            replacement = "class=" + quote + " ".join(current_classes) + quote
            attrs = attrs[:classes.start()] + replacement + attrs[classes.end():]
        if "data-review-only-copy" not in attrs:
            attrs += " data-review-only-copy"
        return f"<p{attrs}>{content}</p>"

    source = paragraph.sub(mark_internal_eyebrow, source)
    demo_copy = "Начните с короткого описания ситуации. Данные формы в локальном макете никуда не отправляются."
    source = source.replace(f"<p>{demo_copy}</p>", f'<p class="review-only-copy" data-review-only-copy>{demo_copy}</p>')
    return source


def patch_base_page(source: str, page: str) -> str:
    if page == "blog/index.html":
        source = source.replace('<section class="page-hero">', '<section class="page-hero section-dark">', 1)
    if page == "services.html":
        source = append_service_questions(source)
        source = re.sub(r'(<section class="section final-cta".*?href=")documents\.html("[^>]*>)', r'\1documents.html?mode=estimate\2', source, count=1, flags=re.S)
    if page == "packages.html":
        source = re.sub(r'<div class="package-grid"', '<div id="comparison" class="package-grid"', source, count=1)
    if page != "index.html" and 'class="crumbs' not in source:
        title = page_label(page, source)
        parent = None
        if page.startswith("blog/"):
            parent = ("Статьи", "blog/index.html")
        elif page.startswith("packages/"):
            parent = ("Услуги и цены", "packages.html#comparison")
        elif page.startswith("cities/"):
            parent = ("Города", "index.html#cities")
        elif page == "blog/index.html":
            parent = None
        crumbs = local_crumbs(page, title, parent)
        source = source.replace('<main id="main">', '<main id="main">' + crumbs, 1)
    if page == "index.html" and 'id="cities"' not in source:
        source = source.replace('class="city-tabs"', 'id="cities" class="city-tabs"', 1)
    if page == "index.html":
        for city_id, city_name in CITY_NAMES.items():
            source = re.sub(rf'(<div class="city-panel" id="city-panel-{city_id}".*?<a class="text-link"[^>]*>).*?(</a>)', rf'\1Посмотреть свадьбу в {city_name}\2', source, count=1, flags=re.S)
    source = source.replace(
        "<!-- b01-consultation -->",
        '<div class="article-action-block"><a class="button button-primary" '
        'href="../contacts.html#contact-form" data-open-f04 data-topic="Документы для заключения брака в Грузии">'
        'Получить консультацию</a><p>Бесплатно и без обязательств.</p></div>',
        1,
    )
    source = source.replace(
        "<!-- b01-document-list -->",
        '<div class="article-action-block"><a class="button button-primary" '
        'href="../documents.html?mode=plan#plan-form" data-route-form="F01" '
        'data-action-purpose="Открывает анкету для запроса индивидуального списка документов.">'
        'Получить список документов</a><p>Бесплатно и без обязательств.</p></div>',
        1,
    )
    source = source.replace(
        "<!-- b02-consultation -->",
        '<div class="article-action-block"><a class="button button-primary" '
        'href="../contacts.html#contact-form" data-open-f04 data-topic="Повторный брак в Грузии">'
        'Получить консультацию</a><p>Бесплатно и без обязательств.</p></div>',
        1,
    )
    source = source.replace(
        "<!-- b02-document-list -->",
        '<div class="article-action-block"><a class="button button-primary" '
        'href="../documents.html?mode=plan#plan-form" data-route-form="F01" '
        'data-action-purpose="Открывает анкету для запроса индивидуального списка документов.">'
        'Получить список документов</a><p>Бесплатно и без обязательств.</p></div>',
        1,
    )
    source = source.replace(
        "<!-- b03-consultation-intro -->",
        '<div class="article-action-block"><a class="button button-primary" '
        'href="../contacts.html#contact-form" data-open-f04 data-topic="Нет оригинала документа для брака">'
        'Получить бесплатную консультацию</a><p>Бесплатно и без обязательств.</p></div>',
        1,
    )
    source = source.replace(
        "<!-- b03-consultation-end -->",
        '<div class="article-action-block"><a class="button button-primary" '
        'href="../contacts.html#contact-form" data-open-f04 data-topic="Нет оригинала документа для брака">'
        'Получить бесплатную консультацию</a></div>',
        1,
    )
    source = source.replace(
        "<!-- b04-consultation-intro -->",
        '<div class="article-action-block"><a class="button button-primary" '
        'href="../contacts.html#contact-form" data-open-f04 data-topic="Разные имена и фамилии в документах">'
        'Получить бесплатную консультацию</a><p>Бесплатно и без обязательств.</p></div>',
        1,
    )
    source = source.replace(
        "<!-- b04-consultation-end -->",
        '<div class="article-action-block"><a class="button button-primary" '
        'href="../contacts.html#contact-form" data-open-f04 data-topic="Разные имена и фамилии в документах">'
        'Получить бесплатную консультацию</a></div>',
        1,
    )
    source = source.replace(
        "<!-- b05-consultation-intro -->",
        '<div class="article-action-block"><a class="button button-primary" '
        'href="../contacts.html#contact-form" data-open-f04 data-topic="Перевод документов для брака">'
        'Получить бесплатную консультацию</a><p>Бесплатно и без обязательств.</p></div>',
        1,
    )
    source = source.replace(
        "<!-- b05-consultation-end -->",
        '<div class="article-action-block"><a class="button button-primary" '
        'href="../contacts.html#contact-form" data-open-f04 data-topic="Перевод документов для брака">'
        'Получить бесплатную консультацию</a></div>',
        1,
    )
    source = source.replace(
        "<!-- b06-consultation-intro -->",
        '<div class="article-action-block"><a class="button button-primary" '
        'href="../contacts.html#contact-form" data-open-f04 data-topic="Планирование свадьбы и поездки в Грузию">'
        'Получить бесплатную консультацию</a><p>Бесплатно и без обязательств.</p></div>',
        1,
    )
    source = source.replace(
        "<!-- b06-consultation-end -->",
        '<div class="article-action-block"><a class="button button-primary" '
        'href="../contacts.html#contact-form" data-open-f04 data-topic="Планирование свадьбы и поездки в Грузию">'
        'Получить бесплатную консультацию</a></div>',
        1,
    )
    source = source.replace(
        "<!-- b07-consultation-intro -->",
        '<div class="article-action-block"><a class="button button-primary" '
        'href="../contacts.html#contact-form" data-open-f04 data-topic="Брак в Грузии для граждан разных стран">Получить бесплатную консультацию</a><p>Бесплатно и без обязательств.</p></div>',
        1,
    )
    source = source.replace(
        "<!-- b07-documents -->",
        '<div class="article-action-block"><a class="button button-outline" '
        'href="01-documents.html">Какие документы нужны для заключения брака в Грузии?</a></div>',
        1,
    )
    source = source.replace(
        "<!-- b07-consultation-end -->",
        '<div class="article-action-block"><a class="button button-primary" '
        'href="../contacts.html#contact-form" data-open-f04 data-topic="Брак в Грузии для граждан разных стран">Получить бесплатную консультацию</a></div>',
        1,
    )
    source = source.replace(
        "<!-- b08-consultation-intro -->",
        '<div class="article-action-block"><a class="button button-primary" '
        'href="../contacts.html#contact-form" data-open-f04 data-topic="Признание брака в Израиле">Получить бесплатную консультацию</a><p>Бесплатно и без обязательств.</p></div>',
        1,
    )
    source = source.replace(
        "<!-- b08-document-list -->",
        '<div class="article-action-block"><a class="button button-primary" '
        'href="../documents.html?mode=plan#plan-form" data-route-form="F01" data-action-purpose="Открывает анкету для запроса индивидуального списка документов.">Получить список документов</a><p>Бесплатно и без обязательств.</p></div>',
        1,
    )
    source = source.replace(
        "<!-- b08-consultation-end -->",
        '<div class="article-action-block"><a class="button button-primary" '
        'href="../contacts.html#contact-form" data-open-f04 data-topic="Признание брака в Израиле">Получить бесплатную консультацию</a></div>',
        1,
    )
    source = source.replace(
        "<!-- b09-consultation-intro -->",
        '<div class="article-action-block"><a class="button button-primary" '
        'href="../contacts.html#contact-form" data-open-f04 data-topic="Отказ в регистрации брака в Грузии">'
        'Получить бесплатную консультацию</a><p>Бесплатно и без обязательств.</p></div>',
        1,
    )
    source = source.replace(
        "<!-- b09-consultation-end -->",
        '<div class="article-action-block"><a class="button button-primary" '
        'href="../contacts.html#contact-form" data-open-f04 data-topic="Отказ в регистрации брака в Грузии">'
        'Получить бесплатную консультацию</a></div>',
        1,
    )
    source = source.replace(
        "<!-- b10-consultation-intro -->",
        '<div class="article-action-block"><a class="button button-primary" '
        'href="../contacts.html#contact-form" data-open-f04 data-topic="Стоимость свадьбы в Грузии">'
        'Получить бесплатную консультацию</a><p>Бесплатно и без обязательств.</p></div>',
        1,
    )
    source = source.replace(
        "<!-- b10-consultation-end -->",
        '<div class="article-action-block"><a class="button button-primary" '
        'href="../contacts.html#contact-form" data-open-f04 data-topic="Стоимость свадьбы в Грузии">'
        'Получить бесплатную консультацию</a></div>',
        1,
    )
    source = source.replace(
        "<!-- b11-consultation-intro -->",
        '<div class="article-action-block"><a class="button button-primary" '
        'href="../contacts.html#contact-form" data-open-f04 data-topic="Самостоятельная организация свадьбы в Грузии">'
        'Получить бесплатную консультацию</a><p>Бесплатно и без обязательств.</p></div>',
        1,
    )
    source = source.replace(
        "<!-- b11-consultation-end -->",
        '<div class="article-action-block"><a class="button button-primary" '
        'href="../contacts.html#contact-form" data-open-f04 data-topic="Самостоятельная организация свадьбы в Грузии">'
        'Получить бесплатную консультацию</a></div>',
        1,
    )
    source = source.replace(
        "<!-- b12-consultation-intro -->",
        '<div class="article-action-block"><a class="button button-primary" '
        'href="../contacts.html#contact-form" data-open-f04 data-topic="Выбор свадебного формата в Грузии">'
        'Получить бесплатную консультацию</a><p>Бесплатно и без обязательств.</p></div>',
        1,
    )
    source = source.replace(
        "<!-- b12-consultation-end -->",
        '<div class="article-action-block"><a class="button button-primary" '
        'href="../contacts.html#contact-form" data-open-f04 data-topic="Выбор свадебного формата в Грузии">'
        'Получить бесплатную консультацию</a></div>',
        1,
    )
    source = source.replace(
        "<!-- b13-consultation-intro -->",
        '<div class="article-action-block"><a class="button button-primary" '
        'href="../contacts.html#contact-form" data-open-f04 data-topic="Язык свадебной церемонии в Грузии">'
        'Получить бесплатную консультацию</a><p>Бесплатно и без обязательств.</p></div>',
        1,
    )
    source = source.replace(
        "<!-- b13-consultation-end -->",
        '<div class="article-action-block"><a class="button button-primary" '
        'href="../contacts.html#contact-form" data-open-f04 data-topic="Язык свадебной церемонии в Грузии">'
        'Получить бесплатную консультацию</a></div>',
        1,
    )
    source = source.replace(
        "<!-- b13-photo-civil -->",
        '<figure class="published-article-photo">'
        '<img src="../assets/images/b13-civil-registration.png" width="1536" height="1024" loading="lazy" alt="Пара, регистратор и переводчик за столом в современном учреждении">'
        '<figcaption>Официальная регистрация с переводчиком · иллюстрация</figcaption></figure>',
        1,
    )
    source = source.replace(
        "<!-- b13-photo-ceremony -->",
        '<figure class="published-article-photo">'
        '<img src="../assets/images/b13-wedding-ceremony.png" width="1536" height="1024" loading="lazy" alt="Свадебная церемония с гостями и цветочной аркой на фоне гор">'
        '<figcaption>Торжественная свадебная церемония · иллюстрация</figcaption></figure>',
        1,
    )
    source = source.replace(
        "<!-- b14-consultation-intro -->",
        '<div class="article-action-block"><a class="button button-primary" '
        'href="../contacts.html#contact-form" data-open-f04 data-topic="Фотограф, макияж и свадебный образ">'
        'Получить бесплатную консультацию</a><p>Бесплатно и без обязательств.</p></div>',
        1,
    )
    source = source.replace(
        "<!-- b14-consultation-end -->",
        '<div class="article-action-block"><a class="button button-primary" '
        'href="../contacts.html#contact-form" data-open-f04 data-topic="Фотограф, макияж и свадебный образ">'
        'Получить бесплатную консультацию</a></div>',
        1,
    )
    source = source.replace(
        "<!-- b14-photo-couple -->",
        '<figure class="published-article-photo" style="max-width: 544px">'
        '<img src="../assets/images/b14-tbilisi-wedding-couple.jpg" width="544" height="782" loading="lazy" alt="Молодожёны на винтовой лестнице среди балконов Старого Тбилиси">'
        '<figcaption>Свадебная пара в Старом Тбилиси · <a href="https://commons.wikimedia.org/wiki/File:Old_Tbilisi._Wedding_couple.jpg">Ekkatterrinna</a> · '
        '<a href="https://creativecommons.org/licenses/by-sa/4.0/">CC BY-SA 4.0</a></figcaption></figure>',
        1,
    )
    source = source.replace(
        "<!-- b14-photo-bride -->",
        '<figure class="published-article-photo">'
        '<img src="../assets/images/b14-georgian-bridal-portrait.jpg" width="800" height="533" loading="lazy" alt="Чёрно-белый портрет невесты с букетом и свадебной причёской">'
        '<figcaption>Свадебный портрет невесты · <a href="https://commons.wikimedia.org/wiki/File:Georgian_bride_in_church.jpg">Paata Vardanashvili</a> · '
        '<a href="https://creativecommons.org/licenses/by/2.0/">CC BY 2.0</a></figcaption></figure>',
        1,
    )
    source = source.replace(
        "<!-- b14-photo-wedding -->",
        '<figure class="published-article-photo">'
        '<img src="../assets/images/b14-georgian-wedding.jpg" width="1920" height="1440" loading="lazy" alt="Молодожёны со свечами во время венчания в Грузии">'
        '<figcaption>Свадебная церемония в Грузии · <a href="https://commons.wikimedia.org/wiki/File:Georgian_wedding.jpg">Fabrice M</a> · '
        '<a href="https://creativecommons.org/licenses/by-sa/2.0/">CC BY-SA 2.0</a></figcaption></figure>',
        1,
    )
    source = source.replace(
        "<!-- b15-consultation-intro -->",
        '<div class="article-action-block"><a class="button button-primary" '
        'href="../contacts.html#contact-form" data-open-f04 data-topic="Организация свадебного дня в Грузии">'
        'Получить бесплатную консультацию</a><p>Бесплатно и без обязательств.</p></div>',
        1,
    )
    source = source.replace(
        "<!-- b15-consultation-end -->",
        '<div class="article-action-block"><a class="button button-primary" '
        'href="../contacts.html#contact-form" data-open-f04 data-topic="Организация свадебного дня в Грузии">'
        'Получить бесплатную консультацию</a></div>',
        1,
    )
    source = source.replace(
        "<!-- b16-consultation-intro -->",
        '<div class="article-action-block"><a class="button button-primary" '
        'href="../contacts.html#contact-form" data-open-f04 data-topic="Выбор города для свадьбы в Грузии">'
        'Получить бесплатную консультацию</a><p>Бесплатно и без обязательств.</p></div>',
        1,
    )
    source = source.replace(
        "<!-- b16-consultation-end -->",
        '<div class="article-action-block"><a class="button button-primary" '
        'href="../contacts.html#contact-form" data-open-f04 data-topic="Выбор города для свадьбы в Грузии">'
        'Получить бесплатную консультацию</a></div>',
        1,
    )
    source = rewrite_form_links(source, page)
    source = strengthen_document_check_ctas(source, page)
    source = mark_review_only_copy(source)
    return add_shared_chrome(source, page)


def load_manifest(path: Path) -> dict:
    if path.exists():
        try:
            old = json.loads(path.read_text(encoding="utf-8"))
            ids = old.get("ids")
            if isinstance(ids, dict) and "next_button" in old and "next_link" in old:
                return {"schema": 1, "next_button": int(old["next_button"]), "next_link": int(old["next_link"]), "ids": ids}
        except (ValueError, OSError, TypeError):
            pass
    return {"schema": 1, "next_button": 1, "next_link": 1, "ids": {}}


def write_project_docs(root: Path, plans: dict) -> None:
    content_map = [
        "# BINELI — карта обновлённого макета", "", "Основа: исходное утверждённое ТЗ и актуальное задание `BINELI_Codex_revision_UX_articles.md`. Структура сайта и первый экран сохранены.", "",
        "## Главные маршруты", "", "- Главный экран: бракосочетание в Грузии с подтверждением брака в Израиле.", "- F01: `documents.html?mode=plan#plan-form` — персональный поток вопросов по одному, с условными ветками, выбором языка и итоговой проверкой ответов.", "- F05: `index.html#home-request` — короткая заявка под семью этапами, только имя, канал, контакт и необязательный вопрос.", "- F06: `index.html#additional-services` — отдельная форма консультации по выбранным статьям; темы можно добавить и убрать до отправки.", "- Общая памятка: `guide.html` — открывается сразу, без контактов.", "- F02: `documents.html?mode=check#check-form` — один экран, вопрос о готовом комплекте, файлы не нужны.", "- F03: `documents.html?mode=estimate#estimate-form` — два шага, предварительный расчёт города/пакета/формата.", "- F04: встроенная форма на `about.html` и `contacts.html`, модальная из постоянного виджета и услуг.", "- Пакеты и города остаются отдельными страницами; выбор виден и изменяем.", "",
        "## Статьи B01–B16", "", "В каждой статье: аудитория, цель, лид, источник темы, семь карточек P01–P07 с якорями и точными смысловыми переходами, CTA с описанием формы, старый текст внизу как предварительный и последние полезные материалы.", "",
    ]
    for ident, item in plans.items():
        content_map.append(f'### {ident}. {item["title"]}')
        content_map.append("")
        content_map.append(f'- Аудитория: {item["audience"]}')
        content_map.append(f'- Цель: {item["goal"]}')
        content_map.append(f'- Файл: `{item["file"]}` · {item["primary_form"]}: {item["primary_action"]}')
        content_map.append("- Абзацные планы и конкретные переходы смотрите на странице; ID: `#p01`–`#p07`.")
        content_map.append("")
    (root / "content-map.md").write_text("\n".join(content_map), encoding="utf-8")
    readme = """# BINELI — локальный HTML-макет

## Запуск

Откройте `index.html` двойным щелчком. Для проверки через локальный сервер запустите `python -m http.server 8000` из этой папки и откройте `http://localhost:8000/`.

## Что внутри

- 40 локальных HTML-страниц: главная, услуги и цены, три города, каталог дополнений, восемь тематических страниц и существующие разделы и статьи.
- Каталог начинается на `packages.html`. Рабочие тарифы, составы и дополнения редактируются в `catalog_data.py`, тематические страницы — в `catalog_topics.py`.
- F01–F07 и расчёт в каталоге работают в демонстрационном режиме. Формы сохраняют данные только на открытой странице и ничего не отправляют.
- F01 — до 16 вопросов по одному, условные вопросы о завершении предыдущего брака, выбор даты/диапазона/без даты, резюме с возвратом к ответу и RU/HE/EN с RTL. Переводы локальные: `assets/data/intake-i18n.json`.
- Общая памятка открывается без контактов. Обычный вопрос в F04 не требует семейной истории.
- `assets/css/styles.css` — дизайн; `assets/css/ux_revision.css` — дополнения доработки; `assets/js/main.js` — работа макета; `assets/js/ux_revision.js` — исходник логики.
- The build preserves assigned B/L label numbers.
- Yellow B/L labels are static and visible in agreement mode.
- `SITE_REVISION_HISTORY.md` — единый журнал запросов, принятых решений, точных текстов, ID, файлов проекта и оставшихся пунктов для ТЗ.
- `content-map.md` описывает страницы и статьи; `qa-report.md` разделяет проверенные пункты, ограничения и вопросы к согласованию.

## Сборка

- The build preserves assigned B/L label numbers.

## Ограничения

Это локальный прототип без реальной отправки заявок, CRM, оплаты, аналитики и загрузки документов. Внешние контактные ссылки при нажатии откроют WhatsApp, Telegram, телефон или почту. Telegram по направлению Грузии требует подтверждения. В макете нет вымышленных цен, отзывов, сотрудников, юридических гарантий или сроков ответа.
- control-number-map.json is an internal mapping that preserves label numbers; it is not a user-facing registry.
"""
    (root / "README.md").write_text(readme, encoding="utf-8")
    qa_lines = [
        "# QA-\u043e\u0442\u0447\u0451\u0442",
        "",
        "## \u041f\u0440\u043e\u0432\u0435\u0440\u0435\u043d\u043e \u043f\u0440\u0438 \u0441\u0431\u043e\u0440\u043a\u0435",
        "",
        "- \u041f\u0435\u0440\u0435\u0441\u0431\u043e\u0440\u043a\u0430 `python build_site.py` \u0441\u043e\u0437\u0434\u0430\u0451\u0442 33 HTML-\u0441\u0442\u0440\u0430\u043d\u0438\u0446\u044b, 16 \u0441\u0442\u0430\u0442\u0435\u0439, 3 \u0433\u043e\u0440\u043e\u0434\u0430 \u0438 3 \u043f\u0430\u043a\u0435\u0442\u0430.",
        "- \u041f\u0440\u043e\u0432\u0435\u0440\u0435\u043d\u044b \u043b\u043e\u043a\u0430\u043b\u044c\u043d\u044b\u0435 \u0446\u0435\u043b\u0438 \u0441\u0441\u044b\u043b\u043e\u043a \u0438 \u044f\u043a\u043e\u0440\u0435\u0439, \u0432\u043a\u043b\u044e\u0447\u0430\u044f `#p01`\u2013`#p07` \u043d\u0430 \u0432\u0441\u0435\u0445 16 \u0441\u0442\u0430\u0442\u044c\u044f\u0445.",
        "- Yellow B/L numbers are static labels without clicks, hints, or a registry.",
        "- \u041f\u043b\u0430\u043d\u044b 16 \u0441\u0442\u0430\u0442\u0435\u0439 \u0438\u043c\u0435\u044e\u0442 \u043f\u043e 7 \u0430\u0431\u0437\u0430\u0446\u043d\u044b\u0445 \u043f\u043b\u0430\u043d\u043e\u0432 \u0438 \u043f\u043e 3 \u043f\u043e\u043b\u0435\u0437\u043d\u044b\u0445 \u043c\u0430\u0442\u0435\u0440\u0438\u0430\u043b\u0430; \u0441\u0442\u0430\u0440\u044b\u0435 \u0442\u0435\u043a\u0441\u0442\u044b \u0441\u043e\u0445\u0440\u0430\u043d\u0435\u043d\u044b \u043a\u0430\u043a \u0447\u0435\u0440\u043d\u043e\u0432\u0438\u043a\u0438.",
        "",
        "## \u041f\u0440\u043e\u0432\u0435\u0440\u0435\u043d\u043e \u0432 Chromium \u043f\u043e `file://`",
        "",
        "- \u041e\u0442\u043a\u0440\u044b\u0442\u044b \u0432\u0441\u0435 33 \u0432\u043b\u043e\u0436\u0435\u043d\u043d\u044b\u0435 \u0438 \u0433\u043b\u0430\u0432\u043d\u044b\u0435 HTML-\u0441\u0442\u0440\u0430\u043d\u0438\u0446\u044b; \u043e\u0448\u0438\u0431\u043e\u043a JavaScript \u043d\u0435\u0442, \u0437\u0430\u0433\u043e\u043b\u043e\u0432\u043e\u043a H1 \u043d\u0430\u0439\u0434\u0435\u043d \u043d\u0430 \u043a\u0430\u0436\u0434\u043e\u0439.",
        "- \u0428\u0438\u0440\u0438\u043d\u0430 360/390/768 px \u043f\u0440\u043e\u0432\u0435\u0440\u0435\u043d\u0430 \u043d\u0430 \u0433\u043b\u0430\u0432\u043d\u043e\u0439, \u0444\u043e\u0440\u043c\u0430\u0445, \u043e\u0431 \u043a\u043e\u043c\u043f\u0430\u043d\u0438\u0438, \u043a\u043e\u043d\u0442\u0430\u043a\u0442\u0430\u0445, \u0431\u043b\u043e\u0433\u0435, \u0440\u0435\u0435\u0441\u0442\u0440\u0435, \u0441\u0442\u0440\u0430\u043d\u0438\u0446\u0435 \u0433\u043e\u0440\u043e\u0434\u0430, \u043f\u0430\u043a\u0435\u0442\u043e\u0432 \u0438 \u0441\u0442\u0430\u0442\u044c\u0435; \u043e\u0441\u0442\u0430\u043b\u044c\u043d\u044b\u0435 \u0441\u0442\u0440\u0430\u043d\u0438\u0446\u044b \u043f\u0440\u043e\u0432\u0435\u0440\u0435\u043d\u044b \u043f\u0440\u0438 390 px. \u0413\u043e\u0440\u0438\u0437\u043e\u043d\u0442\u0430\u043b\u044c\u043d\u043e\u0433\u043e \u043f\u0435\u0440\u0435\u043f\u043e\u043b\u043d\u0435\u043d\u0438\u044f \u043d\u0435\u0442.",
        "- F01: \u043e\u0434\u0438\u043d \u0432\u043e\u043f\u0440\u043e\u0441 \u043d\u0430 \u044d\u043a\u0440\u0430\u043d\u0435, \u0432\u0435\u0442\u0432\u043b\u0435\u043d\u0438\u044f \u043f\u0440\u0435\u0434\u044b\u0434\u0443\u0449\u0435\u0433\u043e \u0431\u0440\u0430\u043a\u0430, \u0441\u043e\u0445\u0440\u0430\u043d\u0435\u043d\u0438\u0435 \u043e\u0442\u0432\u0435\u0442\u043e\u0432 \u043f\u0440\u0438 \u0432\u043e\u0437\u0432\u0440\u0430\u0442\u0435, \u043a\u0430\u043b\u0435\u043d\u0434\u0430\u0440\u044c, \u0441\u043c\u0435\u043d\u0430 RU/HE/EN, RTL \u0438 \u0440\u0435\u0437\u044e\u043c\u0435. F02: \u043e\u0434\u0438\u043d \u044d\u043a\u0440\u0430\u043d, \u043d\u0435\u0442 \u0432\u043e\u043f\u0440\u043e\u0441\u043e\u0432 \u043e \u0441\u0435\u043c\u0435\u0439\u043d\u043e\u0439 \u0438\u0441\u0442\u043e\u0440\u0438\u0438. F03: \u0437\u0430\u043f\u043e\u043b\u043d\u0435\u043d\u0438\u0435 \u0438\u0437 URL, \u0441\u0432\u043e\u0434\u043a\u0430, \u0441\u0431\u0440\u043e\u0441 \u0438 \u0434\u0435\u043c\u043e-\u0440\u0435\u0437\u0443\u043b\u044c\u0442\u0430\u0442. F04: \u043c\u043e\u0434\u0430\u043b\u044c\u043d\u0430\u044f \u0444\u043e\u0440\u043c\u0430 \u0438 \u043a\u043e\u0440\u043e\u0442\u043a\u0438\u0435 \u0444\u043e\u0440\u043c\u044b \u043d\u0430 `about.html` \u0438 `contacts.html`.",
        "- \u041e\u0431\u0449\u0430\u044f \u043f\u0430\u043c\u044f\u0442\u043a\u0430 \u043e\u0442\u043a\u0440\u044b\u0432\u0430\u0435\u0442\u0441\u044f \u0431\u0435\u0437 \u0444\u043e\u0440\u043c\u044b \u0432 \u043e\u0441\u043d\u043e\u0432\u043d\u043e\u043c \u0441\u043e\u0434\u0435\u0440\u0436\u0430\u043d\u0438\u0438. \u0413\u043e\u0440\u043e\u0434\u0430, \u043f\u0430\u043a\u0435\u0442\u044b, FAQ, \u043f\u043e\u0438\u0441\u043a, \u043c\u0435\u043d\u044e \u0438 \u0432\u0438\u0434\u0436\u0435\u0442 \u0441\u0432\u044f\u0437\u0438 \u043f\u0440\u043e\u0432\u0435\u0440\u0435\u043d\u044b.",
        "- \u041d\u043e\u043c\u0435\u0440 B \u0432\u0435\u0434\u0451\u0442 \u043a \u043f\u043e\u0434\u0441\u043a\u0430\u0437\u043a\u0435, \u0442\u043e\u0447\u043d\u043e\u0439 \u0437\u0430\u043f\u0438\u0441\u0438 \u0440\u0435\u0435\u0441\u0442\u0440\u0430 \u0438 \u043e\u0431\u0440\u0430\u0442\u043d\u043e\u043c\u0443 \u044f\u043a\u043e\u0440\u044e; \u043f\u0435\u0440\u0435\u0445\u043e\u0434 \u043a \u0441\u0442\u0440\u043e\u043a\u0435 L \u043e\u0442\u043a\u0440\u044b\u0432\u0430\u0435\u0442 \u0432\u043a\u043b\u0430\u0434\u043a\u0443 L \u0438 \u0442\u043e\u0447\u043d\u0443\u044e \u0437\u0430\u043f\u0438\u0441\u044c. \u041f\u043e\u0438\u0441\u043a \u0431\u043b\u043e\u0433\u0430 \u0441\u043a\u0440\u044b\u0432\u0430\u0435\u0442 \u043d\u0435\u043f\u043e\u0434\u0445\u043e\u0434\u044f\u0449\u0438\u0435 \u043a\u0430\u0440\u0442\u043e\u0447\u043a\u0438.",
        "- \u041d\u0430 \u043c\u043e\u0431\u0438\u043b\u044c\u043d\u044b\u0445 \u0448\u0438\u0440\u0438\u043d\u0430\u0445 \u0431\u043b\u043e\u043a \u0441\u0432\u044f\u0437\u0438 \u0438\u0434\u0451\u0442 \u0432 \u043f\u043e\u0442\u043e\u043a\u0435 \u043f\u043e\u0441\u043b\u0435 \u0444\u0443\u0442\u0435\u0440\u0430 \u0438 \u043d\u0435 \u0437\u0430\u043a\u0440\u044b\u0432\u0430\u0435\u0442 \u0431\u043b\u043e\u043a\u0438 \u043d\u0430 \u044d\u043a\u0440\u0430\u043d\u0435 360 \u00d7 780 px.",
        "- \u0424\u043e\u0440\u043c\u044b \u043f\u0440\u043e\u0432\u0435\u0440\u0435\u043d\u044b \u0431\u0435\u0437 HTTP-\u0437\u0430\u043f\u0440\u043e\u0441\u043e\u0432; \u043b\u0438\u0447\u043d\u044b\u0435 \u043f\u043e\u043b\u044f \u043d\u0435 \u043f\u043e\u043f\u0430\u0434\u0430\u044e\u0442 \u0432 URL \u0438 \u0445\u0440\u0430\u043d\u0438\u043b\u0438\u0449\u0435. \u0412 `sessionStorage` \u0445\u0440\u0430\u043d\u044f\u0442\u0441\u044f \u0442\u043e\u043b\u044c\u043a\u043e \u0432\u044b\u0431\u043e\u0440 \u0433\u043e\u0440\u043e\u0434\u0430/\u043f\u0430\u043a\u0435\u0442\u0430 \u0438 \u0440\u0435\u0436\u0438\u043c \u043f\u0440\u043e\u0441\u043c\u043e\u0442\u0440\u0430.",
        "",
        "## \u041d\u0435 \u043f\u0440\u043e\u0432\u0435\u0440\u044f\u043b\u043e\u0441\u044c",
        "",
        "- \u0412\u043d\u0435\u0448\u043d\u0438\u0435 \u043c\u0435\u0441\u0441\u0435\u043d\u0434\u0436\u0435\u0440\u044b, \u043f\u043e\u0447\u0442\u0430, \u0442\u0435\u043b\u0435\u0444\u043e\u043d \u0438 \u0430\u043a\u0442\u0443\u0430\u043b\u044c\u043d\u043e\u0441\u0442\u044c \u043a\u043e\u043d\u0442\u0430\u043a\u0442\u043e\u0432 \u043f\u043e \u0449\u0435\u043b\u0447\u043a\u0443; \u043a\u043d\u043e\u043f\u043a\u0438 \u0441\u043e\u0437\u043d\u0430\u0442\u0435\u043b\u044c\u043d\u043e \u043d\u0435 \u0437\u0430\u043f\u0443\u0441\u043a\u0430\u043b\u0438\u0441\u044c.",
        "- Firefox, \u0440\u0435\u0430\u043b\u044c\u043d\u044b\u0439 \u0442\u0435\u043b\u0435\u0444\u043e\u043d \u0438 \u044d\u043a\u0440\u0430\u043d\u043d\u044b\u0439 \u0434\u0438\u043a\u0442\u043e\u0440.",
        "- \u042e\u0440\u0438\u0434\u0438\u0447\u0435\u0441\u043a\u0430\u044f \u043f\u0440\u0438\u0433\u043e\u0434\u043d\u043e\u0441\u0442\u044c \u043e\u043f\u0438\u0441\u0430\u043d\u0438\u0439, \u0442\u0440\u0435\u0431\u043e\u0432\u0430\u043d\u0438\u044f \u043e\u0440\u0433\u0430\u043d\u043e\u0432 \u0438 \u043f\u0435\u0440\u0441\u043e\u043d\u0430\u043b\u044c\u043d\u044b\u0435 \u043a\u0435\u0439\u0441\u044b: \u044d\u0442\u0438 \u0434\u0430\u043d\u043d\u044b\u0435 \u0442\u0440\u0435\u0431\u0443\u044e\u0442 \u043f\u043e\u0434\u0442\u0432\u0435\u0440\u0436\u0434\u0435\u043d\u0438\u044f.",
    ]
    qa = "\n".join(qa_lines) + "\n"
    qa += "\n## Дополнительная проверка главной формы F05\n\n- Проверены обязательные канал и контакт, необязательные имя и вопрос, динамические подпись и пример ввода для WhatsApp, Telegram, телефона и email, а также формат контакта.\n- Невалидная или пустая заявка блокируется; валидная показывает `Демонстрация: заявка не отправлена`. Запросов в сеть и записи в хранилища нет.\n- На ширинах 360, 390 и 768 px блок схемы и формы не переполняет экран; остальные шесть шагов сохранены.\n- B0564 помечен заменённым F05 в HTML-, CSV- и JSON-реестрах; новые поля и кнопка получили отдельные номера.\n"
    (root / "qa-report.md").write_text(qa, encoding="utf-8")


def render_article_fragment(frame, path, fragment):
    title = page_label(path, fragment)
    lead = re.search(r'<p class="lead">(.*?)</p>', fragment, re.S)
    description = text_from_html(lead.group(1)) if lead else title
    crumbs = local_crumbs(path, title, ("Статьи", "blog/index.html"))
    return frame(path, title, description, f'<main id="main">{crumbs}{fragment}</main>', "blog")


def postprocess(root: Path, articles: list[tuple], frame, *, exclude_pages=()) -> None:
    pages = sorted(
        path for path in root.rglob("*.html")
        if path.is_file() and path.relative_to(root).as_posix() not in exclude_pages
    )
    plans_path = root / "editorial-plans.json"
    plans = json.loads(plans_path.read_text(encoding="utf-8"))
    drafts = {}
    for article in articles:
        ident, slug = article[0], article[1]
        path = root / "blog" / slug
        if path.exists():
            drafts[ident] = extract_draft(path.read_text(encoding="utf-8"))
        else:
            drafts[ident] = []

    (root / "documents.html").write_text(documents_page(frame), encoding="utf-8")
    (root / "about.html").write_text(about_page(frame), encoding="utf-8")
    (root / "contacts.html").write_text(contacts_page(frame), encoding="utf-8")
    (root / "review.html").write_text(review_page(frame, QUESTIONS), encoding="utf-8")
    home_path = root / "index.html"
    home_source = home_path.read_text(encoding="utf-8")
    services_heading = "05 · Дополнительные услуги"
    services_position = home_source.find(services_heading)
    if services_position >= 0:
        section_start = home_source.rfind("<section", 0, services_position)
        section_end = home_source.find("</section>", services_position)
        if section_start < 0 or section_end < 0:
            raise RuntimeError("Homepage additional services section is malformed")
        section_end += len("</section>")
        home_source = home_source[:section_start] + article_consultation_section(plans) + home_source[section_end:]
    else:
        raise RuntimeError("Homepage additional services section was not found")
    if "blog-feature-home" not in home_source:
        if "</main>" not in home_source:
            raise RuntimeError("Homepage is missing its closing main element")
        home_source = home_source.replace("</main>", popular_articles_section("index.html", plans) + "</main>", 1)
    home_path.write_text(home_source, encoding="utf-8")
    for article in articles:
        path = root / "blog" / article[1]
        if article[0] == "B16":
            fragment = (root / "article-content" / "b16.inc").read_text(encoding="utf-8")
            article_path = "blog/" + article[1]
            title = page_label(article_path, fragment)
            crumbs = local_crumbs(article_path, title, ("Статьи", "blog/index.html"))
            body = f'<main id="main">{crumbs}{fragment}</main>'
            path.write_text(frame(article_path, title, title, body, "blog"), encoding="utf-8")
            continue
        if article[0] == "B15":
            fragment = (root / "article-content" / "b15.inc").read_text(encoding="utf-8")
            article_path = "blog/" + article[1]
            title = page_label(article_path, fragment)
            crumbs = local_crumbs(article_path, title, ("Статьи", "blog/index.html"))
            body = f'<main id="main">{crumbs}{fragment}</main>'
            path.write_text(frame(article_path, title, title, body, "blog"), encoding="utf-8")
            continue
        if article[0] == "B14":
            fragment = (root / "article-content" / "b14.inc").read_text(encoding="utf-8")
            article_path = "blog/" + article[1]
            title = page_label(article_path, fragment)
            crumbs = local_crumbs(article_path, title, ("Статьи", "blog/index.html"))
            body = f'<main id="main">{crumbs}{fragment}</main>'
            path.write_text(frame(article_path, title, title, body, "blog"), encoding="utf-8")
            continue
        if article[0] == "B13":
            fragment = (root / "article-content" / "b13.inc").read_text(encoding="utf-8")
            article_path = "blog/" + article[1]
            title = page_label(article_path, fragment)
            crumbs = local_crumbs(article_path, title, ("Статьи", "blog/index.html"))
            body = f'<main id="main">{crumbs}{fragment}</main>'
            path.write_text(frame(article_path, title, title, body, "blog"), encoding="utf-8")
            continue
        if article[0] == "B12":
            fragment = (root / "article-content" / "b12.inc").read_text(encoding="utf-8")
            article_path = "blog/" + article[1]
            title = page_label(article_path, fragment)
            crumbs = local_crumbs(article_path, title, ("Статьи", "blog/index.html"))
            body = f'<main id="main">{crumbs}{fragment}</main>'
            path.write_text(frame(article_path, title, title, body, "blog"), encoding="utf-8")
            continue
        if article[0] == "B11":
            fragment = (root / "article-content" / "b11.inc").read_text(encoding="utf-8")
            article_path = "blog/" + article[1]
            title = page_label(article_path, fragment)
            crumbs = local_crumbs(article_path, title, ("Статьи", "blog/index.html"))
            body = f'<main id="main">{crumbs}{fragment}</main>'
            path.write_text(frame(article_path, title, title, body, "blog"), encoding="utf-8")
            continue
        if article[0] == "B10":
            fragment = (root / "article-content" / "b10.inc").read_text(encoding="utf-8")
            article_path = "blog/" + article[1]
            title = page_label(article_path, fragment)
            crumbs = local_crumbs(article_path, title, ("Статьи", "blog/index.html"))
            body = f'<main id="main">{crumbs}{fragment}</main>'
            path.write_text(frame(article_path, title, title, body, "blog"), encoding="utf-8")
            continue
        if article[0] == "B09":
            fragment = (root / "article-content" / "b09.inc").read_text(encoding="utf-8")
            article_path = "blog/" + article[1]
            title = page_label(article_path, fragment)
            crumbs = local_crumbs(article_path, title, ("Статьи", "blog/index.html"))
            body = f'<main id="main">{crumbs}{fragment}</main>'
            path.write_text(frame(article_path, title, title, body, "blog"), encoding="utf-8")
            continue
        if article[0] == "B08":
            fragment = (root / "article-content" / "b08.inc").read_text(encoding="utf-8")
            article_path = "blog/" + article[1]
            title = page_label(article_path, fragment)
            crumbs = local_crumbs(article_path, title, ("Статьи", "blog/index.html"))
            body = f'<main id="main">{crumbs}{fragment}</main>'
            path.write_text(frame(article_path, title, title, body, "blog"), encoding="utf-8")
            continue
        if article[0] == "B07":
            fragment = (root / "article-content" / "b07.inc").read_text(encoding="utf-8")
            article_path = "blog/" + article[1]
            title = page_label(article_path, fragment)
            crumbs = local_crumbs(article_path, title, ("Статьи", "blog/index.html"))
            body = f'<main id="main">{crumbs}{fragment}</main>'
            path.write_text(frame(article_path, title, title, body, "blog"), encoding="utf-8")
            continue
        if article[0] == "B06":
            fragment = (root / "article-content" / "b06.inc").read_text(encoding="utf-8")
            article_path = "blog/" + article[1]
            title = page_label(article_path, fragment)
            crumbs = local_crumbs(article_path, title, ("Статьи", "blog/index.html"))
            body = f'<main id="main">{crumbs}{fragment}</main>'
            path.write_text(frame(article_path, title, title, body, "blog"), encoding="utf-8")
            continue
        if article[0] == "B05":
            fragment = (root / "article-content" / "b05.inc").read_text(encoding="utf-8")
            article_path = "blog/" + article[1]
            title = page_label(article_path, fragment)
            crumbs = local_crumbs(article_path, title, ("Статьи", "blog/index.html"))
            body = f'<main id="main">{crumbs}{fragment}</main>'
            path.write_text(frame(article_path, title, title, body, "blog"), encoding="utf-8")
            continue
        if article[0] == "B04":
            fragment = (root / "article-content" / "b04.inc").read_text(encoding="utf-8")
            article_path = "blog/" + article[1]
            title = page_label(article_path, fragment)
            crumbs = local_crumbs(article_path, title, ("Статьи", "blog/index.html"))
            body = f'<main id="main">{crumbs}{fragment}</main>'
            path.write_text(frame(article_path, title, title, body, "blog"), encoding="utf-8")
            continue
        if article[0] == "B03":
            fragment = (root / "article-content" / "b03.inc").read_text(encoding="utf-8")
            article_path = "blog/" + article[1]
            title = page_label(article_path, fragment)
            crumbs = local_crumbs(article_path, title, ("Статьи", "blog/index.html"))
            body = f'<main id="main">{crumbs}{fragment}</main>'
            path.write_text(frame(article_path, title, title, body, "blog"), encoding="utf-8")
            continue
        content_path = root / "article-content" / (path.stem + ".inc")
        if content_path.is_file():
            fragment = content_path.read_text(encoding="utf-8")
            path.write_text(render_article_fragment(frame, "blog/" + article[1], fragment), encoding="utf-8")
            continue
        if article[0] == "B01":
            path.write_text(published_documents_article(frame, "blog/" + article[1]), encoding="utf-8")
            continue
        original_paragraphs = drafts.get(article[0], [])
        if not original_paragraphs:
            raise RuntimeError(f"No previous article text found for {article[0]} ({article[1]})")
        path.write_text(article_page(frame, plans, article, original_paragraphs), encoding="utf-8")
        output = path.read_text(encoding="utf-8")
        draft_block = re.search(r'<section class="draft-material".*?<section class="useful-materials"', output, re.S)
        draft_text = text_from_html(draft_block.group(0)) if draft_block else ""
        missing = [text_from_html(paragraph) for paragraph in original_paragraphs if text_from_html(paragraph) not in draft_text]
        if missing:
            raise RuntimeError(f"Previous draft text changed for {article[0]}: {missing[0][:90]}")

    legacy_map_path = root / "registry-manifest.json"
    number_map_path = root / "control-number-map.json"
    if not number_map_path.exists() and legacy_map_path.exists():
        number_map_path.write_text(legacy_map_path.read_text(encoding="utf-8"), encoding="utf-8")
    manifest = load_manifest(number_map_path)
    # Base build writes relative links; normalize form routes and make all shared links explicit.
    for path in pages:
        page = path.relative_to(root).as_posix()
        source = path.read_text(encoding="utf-8")
        source = patch_base_page(source, page)
        path.write_text(source, encoding="utf-8")

    # Per-page contact prompts for the five approved service topics.
    js_source_path = root / "assets" / "js" / "ux_revision.js"
    css_source_path = root / "assets" / "css" / "ux_revision.css"
    js_source_path.parent.mkdir(parents=True, exist_ok=True)
    css_source_path.parent.mkdir(parents=True, exist_ok=True)
    (root / "assets" / "js" / "main.js").write_text(js_source_path.read_text(encoding="utf-8"), encoding="utf-8")
    css = (root / "assets" / "css" / "styles.css").read_text(encoding="utf-8")
    revision_css = css_source_path.read_text(encoding="utf-8") if css_source_path.exists() else REVISION_CSS
    css_source_path.write_text(revision_css, encoding="utf-8")
    marker = "/* Revision 2:"
    if marker in css:
        css = css[:css.index(marker)].rstrip()
    (root / "assets" / "css" / "styles.css").write_text(css + "\n" + revision_css, encoding="utf-8")

    photo_placeholders = (
        '<div class="article-photo-placeholders">'
        '<figure><figcaption>Место для фото 1</figcaption></figure>'
        '<figure><figcaption>Место для фото 2</figcaption></figure>'
        '</div>'
    )
    for _, slug, *_ in articles:
        path = root / "blog" / slug
        source = path.read_text(encoding="utf-8")
        marker = '<div id="draft-text">'
        position = source.find(marker)
        if position >= 0:
            position += len(marker)
        else:
            header = re.search(r'<header [^>]*class="article-header"[^>]*>.*?</header>', source, re.S)
            if header is None:
                raise RuntimeError(f"Article header was not found: {slug}")
            position = header.end()
        source = source[:position] + "\n" + photo_placeholders + source[position:]
        path.write_text(source, encoding="utf-8")

    # Attach form and modal controls to the existing page templates.
    for path in pages:
        page = path.relative_to(root).as_posix()
        source = path.read_text(encoding="utf-8")
        source = rewrite_form_links(source, page)
        source = source.replace(
            "До 16 вопросов по одному · один контакт в конце · без файлов",
            "4–6 вопросов для двоих, затем короткая заявка",
        ).replace(
            "до 16 вопросов по одному + итоговый экран · один контакт в конце · без загрузки документов",
            "4–6 вопросов для двоих, затем короткая заявка",
        )
        if page == "services.html":
            source = append_service_questions(source)
        path.write_text(source, encoding="utf-8")

    for path in pages:
        page = path.relative_to(root).as_posix()
        source = path.read_text(encoding="utf-8")
        annotated, _records = annotate_page(source, page, manifest)
        path.write_text(annotated, encoding="utf-8")

    number_map_path.write_text(json.dumps(manifest, ensure_ascii=False, indent=2) + "\n", encoding="utf-8")
    if legacy_map_path.exists():
        legacy_map_path.unlink()
    for export_name in ("buttons-registry.csv", "buttons-registry.json"):
        export_path = root / export_name
        if export_path.exists():
            export_path.unlink()
    write_project_docs(root, plans)


REVISION_CSS = r"""/* Revision 2: calmer actions,forms,editorial plans,static control labels and fixed contact widget */
.button:not(.button-primary):not(.button-light){background:var(--paper);color:var(--ink);border-color:#94a098}.button:not(.button-primary):not(.button-light):hover{background:var(--sage);border-color:var(--green);color:var(--ink)}.button-primary{background:var(--rose)!important;border-color:var(--rose)!important;color:white!important}.button-primary:hover{background:#98442c!important;border-color:#98442c!important}.button-small{font-size:.78rem}.review-mode-top{border:0;background:transparent;color:#dce8dc;font-size:.7rem;text-decoration:underline;text-underline-offset:3px;cursor:pointer;padding:2px 5px}.review-mode-top:hover{color:#fff}.topline .shell{align-items:center}.mobile-cta{display:none!important}.action-preview{display:block;max-width:430px;color:#64716a;font-size:.72rem;line-height:1.4;margin:6px 2px 0}.button-row .action-preview{flex-basis:100%;margin-left:2px}.header-inner nav .action-preview{display:none}.form-mode-cards{display:grid;gap:9px}.form-mode-cards a,.link-tiles a,.useful-card{background:var(--paper);border:1px solid var(--line);border-radius:13px;padding:13px 16px;text-decoration:none;display:grid;gap:4px}.form-mode-cards a:hover,.link-tiles a:hover,.useful-card:hover{border-color:var(--green)}.form-mode-cards b,.link-tiles b,.useful-card b{font-size:.9rem}.form-mode-cards span,.link-tiles span,.useful-card span{font-size:.77rem;color:var(--muted)}.form-switcher{display:flex;gap:8px;flex-wrap:wrap;border-bottom:1px solid var(--line);padding-bottom:14px;margin-bottom:28px}.form-switcher>[role=tab],.form-switcher>button{border:1px solid var(--line);border-radius:99px;background:transparent;color:var(--ink);padding:10px 15px;text-decoration:none;font-size:.84rem;cursor:pointer}.form-switcher>[aria-selected=true]{background:var(--ink);color:white;border-color:var(--ink)}.forms-stack{display:grid;gap:24px}.form-panel{background:var(--paper);border:1px solid var(--line);border-radius:22px;padding:clamp(22px,4vw,42px);max-width:940px;margin:0 auto;scroll-margin-top:22px}.form-panel[hidden],[data-form-mode][hidden]{display:none!important}.form-panel h2{font-size:clamp(1.8rem,3vw,2.6rem)}.form-result-copy{max-width:760px}.form-facts{background:#f0ede4;border-radius:10px;padding:12px 15px;font-size:.8rem;color:var(--ink);margin:18px 0}.demo-note{background:#f7f1e5;border-left:3px solid #a76548;padding:12px 15px;font-size:.78rem;color:#4c5952;margin:16px 0 23px}.demo-note b{color:var(--ink)}.form-progress{list-style:none;padding:0;margin:24px 0 0;display:flex;gap:8px;counter-reset:step}.form-progress li{flex:1;display:flex;align-items:center;gap:9px;padding:10px;border-radius:12px;background:#efeee8;color:#68736d;font-size:.79rem}.form-progress li.is-current{background:var(--sage);color:var(--ink);box-shadow:inset 0 0 0 1px #9fb4a4}.form-progress li span{width:27px;height:27px;display:grid;place-items:center;border-radius:50%;background:#fffdf8;font-size:.69rem}.step-status{font-size:.77rem;margin:8px 0 18px}.wizard-step{border:0;padding:0;margin:18px 0}.wizard-step legend{font:1.5rem var(--serif);margin-bottom:11px}.form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:17px 20px}.form-field{display:flex;flex-direction:column;gap:8px;color:var(--ink);font-size:.86rem}.form-field>span:first-child{font-weight:700}.form-field input,.form-field select,.form-field textarea{width:100%;border:1px solid #aab2aa;border-radius:9px;padding:12px 13px;background:white;color:var(--ink);min-height:48px}.form-field textarea{min-height:100px;resize:vertical}.form-field input::placeholder,.form-field textarea::placeholder{color:#727c76}.form-field:focus-within{color:#183b32}.form-field .field-hint{font-size:.74rem;font-weight:400;color:#68736d}.form-field.span-2,.span-2{grid-column:1/-1}.required-mark{color:#a3482f}.optional-mark{font-size:.68rem;font-weight:400;color:#69756e;margin-left:5px}.help-callout,.selection-reset-note{padding:10px 13px;background:#edf2e9;border-radius:10px;color:#405349;font-size:.78rem}.conditional-field{min-width:0}.form-controls{display:flex;align-items:center;gap:11px;flex-wrap:wrap;border-top:1px solid var(--line);padding-top:18px;margin-top:19px}.form-controls [hidden]{display:none!important}.form-error{color:#9e3e2a;font-size:.8rem;flex:1;min-width:180px}.form-error:empty{display:none}.summary-card{margin:22px 0 0;padding:19px;background:#f3f0e8;border-radius:14px}.summary-card h3{font:1.35rem var(--serif)}.summary-card dl{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;margin:13px 0}.summary-card dl div{background:#fffdf8;padding:10px;border-radius:8px}.summary-card dt{font-size:.69rem;color:#67736c}.summary-card dd{margin:3px 0 0;font-size:.82rem}.summary-card .button-row{margin-top:12px}.selection-banner{display:flex;align-items:center;justify-content:space-between;gap:10px;background:var(--sage);padding:12px 15px;border-radius:12px;margin:20px 0}.demo-result{background:#eaf1e8;border:1px solid #b6c8b6;border-radius:14px;padding:18px;margin-top:20px}.demo-result p{margin:8px 0}.contact-layout{display:grid;grid-template-columns:.8fr 1.2fr;gap:56px;align-items:start}.contact-form-card{background:#f4f0e8;border-radius:20px;padding:clamp(20px,3.5vw,35px)}.contact-list{padding-left:0;list-style:none;display:grid;gap:18px}.contact-list li{display:grid;gap:3px;border-bottom:1px solid var(--line);padding-bottom:13px}.contact-list a,.contact-list small{color:var(--green)}.contact-list small{font-size:.72rem;max-width:470px}.address-note{font-size:.8rem;background:#f3efe7;padding:14px;border-radius:10px}.contact-form{margin-top:20px}.contact-form .form-grid{gap:13px}.team-slots{display:grid;grid-template-columns:1fr 1fr;gap:16px}.team-slots article{background:var(--paper);border:1px dashed #9ba69c;padding:22px;border-radius:16px}.team-slots article>span{font-size:.7rem;text-transform:uppercase;letter-spacing:.1em;color:var(--green)}.team-slots h3{font:1.45rem var(--serif);margin:14px 0 7px}.team-slots a{font-weight:700}.link-tiles{display:grid;grid-template-columns:repeat(4,1fr);gap:12px}.contact-widget{position:fixed;right:max(18px,env(safe-area-inset-right));bottom:calc(18px + env(safe-area-inset-bottom));z-index:80;font-size:.84rem}.contact-widget-toggle{min-height:50px;min-width:138px;border:1px solid var(--ink);border-radius:99px;padding:12px 20px;background:var(--ink);color:white;font-weight:700;box-shadow:0 5px 20px #182b2638;cursor:pointer}.contact-widget-menu{position:absolute;right:0;bottom:calc(100% + 9px);width:min(270px,calc(100vw - 24px));display:grid;gap:3px;padding:9px;background:var(--paper);border:1px solid var(--line);border-radius:15px;box-shadow:0 15px 40px #17251f35}.contact-widget-menu[hidden]{display:none}.contact-widget-menu a,.contact-widget-menu button{display:flex;align-items:center;justify-content:space-between;gap:12px;width:100%;min-height:43px;padding:9px 12px;background:transparent;border:0;border-radius:8px;text-align:left;text-decoration:none;color:var(--ink);cursor:pointer;font-size:.82rem}.contact-widget-menu a:hover,.contact-widget-menu button:hover{background:var(--sage)}.contact-widget-menu button small{font-size:.7rem;color:var(--muted)}body{padding-bottom:96px}.contact-dialog{border:0;border-radius:20px;padding:0;width:min(740px,calc(100vw - 24px));max-height:min(90dvh,900px);overflow:auto;background:var(--paper);color:var(--ink);box-shadow:0 24px 80px #11231f65}.contact-dialog::backdrop{background:#13211d99;backdrop-filter:blur(3px)}.dialog-inner{padding:clamp(20px,4vw,38px)}.dialog-close{display:block;margin:15px 15px 0 auto;border:1px solid var(--line);border-radius:99px;background:transparent;padding:8px 13px;cursor:pointer}.dialog-inner>.dialog-close{margin:-4px -2px 17px auto}.contact-dialog .demo-note{margin-bottom:15px}.control-anchor{display:block;height:0;scroll-margin-top:95px}.control-badge{display:none!important;font:600 10px/1 Arial,sans-serif!important;vertical-align:middle;min-height:20px;min-width:42px;padding:4px 5px;margin:2px 4px;border:1px solid #9a7348!important;border-radius:99px;background:#fff3ce!important;color:#563d1d!important;cursor:default!important;pointer-events:none!important;user-select:text;white-space:nowrap;position:relative;z-index:1}.control-badge:hover,.control-badge:focus-visible{background:#fff3ce!important;outline:none!important;box-shadow:none!important}.control-anchor[data-control-ignore]{pointer-events:none}body[data-review-mode="agreement"] .control-badge{display:inline-flex!important;align-items:center;justify-content:center}body[data-review-mode="visitor"] [data-editorial]{display:none!important}body[data-review-mode="visitor"] .review-mode-top{color:#dce8dc}.review-mode-card{display:flex;align-items:center;gap:14px;flex-wrap:wrap;margin-top:20px;background:var(--paper);padding:17px;border:1px solid var(--line);border-radius:16px}.review-mode-card p{margin:0;max-width:490px;font-size:.8rem}.review-mode-card .button{margin-left:auto}.editorial-article{max-width:920px;padding-bottom:50px}.article-header{padding:35px 0 26px;border-bottom:1px solid var(--line)}.article-header h1{max-width:900px}.editorial-card{margin:28px 0;background:#eee9dd;border:1px solid #dbd0bf;border-radius:18px;padding:clamp(20px,4vw,34px)}.editorial-card h2,.paragraph-plan-list h2,.draft-material h2,.useful-materials h2{font-size:clamp(1.7rem,3vw,2.35rem)}.editorial-facts{display:grid;grid-template-columns:1fr 1fr;gap:9px;margin:18px 0}.editorial-facts div{background:#fffdf8;border-radius:10px;padding:12px}.editorial-facts dt{font-size:.68rem;text-transform:uppercase;letter-spacing:.07em;color:#596b5f;font-weight:700}.editorial-facts dd{margin:5px 0 0;font-size:.82rem;color:#48554f}.editorial-seo-note,.source-caveat{font-size:.76rem;color:#555f59;background:#f7f3ea;padding:12px 14px;border-radius:9px;margin-top:13px}.paragraph-plan-list{margin:40px 0}.paragraph-plan-list>p{max-width:780px}.paragraph-plan{padding:20px 0;border-top:1px solid var(--line);scroll-margin-top:85px}.paragraph-plan h3{font:1.25rem var(--serif)}.paragraph-plan>p{max-width:770px}.planned-link{font-size:.8rem;background:#edf1e9;padding:12px;border-radius:9px}.planned-link small{display:block;margin-top:5px;color:#657068;font-size:.7rem}.planned-link code{overflow-wrap:anywhere}.article-action-block{background:#e9eee6;border-radius:16px;padding:23px;margin:30px 0}.article-action-block h2{font:1.5rem var(--serif);margin-bottom:15px}.draft-material{border-top:1px solid var(--line);margin-top:38px;padding-top:28px}.draft-material p{max-width:820px}.draft-warning{background:#fcf0dc;border-left:3px solid #a76548;padding:12px 14px;font-size:.8rem}.draft-material>p:not(.eyebrow):not(.draft-warning){margin:17px 0}.useful-materials{border-top:1px solid var(--line);margin-top:38px;padding-top:29px}.useful-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:12px}.useful-card{min-height:150px}.useful-card small{color:var(--green);font-size:.67rem;letter-spacing:.1em}.useful-card b{font:1.12rem var(--serif)}.useful-card span{line-height:1.45}.review-items{display:grid;gap:12px}.form-panel:target,.contact-section:target{outline:2px solid #c98666;outline-offset:7px}
@media(max-width:900px){.contact-layout{grid-template-columns:1fr;gap:28px}.link-tiles{grid-template-columns:repeat(2,1fr)}.page-hero-grid{grid-template-columns:1fr .45fr}.page-hero-grid img{max-height:230px}}
@media(max-width:680px){body{padding-bottom:calc(88px + env(safe-area-inset-bottom))}.topline .shell{gap:8px;flex-wrap:wrap}.review-mode-top{margin-left:auto}.form-grid{grid-template-columns:1fr;gap:14px}.form-field.span-2,.span-2{grid-column:auto}.form-progress{gap:4px}.form-progress li{padding:8px 5px;justify-content:center;flex-direction:column;text-align:center;gap:4px;font-size:.65rem}.form-progress li b{font-weight:600}.form-panel{padding:20px 16px}.form-panel h2{font-size:1.8rem}.form-controls{align-items:stretch}.form-controls .button{flex:1}.form-error{flex-basis:100%;order:3}.selection-banner{align-items:flex-start;flex-direction:column}.summary-card dl{grid-template-columns:1fr}.team-slots,.editorial-facts,.useful-grid{grid-template-columns:1fr}.link-tiles{grid-template-columns:1fr 1fr}.editorial-card{padding:20px 16px}.paragraph-plan{padding:17px 0}.contact-widget{left:max(12px,env(safe-area-inset-left));right:max(12px,env(safe-area-inset-right));bottom:calc(10px + env(safe-area-inset-bottom))}.contact-widget-toggle{width:100%;min-height:52px}.contact-widget-menu{right:0;bottom:calc(100% + 8px);width:100%;padding:8px}.contact-dialog{max-height:calc(100dvh - 20px - env(safe-area-inset-top) - env(safe-area-inset-bottom));margin:auto}.contact-dialog .form-grid{grid-template-columns:1fr}.contact-dialog .span-2{grid-column:auto}.review-mode-card .button{margin-left:0}.article-header{padding-top:22px}.article-header h1{font-size:2.65rem}}
@media print{.contact-widget,.contact-dialog,.review-mode-top,.control-badge,.review-mode-card{display:none!important}body{padding:0}}
"""

