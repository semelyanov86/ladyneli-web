"""Render the city catalog, add-ons and its linked service guides."""

import json
from pathlib import Path
from html import escape as e
from urllib.parse import urlencode

from catalog_data import ADDONS, BATUMI_STANDARD_EXPRESS, CITIES, COMMON_INCLUDED, FORMATS, SOURCE
from catalog_topics import TOPICS
from ux_revision import contact_channel_links, rel_href


def route(path, target, **query):
    if target.startswith("#"):
        return target
    query_string = f"?{urlencode(query)}" if query else ""
    return rel_href(path, target + query_string)


def link(path, target, label, classes="text-link", **query):
    return f'<a class="{classes}" href="{e(route(path, target, **query))}">{e(label)}</a>'


def items(values, ordered=False):
    tag = "ol" if ordered else "ul"
    return f"<{tag}>" + "".join(f"<li>{e(value)}</li>" for value in values) + f"</{tag}>"


def euro(amount):
    return f"{amount:,} €".replace(",", " ")


def consultation():
    return f'''<details class="catalog-contact">
      <summary class="button button-primary" data-registry-key="catalog-consultation">Бесплатная консультация</summary>
      <ul aria-label="Способы связи с BINELI">{contact_channel_links()}</ul>
    </details>'''


def photo(path, city, lazy=False):
    label, author, source, license_name, license_url = CITY_PHOTOS[city]
    loading = ' loading="lazy"' if lazy else ' fetchpriority="high"'
    figure = f'''<figure class="catalog-photo">
      <img src="{route(path, f"assets/images/catalog-{city}.jpg")}" alt="{e(label)}"{loading}>
      <figcaption>{e(label)} · <a href="{source}">{e(author)}</a> · <a href="{license_url}">{license_name}</a> · кадрирование</figcaption>
    </figure>'''
    if path != "packages.html" or city != "tbilisi" or not lazy:
        return figure

    highlights = (
        "Срочное бракосочетание",
        "Ускоренное оформление",
        "Полный комплекс услуг",
    )
    badges = "".join(f"<li>{e(label)}</li>" for label in highlights)
    return figure + f'<ul class="catalog-city-highlights" aria-label="Преимущества Тбилиси">{badges}</ul>'


CITY_PHOTOS = {
    "tbilisi": ("Дом юстиции, Тбилиси", "Alexxx1979", "https://commons.wikimedia.org/wiki/File:Tbilisi_Public_Service_Hall_Building_IMG_8999_1920.jpg", "CC BY-SA 4.0", "https://creativecommons.org/licenses/by-sa/4.0/"),
    "batumi": ("Вид на Батуми с набережной", "Erez.Gt", "https://commons.wikimedia.org/wiki/File:Batumi_skyline.jpg", "CC BY 4.0", "https://creativecommons.org/licenses/by/4.0/"),
    "kutaisi": ("Кутаиси, вид от собора Баграта", "Bernard Gagnon", "https://commons.wikimedia.org/wiki/File:View_of_Kutaisi.jpg", "CC BY 4.0", "https://creativecommons.org/licenses/by/4.0/"),
}


def city_package_names(content):
    from re import sub

    def format_name(match):
        title = match[2].replace("«", "").replace("»", "")
        if not title.startswith("Пакет "):
            title = "Пакет " + title
        return f"{match[1]}{title}</h3>"

    return sub(
        r'(<article class="catalog-card catalog-package(?: catalog-package-detailed)?"[^>]*>\s*'
        r'<p class="eyebrow">[^<]*</p><h3>)([^<]*)</h3>',
        format_name, content,
    )


def city_package_prices(path, content):
    from pathlib import PurePosixPath
    from re import DOTALL, search, sub

    packages = {package[0]: package for package in CITIES[PurePosixPath(path).stem]["packages"]}

    def format_price(match):
        key, title, body = match[2], match[3], match[4]
        weekday = packages[key][3]
        # An unavailable package can retain its published price in the approved card.
        published_price = search(r" — (?:от )?([\d \u00a0]+ €)(?: за пару)?$", title)
        if weekday is None and not published_price:
            return match[0]
        price = euro(weekday) if weekday is not None else published_price[1]
        title = f'{title.split(" — ", 1)[0]} — {price}'
        body = sub(
            r'\s*(?:<strong class="catalog-price">[^<]*</strong>|'
            r'<p><strong>Стоимость: [^<]*</strong></p>)',
            "", body, count=1,
        )
        return f"{match[1]}{title}</h3>{body}</article>"

    return sub(
        r'(<article class="catalog-card catalog-package(?: catalog-package-detailed)?" id="([^"]+)">\s*'
        r'<p class="eyebrow">[^<]*</p><h3>)([^<]*)</h3>(.*?)</article>',
        format_price, content, flags=DOTALL,
    )


def city_package_features(content):
    from re import sub

    # Compact cards show venue and their distinguishing conditions on separate lines.
    return sub(
        r'(<p><b>[^<]+</b><br>)([^<]+)(</p>\s*<p>(?:<b>Документы:</b>|<strong>Срок легализации))',
        r'\1<strong>\2</strong>\3', content,
    )


def city_package_deadlines(content):
    from re import sub

    content = content.replace(
        "<p><strong>Срок оформления документов — ",
        "<p><strong>Срок легализации свидетельства о браке — ",
    )
    return sub(
        r'<p><b>Документы:</b> (\d+ рабочих? д(?:ень|ня|ней))\.</p>',
        r'<p><strong>Срок легализации свидетельства о браке — \1.</strong></p>', content,
    )


def city_package_weekend_prices(content):
    from re import DOTALL, sub

    def format_rates(match):
        weekday, weekend = match[1], match[2]
        if weekday == weekend:
            return ""
        return (
            "<p><strong>Стоимость:</strong><br>"
            f"Понедельник – пятница: {weekday} за пару<br>"
            f"Суббота – воскресенье: {weekend} за пару</p>"
        )

    content = sub(
        r"<small>Будни ([\d \u00a0]+ €) · выходные ([\d \u00a0]+ €)</small>(.*?)(?=<details>)",
        lambda match: match[3] + format_rates(match), content, flags=DOTALL,
    )
    return sub(
        r"<p><strong>Стоимость:</strong><br>\s*"
        r"Понедельник – пятница: ([\d \u00a0]+ €) за пару<br>\s*"
        r"Суббота – воскресенье: ([\d \u00a0]+ €) за пару</p>",
        format_rates, content,
    )


def start(path, intro, frame, title, content):
    parent = link(path, "index.html", "Главная") if path == "packages.html" else link(path, "packages.html", "Услуги и цены")
    crumbs = f'<nav class="crumbs shell" aria-label="Хлебные крошки">{parent}<span>/</span><span aria-current="page">{e(title)}</span></nav>'
    content = city_package_names(content) if path in ("cities/tbilisi.html", "cities/batumi.html", "cities/kutaisi.html") else content
    content = city_package_prices(path, content) if path in ("cities/tbilisi.html", "cities/batumi.html", "cities/kutaisi.html") else content
    content = city_package_features(content) if path in ("cities/tbilisi.html", "cities/batumi.html", "cities/kutaisi.html") else content
    content = city_package_deadlines(content) if path in ("cities/tbilisi.html", "cities/batumi.html", "cities/kutaisi.html") else content
    content = city_package_weekend_prices(content) if path in ("cities/tbilisi.html", "cities/batumi.html", "cities/kutaisi.html") else content
    page = frame(path, title, intro, f'<main id="main" class="service-catalog">{crumbs}{content}</main>', "packages" if path == "packages.html" else "")
    css = route(path, "assets/css/catalog.css")
    return page.replace("</head>", f'<link rel="stylesheet" href="{css}"></head>', 1)


