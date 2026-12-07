"""Render the local SEO review panel from the plan and built pages."""

from html import escape, unescape
import json
from pathlib import Path
import re

from seo_pages import DESCRIPTION, TITLE, relative_url

PANEL = re.compile(r'\n<section data-seo-review>.*?</section>\n', re.S)
STYLE = re.compile(r'<link rel="stylesheet" data-seo-review-style href="[^"]+">')
H1 = re.compile(r"<h1\b[^>]*>(.*?)</h1>", re.S)


def page_heading(source):
    return " ".join(unescape(re.sub(r"<[^>]*>", "", H1.search(source)[1])).split())


def table(caption, columns, rows):
    headers = "".join(f'<th scope="col">{escape(value)}</th>' for value in columns)
    body = "".join("<tr>" + "".join(f"<td>{escape(value)}</td>" for value in row) + "</tr>" for row in rows)
    if not body:
        body = f'<tr><td colspan="{len(columns)}">Нет записей</td></tr>'
    return (f'<div class="seo-review-table" tabindex="0" role="region" aria-label="{escape(caption)}">'
            f'<table><caption>{escape(caption)}</caption><thead><tr>{headers}</tr></thead><tbody>{body}</tbody></table></div>')


def definition_list(pairs):
    return "<dl>" + "".join(f"<div><dt>{escape(label)}</dt><dd>{escape(value)}</dd></div>" for label, value in pairs) + "</dl>"


def make_panel(data, page, source):
    record = data[page]
    description = DESCRIPTION.search(source)
    title = TITLE.search(source)
    metadata = definition_list([
        ("Title", unescape(source[title.end(1):title.start(2)])),
        ("Meta Description", unescape(source[description.end(1):description.start(2)])),
        ("H1", page_heading(source)),
    ])
    general = definition_list([
        ("Страница", record["name"]), ("Фактический файл", "bineli-mockup/" + page),
        ("Проектный URL", record["url"]), ("Вопрос клиента", record["question"]),
        ("Интент", record["intent"]), ("Приоритет SEO", record["priority"]),
    ])
    keywords = table("Основной и дополнительные запросы", ("Роль", "Фраза", "Среднее в месяц", "Статус", "Назначение"), record["keywords"])
    link_plan = []
    for keyword, target, level, note in record.get("keyword_links", []):
        address = target or "Требуется подходящая страница"
        link_plan.append((keyword, level or "—", address, note))
    linking = table(
        "Ссылки с дополнительных ключей",
        ("Анкор из Excel", "Уровень назначения", "Локальный URL от корня макета", "Действие разработчика"),
        link_plan,
    ) if link_plan else ""
    return f'''
<section data-seo-review>
  <div class="shell">
    <details class="seo-review-panel">
      <summary class="button button-outline">SEO-оптимизация</summary>
      <div class="seo-review-content">
        <h2>Общая информация</h2>{general}
        <h2>Ключевые запросы</h2>{keywords}
        <p>Данные Google Ads относятся к русскоязычным запросам в Израиле за 01.11.2025–31.10.2026. Значение 50 — укрупнённая оценка Google Ads, ориентировочный диапазон 10–100 запросов в месяц. Ноль в выгрузке сам по себе не доказывает отсутствия спроса.</p>
        <h2>SEO-метаданные</h2>{metadata}
        <h2>План перелинковки по ключевым словам</h2>
        <p>Использовать анкор дословно. Если фразы нет в тексте, сначала согласовать её размещение. Таблица показывает задания на внедрение.</p>
        {linking}
      </div>
    </details>
  </div>
</section>
'''


def apply_review(root: Path, mode):
    if mode not in {"review", "production"}:
        raise ValueError("BINELI_BUILD_MODE must be review or production")
    data = json.loads((root / "seo-review.json").read_text(encoding="utf-8"))
    sources = {}
    for page in data:
        with (root / page).open(encoding="utf-8", newline="") as file:
            sources[page] = STYLE.sub("", PANEL.sub("", file.read()))
        data[page]["name"] = page_heading(sources[page])
    for page, source in sources.items():
        if mode == "review" and data[page].get("show_panel", True):
            panel = make_panel(data, page, source)
            style = f'<link rel="stylesheet" data-seo-review-style href="{relative_url(page, "assets/css/seo-review.css")}">'
            source = source.replace("</head>", style + "</head>", 1).replace("</main>", panel + "</main>", 1)
        (root / page).write_bytes(source.encode("utf-8"))