def section(heading, content, *, id="", sand=False, intro="", heading_override=None):
    if not content:
        return ""
    attrs = f' id="{id}"' if id else ""
    description = f"<p>{e(intro)}</p>" if intro else ""
    return f'''<section class="section catalog-section{" section-sand" if sand else ""}"{attrs}><div class="shell">
      <div class="section-heading"><h2>{e(heading_override or heading)}</h2>{description}</div>{content}
    </div></section>'''


def source_note():
    return f'<p class="catalog-note">Рабочий прайс макета на основе <a href="{SOURCE}">русскоязычного каталога BINELI</a>. Перед заказом уточняем цену, маршруты трансферов, дату регистрации и с какого момента отсчитывается срок готовности документов.</p>'


def batumi_card_content():
    options = (
        "Помощь с бронированием гостиницы",
        "Организация трансфера",
        "Свадебная церемония на побережье",
        "Фотограф, макияж, причёска и цветы",
        "Ресторан и праздничная программа",
    )
    return """<p><strong>Официальная регистрация брака и свадьба на побережье Чёрного моря.</strong></p>
            <p>Совместите бракосочетание с отдыхом в Батуми. Наши специалисты организуют регистрацию брака, подготовку документов и оформление свидетельства.</p>
            <details class="catalog-city-options">
              <summary>Дополнительные возможности в Батуми</summary>
              {options_html}
              <p>Дополнительные услуги рассчитываются индивидуально.</p>
            </details>""".format(options_html=items(options))


def kutaisi_catalog_card(path):
    return f'''<article class="catalog-card catalog-city-card">
          {photo(path, "kutaisi", lazy=True)}
          <div class="catalog-card-body">
            <h3>Бракосочетание в Кутаиси</h3>
            <p><strong>Официальная регистрация брака и организация свадебной церемонии.</strong></p>
            <p>В Кутаиси мы предлагаем несколько форматов бракосочетания: от простой официальной регистрации до индивидуальной свадебной церемонии. Наши специалисты организуют подготовку документов, регистрацию брака и оформление свидетельства с апостилем.</p>
            <details class="catalog-city-options"><summary>Дополнительные возможности в Кутаиси</summary>
              <ul>
              <li>Частная свадебная церемония в ЗАГСе</li>
              <li>Организация свидетелей</li>
              <li>Перевод и легализация свидетельства о браке</li>
              <li>Ускоренное оформление документов по возможности</li>
              <li>Макияж, причёска и свадебный букет</li>
              <li>Профессиональная фотосъёмка</li>
              <li>Организация трансфера</li>
              </ul>
              <p>Дополнительные услуги рассчитываются индивидуально.</p>
            </details>
            <strong class="catalog-price">Стоимость базового пакета: от 950 €</strong>
            {link(path, "cities/kutaisi.html", "Посмотреть пакеты и услуги", "button button-outline")}
          </div>
        </article>'''


def city_cards(path):
    cards = []
    for key, city in CITIES.items():
        if key == "tbilisi":
            cards.append(tbilisi_catalog_card(path))
            continue
        if key == "kutaisi":
            cards.append(kutaisi_catalog_card(path))
            continue
        package = city["packages"][0]
        name, locative = city["name"], city["locative"]
        if key == "batumi":
            name = "Бракосочетание в Батуми"
            description = batumi_card_content()
            price = "Стоимость базового пакета: от 800 €"
            note = ""
            label = "Посмотреть пакеты и услуги"
        else:
            description = f'<p>{e(city["intro"])}</p>'
            price = f'от {euro(package[3])} за пару'
            note = f'<p><b>Стандарт:</b> регистрация без церемонии, подготовка документов и свидетели. Комплект — ориентир {package[5]}.</p>'
            label = f"Все пакеты в {locative} →"
        cards.append(f'''<article class="catalog-card catalog-city-card">
          {photo(path, key, lazy=True)}
          <div class="catalog-card-body">
            <h3>{name}</h3>{description}
            <strong class="catalog-price">{e(price)}</strong>
            {note}
            {link(path, f"cities/{key}.html", label, "button button-outline")}
          </div>
        </article>''')
    return '<div class="catalog-grid catalog-grid-three">' + "".join(cards) + "</div>"


def tbilisi_catalog_card(path):
    return f'''<article class="catalog-card catalog-city-card">
          {photo(path, "tbilisi", lazy=True)}
          <div class="catalog-card-body">
            <h3>Бракосочетание в Тбилиси</h3>
            <p><strong>Срочная регистрация брака и полный комплекс свадебных услуг.</strong></p>
            <p>В Тбилиси мы предлагаем максимально широкий выбор услуг: от бронирования гостиницы и трансфера до профессиональной организации бракосочетания и свадебного торжества.</p>
            <details class="catalog-city-options"><summary>Дополнительные возможности в Тбилиси</summary>
              <p>По вашему желанию мы можем организовать следующие услуги и ускоренные процедуры. Их стоимость рассчитывается индивидуально.</p>
              <ul>
              <li>Возможность регистрации брака уже на следующий день</li>
              <li>В отдельных случаях — регистрация брака, перевод и легализация свидетельства в течение одного дня</li>
              <li>Ускоренное оформление документов до вашего вылета</li>
              <li><strong>Официальное бракосочетание во Дворце бракосочетаний на горе Мтацминда с панорамным видом на Тбилиси</strong></li>
              <li>Бронирование гостиницы и полный трансфер: аэропорт — гостиница — место бракосочетания — гостиница — аэропорт</li>
              <li>Макияж, причёска, фотограф, цветы и организация праздничного ужина в ресторане</li>
              </ul>
            </details>
            <strong class="catalog-price">Стоимость базового пакета: от 800 €</strong>
            {link(path, "cities/tbilisi.html", "Посмотреть пакеты и услуги", "button button-outline")}
          </div>
        </article>'''


def tiles(rows):
    cards = []
    for title, body, action in rows:
        paragraphs = "".join(f"<p>{e(paragraph)}</p>" for paragraph in body.split("\n\n"))
        cards.append(f'<article class="catalog-card catalog-tile"><h3>{e(title)}</h3>{paragraphs}{action}</article>')
    return '<div class="catalog-grid catalog-grid-three">' + "".join(cards) + "</div>"


def faq(rows):
    questions = []
    for question, answer in rows:
        paragraphs = "".join(f"<p>{e(paragraph)}</p>" for paragraph in answer.split("\n\n"))
        questions.append(f"<details><summary>{e(question)}</summary>{paragraphs}</details>")
    return '<div class="faq catalog-faq">' + "".join(questions) + "</div>"


def topic_path(slug):
    return f"ru/{slug}/index.html"


def overview(frame):
    path = "packages.html"
    title = "Пакеты и цены на бракосочетание в Грузии"
    intro = "Предлагаем различные пакеты услуг по официальной регистрации брака и организации свадеб в Тбилиси, Батуми и Кутаиси. Ознакомьтесь с предложениями, сравните стоимость и выберите подходящий вариант с учётом ваших пожеланий и бюджета."
    hero = f'''<section class="catalog-hero"><div class="shell catalog-hero-grid">
      <div><p class="eyebrow">Услуги и цены</p><h1>{title}</h1><p class="lead">{intro}</p>
        <div class="catalog-actions">{link(path, "#cities", "Выбрать город", "button button-outline")}{consultation()}</div>
      </div>{photo(path, "tbilisi")}
    </div></section>'''
    formats = tiles([
        ("Регистрация брака в Доме юстиции", "Наиболее экономичный вариант официального бракосочетания в Грузии. Регистрация проходит без торжественной церемонии в общем зале Дома юстиции.\n\nПодходит парам, для которых главное — официально заключить брак и получить свидетельство с необходимыми переводами и легализацией, без дополнительных расходов на свадебное торжество.", link(path, "cities/tbilisi.html#standard", "Посмотреть пример пакета →")),
        ("Свадебная церемония в ЗАГСе", "Превратите официальную регистрацию брака в особенный свадебный день. Торжественная речь, праздничная атмосфера, фотографии на память и возможность разделить этот момент с близкими.\n\nДаже если вы приезжаете только вдвоём и не планируете большого праздника, ваше бракосочетание пройдёт в красивой, торжественной обстановке.", link(path, topic_path("svadba-v-gruzii-dlya-dvoih"), "Посмотреть программу →")),
        ("Выездная свадебная церемония в Грузии", "Выберите особенное место для вашего бракосочетания: с видом на горы, среди виноградников, на берегу моря или на живописной террасе.\n\nМы организуем официальную выездную регистрацию брака, согласуем место проведения и подготовим индивидуальную свадебную программу. Торжественная церемония, красивое оформление, фотографии и праздничная атмосфера сделают этот день незабываемым.", link(path, topic_path("vyezdnaya-ceremoniya"), "Сравнить сценарии →")),
    ])
    extras = ""
    steps = (
        ("Консультация.", "Изучаем вашу ситуацию, пожелания и даты поездки."),
        ("Проверка документов.", "Определяем необходимые документы и требования к их оформлению."),
        ("Индивидуальное предложение.", "Согласовываем формат бракосочетания, услуги, сроки и стоимость."),
        ("Организация регистрации.", "Подготавливаем документы, организуем перевод на грузинский язык, необходимые заверения и регистрацию брака."),
        ("Сопровождение бракосочетания.", "Координируем свадебный день, сопровождаем регистрацию брака и организуем согласованные дополнительные услуги."),
        ("Получение документов.", "Организуем оформление свидетельства о браке, необходимые переводы, легализацию и передачу готовых документов."),
    )
    route_steps = "".join(f"<li><strong>{e(label)}</strong> {e(copy)}</li>" for label, copy in steps)
    work_route = f'<div class="catalog-route"><ol>{route_steps}</ol></div>'
    return start(path, intro, frame, title, hero + section("Где зарегистрировать брак в Грузии?", city_cards(path) + source_note(), id="cities", sand=True,
        intro="Тбилиси, Батуми или Кутаиси — выберите город, который лучше всего подходит для вашей поездки. Сравните стоимость, варианты бракосочетания и дополнительные услуги.") +
        section("Выберите формат бракосочетания в Грузии", formats, id="comparison",
            intro="Мы предлагаем различные варианты: от официальной регистрации брака без торжества до индивидуальной свадебной церемонии. Наши специалисты помогут подобрать подходящий формат с учётом ваших пожеланий, сроков поездки и бюджета.") + section("Дополните выбранный пакет", extras, sand=True) +
        section("Как мы организуем ваше бракосочетание", work_route) +
        section("Частые вопросы", faq((
            ("Какой город лучше выбрать для бракосочетания в Грузии?", "Тбилиси предлагает широкий выбор свадебных услуг и возможности ускоренного оформления документов. Батуми подходит для свадьбы на побережье Чёрного моря, а Кутаиси — для организации официального бракосочетания в рамках короткой поездки. Мы поможем выбрать оптимальный вариант с учётом ваших пожеланий и бюджета."),
            ("Можно ли заказать индивидуальный пакет бракосочетания?", "Конечно. Мы предлагаем готовые пакеты услуг, которые можно дополнить с учётом ваших пожеланий. Выберите необходимые услуги — от подготовки документов до организации свадебного торжества. Мы согласуем состав пакета и заранее рассчитаем его стоимость."),
            ("Как получить бесплатную консультацию по бракосочетанию в Грузии?", "Расскажите нам о вашей ситуации, гражданстве партнёров и планируемых датах поездки. Наши специалисты ответят на ваши вопросы, объяснят особенности подготовки документов и помогут выбрать подходящий вариант бракосочетания. Консультация бесплатная и ни к чему вас не обязывает."),
            ("Как легализовать свидетельство о браке для Германии, Израиля, ОАЭ и других стран?", "Для использования свидетельства о браке из Грузии за границей могут потребоваться апостиль, консульская легализация и перевод документа. Например, для Германии и Израиля применяется апостиль, а для ОАЭ — консульская легализация.\n\nОбратитесь к нашим специалистам. Мы проконсультируем вас по требованиям конкретной страны и организуем необходимое оформление документов."),
        )) + consultation(), intro="Чем отличаются предложения в Тбилиси, Батуми и Кутаиси? Какие услуги входят в стоимость и можно ли изменить состав пакета? Нужны ли перевод, апостиль или легализация свидетельства о браке для Израиля, Германии, Объединённых Арабских Эмиратов или другой страны? Мы ответим на эти вопросы и поможем выбрать подходящий пакет.", heading_override="Как выбрать подходящий пакет бракосочетания?"))


def package_price(package):
    weekday, weekend = package[3:5]
    if weekday is None:
        return "Временно недоступен"
    return f"от {euro(weekday)}" if weekend else euro(weekday)


def detailed_package_card(package, copy):
    key, _, kind, weekday, weekend, *_ = package
    title = copy["title"].format(weekday=euro(weekday))
    description = "".join(f"<p>{e(paragraph)}</p>" for paragraph in copy["description"])
    detail = items(copy["includes"])
    terms = f' {e(copy["note"])}' if copy["note"] else ""
    if weekend is None:
        prices = f'<p><strong>Стоимость: {euro(weekday)} за пару</strong></p>'
    else:
        prices = f"""<p><strong>Стоимость:</strong><br>
          Понедельник – пятница: {euro(weekday)} за пару<br>
          Суббота – воскресенье: {euro(weekend)} за пару</p>"""
    return f'''<article class="catalog-card catalog-package catalog-package-detailed" id="{key}">
      <p class="eyebrow">{FORMATS[kind]}</p><h3>{e(title)}</h3>
      <p><strong>{e(copy["pitch"])}</strong></p>
      {description}
      <p><strong>{e(copy["timing"])}</strong>{terms}</p>
      {prices}
      <details><summary>В стоимость пакета входит:</summary>{detail}</details>
      <a class="button button-outline" href="#estimate" data-catalog-pick="{key}">Выбрать пакет</a>
    </article>'''


def package_card(package):
    if any(package is rated_package for rated_package in CITIES["batumi"]["packages"]):
        return batumi_package_cards("cities/batumi.html", (package,))
    key, name, kind, weekday, weekend, timing, venue, availability, extra = package
    includes = items((*COMMON_INCLUDED, extra)) if weekday is not None else f"<p>{e(extra)}</p>"
    button = (f'<a class="button button-outline" href="#estimate" data-catalog-pick="{key}">Выбрать пакет →</a>' if weekday is not None else "")
    weekday_note = f"<small>Будни {euro(weekday)} · выходные {euro(weekend)}</small>" if weekend else ""
    return f'''<article class="catalog-card catalog-package" id="{key}">
      <p class="eyebrow">{FORMATS[kind]}</p><h3>{e(name)}</h3>
      <strong class="catalog-price">{package_price(package)}{'' if weekday is None else ' за пару'}</strong>{weekday_note}
      <p><b>{e(venue)}</b><br>{e(availability)}</p>
      <p><b>Документы:</b> {e(timing)}.</p>
      <details><summary>Состав пакета</summary>{includes}</details>{button}
    </article>'''


def package_help(path):
    contact = route(path, "contacts.html")
    return f"""<aside class="catalog-card catalog-package-help" aria-labelledby="package-help-title">
      <h3 id="package-help-title">Нужна помощь с выбором пакета?</h3>
      <p>Наши специалисты помогут выбрать подходящий пакет с учётом ваших пожеланий, сроков поездки и бюджета. <strong>Консультация бесплатная.</strong></p>
      <a class="button button-primary" href="{e(contact)}" data-open-f04 data-topic="Выбор пакета в Тбилиси">Помочь выбрать пакет</a>
    </aside>"""


def comparison(packages):
    if packages is CITIES["batumi"]["packages"]:
        return ""
    headers = "".join(f'<th scope="col">{e(p[1])}</th>' for p in packages)
    rows = (
        ("Формат", [FORMATS[p[2]] for p in packages]),
        ("Место", [p[6] for p in packages]),
        ("Перевод и свидетели", ["Включены" if p[3] is not None else "—" for p in packages]),
        ("Свидетельства", ["2 экземпляра" if p[3] is not None else "—" for p in packages]),
        ("Готовность документов", [p[5] for p in packages]),
        ("Трансфер и программа", [p[8] for p in packages]),
        ("Цена за пару", [package_price(p) for p in packages]),
    )
    body = "".join(f'<tr><th scope="row">{e(label)}</th>' + "".join(f"<td>{e(value)}</td>" for value in values) + "</tr>" for label, values in rows)
    return f'<div class="catalog-table" tabindex="0" role="region" aria-label="Таблица сравнения пакетов"><table><caption class="sr-only">Состав и цены пакетов</caption><thead><tr><th scope="col">Что сравниваем</th>{headers}</tr></thead><tbody>{body}</tbody></table></div>'


def addon_cards(path):
    cards = []
    for key, group, name, amount, unit, description, condition in ADDONS:
        price = f"{euro(amount)} {unit}" if amount is not None else "Индивидуальный расчёт"
        action = f'<a class="text-link" href="{route(path, "contacts.html")}" data-open-f04 data-topic="{e(name)}">Уточнить условия →</a>'
        cards.append(f'''<article class="catalog-card catalog-tile" id="{key}" data-addon-group="{e(group)}">
          <p class="eyebrow">{e(group)}</p><h3>{e(name)}</h3><strong class="catalog-price">{price}</strong>
          <p>{e(description)}</p><p class="catalog-note">{e(condition)}</p>{action}
        </article>''')
    return '<div class="catalog-grid catalog-grid-three">' + "".join(cards) + "</div>"


def tbilisi_proposal(path, packages):
    choices = "".join(f'<option value="{e(package[0])}">{e(package[1])}</option>' for package in packages)
    return f'''<form class="catalog-estimate catalog-card catalog-proposal" data-catalog-proposal method="post">
      <label class="form-field"><span>Пакет</span><select name="package"><option value="">Помогите выбрать</option>{choices}</select></label>
      <div class="catalog-grid catalog-grid-three catalog-date-fields">
        <label class="form-field"><span>Прилёт</span><input type="date" name="arrival"></label>
        <label class="form-field"><span>Желаемая дата</span><input type="date" name="wedding"></label>
        <label class="form-field"><span>Вылет</span><input type="date" name="departure"></label>
      </div>
      <fieldset><legend>Интересующие услуги</legend><div class="catalog-options">
          <label class="catalog-option"><input type="checkbox" name="service" value="1"><span>Документы и сопровождение</span></label>
          <label class="catalog-option"><input type="checkbox" name="service" value="2"><span>Трансфер и проживание</span></label>
          <label class="catalog-option"><input type="checkbox" name="service" value="3"><span>Свадебные услуги</span></label>
      </div></fieldset>
      <label class="form-field"><span>Ваши планы и пожелания</span><textarea name="plans" rows="3"></textarea></label>
      <div class="catalog-grid catalog-grid-two">
        <label class="form-field"><span>Канал ответа</span><select name="channel" required><option value="">Выберите канал</option><option value="whatsapp">WhatsApp</option><option value="telegram">Telegram</option><option value="viber">Viber</option><option value="phone">Телефон</option><option value="email">Электронная почта</option></select></label>
        <label class="form-field"><span>Контакт для ответа</span><input name="contact" autocomplete="off" required placeholder="Номер или имя пользователя"></label>
      </div>
      <p class="catalog-note">Демонстрационная форма. Данные не отправляются.</p>
      <button class="button button-primary" type="submit" disabled>Получить предложение</button>
      <p data-proposal-result role="status" hidden></p>
    </form><script defer src="{route(path, "assets/js/catalog-proposal.js")}"></script>'''


def estimate(path, city, packages):
    options = "".join(f'<option value="{p[0]}" data-weekday="{p[3]}" data-weekend="{p[4] or ""}">{e(p[1])}</option>' for p in packages if p[3] is not None)
    extras = "".join(
        f'<label class="catalog-option"><input type="checkbox" name="addon" value="{key}" data-price="{amount if amount is not None else ""}"><span>{e(name)} <small data-addon-price>{euro(amount) if amount is not None else "По запросу"}</small></span></label>'
        for key, _, name, amount, _, _, _ in ADDONS
    )
    express_price = BATUMI_STANDARD_EXPRESS if city == "Батуми" else ""
    return f'''<div class="catalog-estimate-layout">
      <form class="catalog-estimate catalog-card" data-catalog-estimate data-city-name="{e(city)}" data-standard-express="{express_price}" method="post">
        <label class="form-field"><span>Пакет</span><select name="package" required>{options}</select></label>
        <div class="catalog-grid catalog-grid-three catalog-date-fields">
          <label class="form-field"><span>Прилёт</span><input type="date" name="arrival"></label>
          <label class="form-field"><span>Желаемая дата</span><input type="date" name="wedding"></label>
          <label class="form-field"><span>Вылет</span><input type="date" name="departure"></label>
        </div>
        <fieldset><legend>Дополнительные услуги</legend><div class="catalog-options">{extras}</div></fieldset>
        <div class="catalog-grid catalog-grid-two">
          <label class="form-field"><span>Канал ответа</span><select name="channel" required><option value="">Выберите канал</option><option value="whatsapp">WhatsApp</option><option value="telegram">Telegram</option><option value="viber">Viber</option><option value="phone">Телефон</option><option value="email">Электронная почта</option></select></label>
          <label class="form-field"><span>Контакт для ответа</span><input name="contact" autocomplete="off" required placeholder="Номер или имя пользователя"></label>
        </div>
        <label class="form-field"><span>Где будете использовать свидетельство?</span><input name="country" placeholder="Например, Германия"></label>
        <p class="catalog-note">Демонстрационная форма. Данные не отправляются.</p>
        <button class="button button-primary" type="submit" disabled>Собрать расчёт</button>
        <p data-catalog-result role="status" hidden></p>
      </form>
      <aside class="catalog-card catalog-total"><h3>Ваш предварительный расчёт</h3><output data-catalog-total aria-live="polite"></output><p data-catalog-unknown></p><p>Проверьте, что уже входит в пакет. Дополнения, расходы третьих лиц и доплаты за срочную дату согласовываются отдельно.</p>{consultation()}</aside>
    </div><script defer src="{route(path, "assets/js/catalog.js")}"></script>'''


def tbilisi_additional_services():
    content = """<div class="faq catalog-faq">
      <details><summary>1. Документы и сопровождение</summary><ul>
        <li>Перевод и нотариальное заверение дополнительных документов</li>
        <li>Подготовка документов собственных свидетелей</li>
        <li>Ускоренное оформление апостиля</li>
        <li>Экспресс-доставка свидетельства о браке</li>
        <li>Туристическая SIM-карта</li>
      </ul></details>
      <details><summary>2. Трансфер и проживание</summary><ul>
        <li>Трансфер из аэропорта и обратно</li>
        <li>Трансфер к месту бракосочетания и обратно</li>
        <li>Помощь с бронированием гостиницы</li>
      </ul></details>
      <details><summary>3. Свадебные услуги</summary><ul>
        <li>Профессиональная фото- и видеосъёмка</li>
        <li>Макияж и свадебная причёска</li>
        <li>Свадебный букет — стандартный или индивидуальный</li>
        <li>Аренда свадебного платья</li>
        <li>Оформление места свадебной церемонии</li>
        <li>Свадебный торт</li>
        <li>Музыканты, диджей, звуковое и световое оборудование</li>
        <li>Организация ресторана и праздничного ужина</li>
        <li>Декор праздничного ужина</li>
      </ul></details>
    </div>
    <p><strong>Стоимость дополнительных услуг рассчитывается индивидуально.</strong></p>
    <div class="catalog-actions"><a class="button button-primary" href="#estimate" data-proposal-services>Заказать дополнительные услуги</a></div>"""
    return section("Дополнительные услуги в Тбилиси", content, id="tbilisi-additional-services", intro="Дополните выбранный пакет услугами по вашему желанию. Мы организуем трансфер, бронирование гостиницы, фото- и видеосъёмку, макияж, причёску, цветы и праздничный ужин. При необходимости предложим ускоренное оформление и доставку документов.")


def batumi_package_cards(path, packages):
    import json
    from pathlib import Path

    data = json.loads(Path(__file__).with_name("batumi-packages.json").read_text(encoding="utf-8"))
    cards = []
    for key, _, kind, weekday, weekend, *_ in packages:
        copy = data[key]
        if copy.get("unavailable"):
            weekday, weekend = copy["weekday"], copy["weekend"]
        title = copy["title"].format(weekday=euro(weekday))
        note = f' {e(copy["note"])}' if copy["note"] else ""
        price = f'<p><strong>Стоимость: {euro(weekday)} за пару</strong></p>'
        if weekend is not None:
            price = f'<p><strong>Стоимость:</strong><br>Понедельник – пятница: {euro(weekday)} за пару<br>Суббота – воскресенье: {euro(weekend)} за пару</p>'
        if copy.get("unavailable"):
            availability = "<p><strong>Временно недоступен</strong></p>"
            action = f'<a class="button button-outline" href="{e(route(path, "contacts.html"))}" data-open-f04 data-topic="Доступность пакета «Классик» в Батуми">Уточнить доступность</a>'
        else:
            availability = ""
            action = f'<a class="button button-outline" href="#estimate" data-catalog-pick="{key}">Выбрать пакет</a>'
        cards.append(f"""<article class="catalog-card catalog-package catalog-package-detailed" id="{key}">
          <p class="eyebrow">{FORMATS[kind]}</p><h3>{e(title)}</h3>
          <p><strong>{e(copy["pitch"])}</strong></p><p>{e(copy["description"])}</p>
          <p><strong>{e(copy["timing"])}</strong>{note}</p>
          {price}{availability}
          <details><summary>В стоимость пакета входит:</summary>{items(copy["includes"])}</details>
          {action}
        </article>""")
    return "".join(cards)


def batumi_proposal(path, packages):
    choices = "".join(f'<option value="{e(package[0])}">{e(package[1])}</option>' for package in packages)
    return f'''<form class="catalog-estimate catalog-card catalog-proposal" data-catalog-proposal method="post">
      <label class="form-field"><span>Пакет</span><select name="package"><option value="">Помогите выбрать</option>{choices}</select></label>
      <div class="catalog-grid catalog-grid-three catalog-date-fields">
        <label class="form-field"><span>Прилёт</span><input type="date" name="arrival"></label>
        <label class="form-field"><span>Желаемая дата</span><input type="date" name="wedding"></label>
        <label class="form-field"><span>Вылет</span><input type="date" name="departure"></label>
      </div>
      <label class="form-field"><span>Ваши планы и пожелания</span><textarea name="plans" rows="3"></textarea></label>
      <div class="catalog-grid catalog-grid-two">
        <label class="form-field"><span>Канал ответа</span><select name="channel" required><option value="">Выберите канал</option><option value="whatsapp">WhatsApp</option><option value="telegram">Telegram</option><option value="viber">Viber</option><option value="phone">Телефон</option><option value="email">Электронная почта</option></select></label>
        <label class="form-field"><span>Контакт для ответа</span><input name="contact" autocomplete="off" required placeholder="Номер или имя пользователя"></label>
      </div>
      <p class="catalog-note">Демонстрационная форма. Данные не отправляются.</p>
      <button class="button button-primary" type="submit" disabled>Получить предложение</button>
      <p data-proposal-result role="status" hidden></p>
    </form><script defer src="{route(path, "assets/js/batumi-proposal.js")}"></script>'''


def batumi_package_help(path):
    contact = route(path, "contacts.html")
    return f"""<aside class="catalog-card catalog-package-help" aria-labelledby="package-help-title">
      <h3 id="package-help-title">Нужна помощь с выбором пакета?</h3>
      <p>Наши специалисты помогут выбрать подходящий пакет с учётом ваших пожеланий, сроков поездки и бюджета. <strong>Консультация бесплатная.</strong></p>
      <a class="button button-primary" href="{e(contact)}" data-open-f04 data-topic="Выбор пакета в Батуми">Помочь выбрать пакет</a>
    </aside>"""


def batumi_services():
    content = """<div class="faq catalog-faq">
      <details><summary>1. Документы и сопровождение</summary><ul><li>Перевод и нотариальное заверение дополнительных документов</li><li>Подготовка документов собственных свидетелей</li><li>Ускоренное оформление апостиля</li><li>Экспресс-доставка свидетельства о браке</li></ul></details>
      <details><summary>2. Трансфер и проживание</summary><ul><li>Трансфер из аэропорта и обратно</li><li>Трансфер к месту бракосочетания и обратно</li><li>Помощь с бронированием гостиницы</li></ul></details>
      <details><summary>3. Свадебные услуги</summary><ul><li>Профессиональная фото- и видеосъёмка</li><li>Макияж и свадебная причёска</li><li>Свадебный букет — стандартный или индивидуальный</li><li>Аренда свадебного платья</li><li>Оформление места свадебной церемонии</li><li>Свадебный торт</li><li>Музыканты, диджей, звуковое и световое оборудование</li><li>Организация ресторана и праздничного ужина</li><li>Декор праздничного ужина</li></ul></details>
    </div>
    <p><strong>Стоимость дополнительных услуг рассчитывается индивидуально.</strong></p>
    <div class="catalog-actions"><a class="button button-primary" href="#estimate" data-proposal-services>Заказать дополнительные услуги</a></div>"""
    return section("Дополнительные услуги в Батуми", content, intro="Дополните выбранный пакет услугами по вашему желанию. Наши специалисты помогут организовать поездку, подготовку документов и свадебное торжество.")


def batumi_cross_links(path):
    previews = (
        ("tbilisi", "Тбилиси", "Регистрация в Доме юстиции, церемония в ЗАГСе или свадьба на Мтацминде."),
        ("kutaisi", "Кутаиси", "Официальная регистрация брака для короткой поездки в Грузию."),
    )
    cards = "".join(
        f"""<article class="catalog-card catalog-city-card">
          {photo(path, key, lazy=True)}
          <div class="catalog-card-body">
            <h3>{e(name)}</h3><p>{e(description)}</p>
            <a class="button button-outline" href="{e(route(path, f'cities/{key}.html'))}"
               aria-label="Посмотреть пакеты и цены: {e(name)}">Посмотреть пакеты и цены</a>
          </div>
        </article>"""
        for key, name, description in previews
    )
    return f'<div class="catalog-grid catalog-grid-two">{cards}</div>'


def batumi_city_layout(path, intro, frame, title, hero, packages):
    cards = "".join(package_card(package) for package in packages)
    content = (
        hero + section("Пакеты и стоимость", f'<div class="catalog-grid catalog-grid-three">{cards}</div>' + source_note(),
                       id="city-packages", sand=True)
        + batumi_package_help(path)
        + batumi_services()
        + section("Получите индивидуальное предложение", batumi_proposal(path, packages), id="estimate",
                  intro="Расскажите нам о ваших планах и укажите даты поездки. Наши специалисты подготовят предложение с учётом ваших пожеланий и бюджета.")
        + section("Бракосочетание в других городах Грузии", batumi_cross_links(path), sand=True)
    )
    return start(path, intro, frame, title, content).replace(
        "</head>", f'<link rel="stylesheet" href="{route(path, "assets/css/batumi-proposal.css")}"></head>', 1
    )


def city_page(key, frame):
    city = CITIES[key]
    name, locative, intro, packages = (city[k] for k in ("name", "locative", "intro", "packages"))
    path = f"cities/{key}.html"
    title = f"Регистрация брака в {locative}: пакеты и цены"
    advantage = ""
    copy_class = ""
    if key == "tbilisi":
        copy_class = ' class="catalog-tbilisi-copy"'
        title = "Бракосочетание в Тбилиси — регистрация и свадебные церемонии"
        intro = "От экономичной регистрации в Доме юстиции до торжественного бракосочетания в ЗАГСе или на Мтацминде. Выберите подходящий формат, а мы организуем ваше бракосочетание и необходимые дополнительные услуги."
        advantage = "Особое преимущество Тбилиси — возможность срочной регистрации брака и ускоренного оформления свидетельства с переводом и легализацией до вашего вылета."
    advantage_markup = f'<p class="lead">{e(advantage)}</p>' if advantage else ""
    hero = f'''<section class="catalog-hero"><div class="shell catalog-hero-grid">
      <div{copy_class}><p class="eyebrow">{e(city["region"])}</p><h1>{title}</h1><p class="lead">{e(intro)}</p>{advantage_markup}
        <strong class="catalog-price">{f"Стоимость базового пакета: от {euro(packages[0][3])}" if key == "tbilisi" else f"от {euro(packages[0][3])} за пару"}</strong>
        <div class="catalog-actions"><a class="button button-outline" href="#city-packages">{"Посмотреть пакеты" if key == "tbilisi" else "Смотреть пакеты"}</a>{consultation()}</div>
      </div>{photo(path, key)}
    </div></section>'''
    if key == "batumi":
        title = "Бракосочетание и свадьба в Батуми"
        intro = "Совместите официальную регистрацию брака с незабываемым свадебным днём на побережье Чёрного моря."
        hero = f'''<section class="catalog-hero"><div class="shell catalog-hero-grid">
      <div><p class="eyebrow">{e(city["region"])}</p><h1>{e(title)}</h1>
        <p class="lead">{e(intro)}</p>
        <p class="lead">Мы организуем подготовку документов, бракосочетание и оформление свидетельства о браке. По вашему желанию дополним свадебный день романтической церемонией у моря, фотосессией и праздничным ужином.</p>
        <strong class="catalog-price">Стоимость базового пакета: от 800 €</strong>
        <div class="catalog-actions"><a class="button button-outline" href="#city-packages">Посмотреть пакеты</a>{consultation()}</div>
      </div>{photo(path, key)}
    </div></section>'''
    if key == "batumi":
        return batumi_city_layout(path, intro, frame, title, hero, packages)
    if key == "kutaisi":
        title = 'Бракосочетание в Кутаиси — регистрация и свадебные церемонии'
        intro = 'В Кутаиси мы предлагаем несколько форматов бракосочетания: от простой официальной регистрации до индивидуальной свадебной церемонии. Наши специалисты организуют подготовку документов, регистрацию брака и оформление свидетельства с апостилем.'
        hero = f'''<section class="catalog-hero"><div class="shell catalog-hero-grid">
          <div><p class="eyebrow">{e(city["region"])}</p><h1>{e(title)}</h1><p class="lead">{e(intro)}</p>
            <strong class="catalog-price">Стоимость базового пакета: от {euro(packages[0][3])}</strong>
            <div class="catalog-actions"><a class="button button-outline" href="#city-packages">Посмотреть пакеты</a>{consultation()}</div>
          </div>{photo(path, key)}
        </div></section>'''
    if key == "kutaisi":
        return kutaisi_city_layout(path, intro, frame, title, hero, packages)
    places = tiles((place, description, "") for place, description in city["places"])
    after_packages = package_help(path) if key == "tbilisi" else ""
    addon_prices = {key: euro(amount) for key, _, _, amount, _, _, _ in ADDONS if amount is not None}
    extras = tiles([
        ("Трансферы", f"Ориентир за отдельный маршрут — {addon_prices['transport']}. Сверьте, какие поездки уже предусмотрены пакетом.", link(path, "services.html#transport", "Транспорт →")),
        ("Фото, цветы и образ", f"Пример расчёта: съёмка на два часа — {addon_prices['photography']}, букет — {addon_prices['flowers']}, макияж и укладка — {addon_prices['beauty']}. Эти позиции могут входить в свадебный пакет.", link(path, "services.html#photography", "Съёмка и оформление →")),
        ("Ускорение и доставка", f"Для «Стандарта» в Батуми опубликована опция ускорения за {euro(BATUMI_STANDARD_EXPRESS)}. В остальных случаях сроки и стоимость доставки или ускорения считаем отдельно.", link(path, "services.html#delivery", "Документальные услуги →")),
    ])
    journey = items((
        "До поездки: проверьте комплект и согласуйте время подачи и регистрации.",
        city["route"],
        "После регистрации: получите согласованные экземпляры и уточните срок готовности перевода и апостиля.",
        "Получение: согласуйте выдачу на месте или доставку, особенно если вылетаете раньше.",
    ), ordered=True)
    questions = faq((
        (f"Когда планировать поездку в {name}?", city["route"]),
        ("Что показать до бронирования?", "Сообщите, какие документы есть на руках, был ли предыдущий брак и где будет использоваться свидетельство. Состав комплекта проверим по ситуации."),
        ("Когда получим документы?", "Срок регистрации и срок готовности комплекта согласуются отдельно. Если вылетаете раньше, обсудите получение или доставку."),
    ))
    approved_packages = {}
    if key == "tbilisi":
        copy_path = Path(__file__).with_name("tbilisi-packages.json")
        approved_packages = json.loads(copy_path.read_text(encoding="utf-8"))
    package_cards = "".join(
        detailed_package_card(package, approved_packages[package[0]])
        if package[0] in approved_packages else package_card(package)
        for package in packages
    )
    if key == "tbilisi":
        city_previews = (
            ("batumi", "Батуми", "Регистрация брака в городе и свадебная церемония на побережье Чёрного моря."),
            ("kutaisi", "Кутаиси", "Официальная регистрация брака для короткой поездки в Грузию."),
        )
        cross = '<div class="catalog-grid catalog-grid-two">' + "".join(
            f"""<article class="catalog-card catalog-city-card">
              {photo(path, city_key, lazy=True)}
              <div class="catalog-card-body">
                <h3>{e(city_name)}</h3>
                <p>{e(description)}</p>
                <a class="button button-outline" href="{e(route(path, f'cities/{city_key}.html'))}"
                   aria-label="Посмотреть пакеты и цены: {e(city_name)}">Посмотреть пакеты и цены</a>
              </div>
            </article>"""
            for city_key, city_name, description in city_previews
        ) + "</div>"
    else:
        cross = '<div class="catalog-actions">' + "".join(link(path, f"cities/{item}.html", other["name"], "button button-outline") for item, other in CITIES.items() if item != key) + link(path, "packages.html", "Все города →") + "</div>"
    package_heading = "Пакеты и цены на бракосочетание в Тбилиси" if key == "tbilisi" else "Пакеты и стоимость"
    package_intro = "<p>Официальная регистрация брака, срочное оформление документов, торжественная церемония в ЗАГСе или свадьба на Мтацминде. Мы предлагаем различные пакеты услуг с возможностью индивидуального дополнения. Ознакомьтесь с условиями и стоимостью каждого предложения.</p>" if key == "tbilisi" else ""
    return start(path, intro, frame, title, hero + section(package_heading, package_intro + '<div class="catalog-grid catalog-grid-three">' +
        package_cards + "</div>" + source_note(), id="city-packages", sand=True) +
        after_packages +
        (section("Сравните пакеты", comparison(packages), intro="По каждому пакету показаны место, документы, сроки и дополнительные позиции.") if key != "tbilisi" else "") +
        (section("Места и форматы", places, sand=True, intro=city["route"]) if key != "tbilisi" else "") +
        (tbilisi_additional_services() if key == "tbilisi" else section("Дополнительные услуги", extras) + section("Сроки и подготовка", f'<div class="catalog-route">{journey}</div>' + questions + '<div class="catalog-actions">' + link(path, topic_path("dokumenty-dlya-braka"), "Что подготовить →") + link(path, topic_path("apostil-perevod"), "Апостиль и перевод →") + "</div>", sand=True)) +
        (section("Получите индивидуальное предложение", tbilisi_proposal(path, packages), id="estimate", intro="Расскажите нам о ваших планах, выберите интересующие услуги и укажите даты поездки. Наши специалисты подготовят предложение с учётом ваших пожеланий и бюджета.") if key == "tbilisi" else
         section("Соберите предварительный расчёт", estimate(path, name, packages), id="estimate", intro="Выберите пакет и дополнения. Укажите возможные даты поездки и способ ответа.")) +
        section("Бракосочетание в других городах Грузии" if key == "tbilisi" else "Сравните с другими городами", cross, sand=True))


def kutaisi_package_help(path):
    contact = route(path, "contacts.html")
    return f"""<aside class="catalog-card catalog-package-help" aria-labelledby="package-help-title">
      <h3 id="package-help-title">Нужна помощь с выбором пакета?</h3>
      <p>Наши специалисты помогут выбрать подходящий пакет с учётом ваших пожеланий, сроков поездки и бюджета. <strong>Консультация бесплатная.</strong></p>
      <a class="button button-primary" href="{e(contact)}" data-open-f04 data-topic="Выбор пакета в Кутаиси">Помочь выбрать пакет</a>
    </aside>"""


def kutaisi_services():
    content = (
        '<div class="faq catalog-faq">' + '<details><summary>1. Документы и сопровождение</summary><ul><li>Организация свидетелей</li><li>Перевод и легализация свидетельства о браке</li><li>Ускоренное оформление документов по возможности</li></ul></details><details><summary>2. Трансфер</summary><ul><li>Организация трансфера</li></ul></details><details><summary>3. Свадебные услуги</summary><ul><li>Частная свадебная церемония в ЗАГСе</li><li>Макияж, причёска и свадебный букет</li><li>Профессиональная фотосъёмка</li></ul></details>' + '</div>'
        '<p><strong>Стоимость дополнительных услуг рассчитывается индивидуально.</strong></p>'
        '<div class="catalog-actions"><a class="button button-primary" href="#estimate" '
        'data-proposal-services>Заказать дополнительные услуги</a></div>'
    )
    return section('Дополнительные услуги в Кутаиси', content, intro="Дополните выбранный пакет услугами по вашему желанию.")


def kutaisi_proposal(path, packages):
    choices = "".join(f'<option value="{e(package[0])}">{e(package[1])}</option>' for package in packages)
    return f'''<form class="catalog-estimate catalog-card catalog-proposal" data-catalog-proposal method="post">
      <label class="form-field"><span>Пакет</span><select name="package"><option value="">Помогите выбрать</option>{choices}</select></label>
      <div class="catalog-grid catalog-grid-three catalog-date-fields">
        <label class="form-field"><span>Прилёт</span><input type="date" name="arrival"></label>
        <label class="form-field"><span>Желаемая дата</span><input type="date" name="wedding"></label>
        <label class="form-field"><span>Вылет</span><input type="date" name="departure"></label>
      </div>
      <fieldset><legend>Интересующие услуги</legend><div class="catalog-options">
          <label class="catalog-option"><input type="checkbox" name="service" value="1"><span>Документы и сопровождение</span></label>
          <label class="catalog-option"><input type="checkbox" name="service" value="2"><span>Трансфер</span></label>
          <label class="catalog-option"><input type="checkbox" name="service" value="3"><span>Свадебные услуги</span></label>
      </div></fieldset>
      <label class="form-field"><span>Ваши планы и пожелания</span><textarea name="plans" rows="3"></textarea></label>
      <div class="catalog-grid catalog-grid-two">
        <label class="form-field"><span>Канал ответа</span><select name="channel" required><option value="">Выберите канал</option><option value="whatsapp">WhatsApp</option><option value="telegram">Telegram</option><option value="viber">Viber</option><option value="phone">Телефон</option><option value="email">Электронная почта</option></select></label>
        <label class="form-field"><span>Контакт для ответа</span><input name="contact" autocomplete="off" required placeholder="Номер или имя пользователя"></label>
      </div>
      <p class="catalog-note">Демонстрационная форма. Данные не отправляются.</p>
      <button class="button button-primary" type="submit" disabled>Получить предложение</button>
      <p data-proposal-result role="status" hidden></p>
    </form><script defer src="{route(path, "assets/js/kutaisi-proposal.js")}"></script>'''


def kutaisi_cross_links(path):
    previews = (
        ("tbilisi", "Тбилиси", "Регистрация в Доме юстиции, церемония в ЗАГСе или свадьба на Мтацминде."),
        ("batumi", "Батуми", "Регистрация брака в городе и свадебная церемония на побережье Чёрного моря."),
    )
    cards = "".join(
        f"""<article class="catalog-card catalog-city-card">
          {photo(path, key, lazy=True)}
          <div class="catalog-card-body">
            <h3>{e(name)}</h3><p>{e(description)}</p>
            <a class="button button-outline" href="{e(route(path, f'cities/{key}.html'))}"
               aria-label="Посмотреть пакеты и цены: {e(name)}">Посмотреть пакеты и цены</a>
          </div>
        </article>"""
        for key, name, description in previews
    )
    return f'<div class="catalog-grid catalog-grid-two">{cards}</div>'


def kutaisi_city_layout(path, intro, frame, title, hero, packages):
    cards = "".join(package_card(package) for package in packages)
    content = (
        hero + section("Пакеты и цены на бракосочетание в Кутаиси", f'<div class="catalog-grid catalog-grid-three">{cards}</div>' + source_note(),
                       id="city-packages", sand=True)
        + kutaisi_package_help(path)
        + kutaisi_services()
        + section("Получите индивидуальное предложение", kutaisi_proposal(path, packages), id="estimate",
                  intro="Расскажите нам о ваших планах, выберите интересующие услуги и укажите даты поездки. Наши специалисты подготовят предложение с учётом ваших пожеланий и бюджета.")
        + section("Бракосочетание в других городах Грузии", kutaisi_cross_links(path), sand=True)
    )
    return start(path, intro, frame, title, content).replace(
        "</head>", f'<link rel="stylesheet" href="{route(path, "assets/css/kutaisi-proposal.css")}"></head>', 1
    )


def services(frame):
    path = "services.html"
    title = "Дополнительные услуги для бракосочетания в Грузии"
    intro = "Переводы, трансфер, съёмка и детали церемонии. Выберите нужные позиции и уточните, какие уже входят в пакет."
    hero = f'''<section class="catalog-hero"><div class="shell catalog-hero-grid">
      <div><p class="eyebrow">Документы · поездка · свадебный день</p><h1>{title}</h1><p class="lead">{intro}</p>
        <div class="catalog-actions"><a class="button button-outline" href="#service-catalog">Посмотреть услуги</a>{consultation()}</div>
      </div>{photo(path, "kutaisi")}
    </div></section>'''
    navigation = '<nav class="catalog-actions" aria-label="Категории услуг">' + "".join(
        f'<a class="button button-outline" href="#{key}">{label}</a>' for key, label in (("documents", "Документы"), ("transport", "Поездка"), ("photography", "Свадебный день"))
    ) + "</nav>"
    return start(path, intro, frame, title, hero + section("Каталог дополнений", navigation + addon_cards(path), id="service-catalog", sand=True, intro="Часть позиций уже входит в отдельные пакеты. Примерные цены помечены как демонстрационные.") +
        section("Как собрать заказ", tiles([
            ("1. Выберите город", "Начните с дат поездки и удобного места регистрации.", link(path, "packages.html#cities", "Выбрать город →")),
            ("2. Сверьте состав", "Посмотрите, какие трансферы, документы и услуги уже посчитаны.", link(path, "packages.html#comparison", "Сравнить форматы →")),
            ("3. Запросите расчёт", "Перечислите дополнения и укажите, где будете использовать документ.", link(path, "contacts.html", "Задать вопрос →")),
        ])) + section("Уточнения по дополнениям", faq((
            ("Можно заказать только документальную услугу?", "Опишите задачу и укажите документ и страну использования. Возможность отдельного заказа согласуется по ситуации."),
            ("Где проверить, включён ли трансфер?", "Откройте выбранный городской пакет и уточните конкретные точки маршрута. Поездка для гостей и дополнительное ожидание могут считаться отдельно."),
            ("Как согласовать съёмку и оформление?", "Укажите город, локацию, желаемое время, гостей и примеры образа. В расчёте отдельно выделим услуги специалиста, материалы и доплаты."),
        )) + consultation(), sand=True))


def topic_page(slug, frame):
    path = topic_path(slug)
    title, kicker, city, intro, points, destinations = TOPICS[slug]
    hero_class = "catalog-hero catalog-hero--light" if slug == "dokumenty-dlya-braka" else "catalog-hero"
    hero = f'''<section class="{hero_class}"><div class="shell catalog-hero-grid">
      <div><p class="eyebrow">{e(kicker)}</p><h1>{e(title)}</h1><p class="lead">{e(intro)}</p>
        <div class="catalog-actions">{link(path, "packages.html#cities", "Выбрать город", "button button-outline")}{consultation()}</div>
      </div>{photo(path, city)}
    </div></section>'''
    points_title = "Какие документы необходимо подготовить?" if slug == "dokumenty-dlya-braka" else "Что важно заранее"
    content = section(points_title, tiles((heading, body, "") for heading, body in points), sand=True)
    if slug == "srochnaya-registraciya-braka":
        express = [p for p in CITIES["tbilisi"]["packages"] if p[0] == "express"]
        content += section("Укажите желаемые даты для Тбилиси", estimate(path, "Тбилиси", express), id="estimate", intro="Демо-форма считает ориентир. Доступность даты проверяется отдельно.")
    next_links = '<div class="catalog-actions">' + "".join(link(path, target, label + " →", "button button-outline") for target, label in destinations) + "</div>"
    if slug != "dokumenty-dlya-braka":
        content += section("Продолжить подготовку", next_links)
    return start(path, intro, frame, title, hero + content)
