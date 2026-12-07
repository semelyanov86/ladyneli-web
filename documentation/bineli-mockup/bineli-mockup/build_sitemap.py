"""Build the local BINELI sitemap from the inventory and built HTML."""
from collections import defaultdict, deque
from html import escape
from html.parser import HTMLParser
import json
from pathlib import Path
import posixpath
import re
from urllib.parse import unquote, urlsplit

ROOT = Path(__file__).resolve().parent
INVENTORY = ROOT / "sitemap-inventory.json"


class PageLinks(HTMLParser):
    """Collect local link labels and their visible section or shared area."""
    def __init__(self):
        super().__init__(convert_charrefs=True)
        self.area = []
        self.heading = ""
        self.active_heading = None
        self.anchor = None
        self.links = []
        self.review = 0

    def handle_starttag(self, tag, pairs):
        attrs = dict(pairs)
        if tag in ("header", "footer", "main", "section", "dialog", "nav", "div"):
            self.area.append((tag, attrs))
        if tag == "a" and attrs.get("href"):
            if any("data-seo-review" in data for _, data in self.area):
                return
            placement = "Содержимое страницы"
            for kind, data in reversed(self.area):
                if kind == "footer":
                    placement = "Футер"
                    break
                if kind == "header" or data.get("id") == "main-nav":
                    placement = "Шапка и меню"
                    break
                if kind == "nav" and data.get("aria-label") == "Хлебные крошки":
                    placement = "Хлебные крошки"
                    break
                if "data-seo-related" in data:
                    placement = "Связанные материалы"
                    break
            self.anchor = (attrs["href"], placement, attrs.get("aria-label", ""), [])

    def handle_data(self, text):
        if self.anchor:
            self.anchor[3].append(text)

    def handle_endtag(self, tag):
        if tag == "a" and self.anchor:
            href, placement, label, parts = self.anchor
            self.links.append((href, placement, " ".join(" ".join(parts).split()) or label))
            self.anchor = None
        for position in range(len(self.area) - 1, -1, -1):
            if self.area[position][0] == tag:
                del self.area[position:]
                break


def parse_routes(records):
    paths = {row["path"] for row in records if (ROOT / row["path"]).is_file()}
    outgoing = {path: defaultdict(list) for path in paths}
    incoming = {path: defaultdict(list) for path in paths}
    for source in sorted(paths - {"sitemap.html"}):
        parser = PageLinks()
        parser.feed((ROOT / source).read_text(encoding="utf-8"))
        for href, area, label in parser.links:
            parsed = urlsplit(href)
            if parsed.scheme or parsed.netloc or not parsed.path:
                continue
            target = posixpath.normpath(posixpath.join(posixpath.dirname(source), unquote(parsed.path)))
            if target not in paths or target == source:
                continue
            destination = target + ("?" + parsed.query if parsed.query else "") + ("#" + parsed.fragment if parsed.fragment else "")
            edge = (area, label, destination)
            if edge not in outgoing[source][target]:
                outgoing[source][target].append(edge)
                incoming[target][source].append(edge)
    for target in sorted(paths - {"sitemap.html"}):
        edge = ("Дерево карты", "", target)
        outgoing["sitemap.html"][target].append(edge)
        incoming[target]["sitemap.html"].append(edge)
    return outgoing, incoming


def render(records):
    from sitemap_images import image_details, image_summary, page_images
    records = [row for row in records if (ROOT / row["path"]).is_file()]
    indexed = {row["path"]: row for row in records}
    outgoing, incoming = parse_routes(records)
    shortest = {"index.html": []}
    paths = deque(shortest)
    while paths:
        source = paths.popleft()
        for dest, variants in outgoing[source].items():
            if dest in shortest:
                continue
            shortest[dest] = shortest[source] + [(source, variants[0])]
            paths.append(dest)

    def reference(path):
        row = indexed[path]
        return f'<a href="#{escape(row["node"])}">{escape(row["title"])}</a>'

    def connections(adjacent, direction):
        if not adjacent:
            return f'<p>{direction} · 0</p>'
        rows = []
        for path in sorted(adjacent, key=lambda item: indexed[item]["number"]):
            variants = []
            for area, label, dest in adjacent[path]:
                text = f'{area} · {label}' if label else area
                variants.append(f'<li>{escape(text)} <code>{escape(dest)}</code></li>')
            rows.append(f'<li>{reference(path)} · <a href="{escape(path)}">Открыть страницу</a><ul>{"".join(variants)}</ul></li>')
        return f'<details class="direction"><summary>{direction} · {len(rows)}</summary><ul>{"".join(rows)}</ul></details>'

    def route_to(row):
        path = row["path"]
        if path == "index.html":
            return ""
        if path not in shortest:
            return '<p>Прямой маршрут с главной по ссылкам карты не найден.</p>'
        route = shortest[path]
        trail = []
        for source, (_, label, dest) in route:
            trail.append(reference(source))
            if dest.split("?", 1)[0].split("#", 1)[0] == path:
                trail.append(f'<a href="{escape(path)}">{escape(label or row["title"])}</a>')
        return '<p><strong>Путь с главной</strong> ' + ' <span aria-hidden="true">→</span> '.join(trail) + '</p>'

    children = defaultdict(list)
    archive = []
    for row in records:
        if not row["level"]:
            archive.append(row)
        elif row["level"] > 1:
            children[row["index"].rsplit(".", 1)[0]].append(row)

    def node(row):
        path = row["path"]
        descendants = children[row["index"]]
        title = row["label"]
        images, placeholders = page_images(ROOT, path)
        status = ' data-photo-layout=""' if any("requirement" in image for image in images) else ""
        info = '<p class="media-summary">' + escape(image_summary(images, placeholders)) + '</p>'
        info += image_details(images)
        branch = ""
        if descendants:
            secondary = ' id="sections"' if row["level"] == 1 else ''
            branch = (f'<details class="branch"{secondary} open><summary>Вложенные страницы · {len(descendants)}</summary>'
                      f'<ul class="tree">{"".join(node(child) for child in descendants)}</ul></details>')
        route = route_to(row)
        total = f'{len(incoming[path])} входящих · {len(outgoing[path])} исходящих'
        links = (f'<details class="routes"><summary>Переходы · {total}</summary>{route}'
                 + connections(incoming[path], "Откуда можно перейти")
                 + connections(outgoing[path], "Куда ведут ссылки") + '</details>')
        return (f'<li id="{escape(row["node"])}" class="node"><div class="node-info"{status}>'
                f'<span class="marker">{escape(row["marker"])}</span>'
                f'<h3><a href="{escape(path)}">{escape(title)}</a></h3>'
                f'<code>{escape(path)}</code>{info}{links}</div>{branch}</li>')

    root = next(row for row in records if row["level"] == 1)
    page_count = sum(row["level"] > 0 for row in records)
    head = re.sub(
        r'<p><strong>[^<]+</strong> · [^\n]+\n(?=<strong>★)',
        f'<p><strong>{page_count} страниц в дереве сайта.</strong> '
        'Карта сайта — отдельная служебная страница.\n',
        HEAD,
        count=1,
    )
    head = head.replace("Архив и карта", "Служебная страница")
    return head + f'''
<section id="main-page" aria-labelledby="tree-title">
  <h2 id="tree-title">Дерево страниц</h2>
  <p>Уровень 1 · 1 главная страница. Уровень 2 · 10 разделов. Уровень 3 · 28 вложенных страниц.</p>
  <div class="tools"><button type="button" data-branches="open">Развернуть ветви</button>
  <button type="button" data-branches="closed">Свернуть ветви</button></div>
  <ul class="tree root">{node(root)}</ul>
</section>
<section id="archive">
  <h2>Служебная страница</h2>
  <ul class="tree root">{"".join(node(row) for row in archive)}</ul>
</section>
<script>
  document.querySelectorAll("[data-branches]").forEach(button => {{
    button.addEventListener("click", () => {{
      document.querySelectorAll(".branch").forEach(branch => {{
        branch.open = branch.id === "sections" || button.dataset.branches === "open";
      }});
    }});
  }});
  function showNode() {{
    const node = document.getElementById(location.hash.slice(1));
    if (!node?.classList.contains("node")) return;
    for (let detail = node.closest("details"); detail; detail = detail.parentElement.closest("details")) {{
      detail.open = true;
    }}
    node.scrollIntoView({{ block: "nearest" }});
  }}
  addEventListener("hashchange", showNode);
  showNode();
</script>
</main></body></html>
'''.replace(
        "28 вложенных страниц",
        f'{sum(row["level"] == 3 for row in records)} вложенных страниц',
    ).replace("#bin-15, ", "")


HEAD = '''<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Полная карта локального сайта BINELI</title>
<style>
  * { box-sizing: border-box }
  body { margin: 0; background: #f5f1e9; color: #233832; font: 16px/1.5 system-ui, sans-serif }
  main { width: min(calc(100% - 28px), 1080px); margin: 32px auto 64px }
  h1, h2, h3 { line-height: 1.22 }
  h1 { font-size: clamp(2rem, 5vw, 3.2rem); margin: 14px 0 }
  h2 { margin-top: 34px }
  h3 { font-size: 1rem; margin: 4px 0 }
  a { color: #24584a; text-underline-offset: .2em }
  :focus-visible { outline: 3px solid #955329; outline-offset: 3px }
  code { color: #445c54; overflow-wrap: anywhere; font-size: .85em }
  .tree { list-style: none; padding: 0; margin: 8px 0 0 }
  .tree .tree { margin-inline-start: .55rem; padding-inline-start: 1rem; border-inline-start: 1px solid #8a9a90 }
  .node { position: relative; min-width: 0; margin: 0 0 .6rem; scroll-margin-top: 8px }
  .tree .tree > .node::before { content: ""; position: absolute; width: 1rem; inset-inline-start: -1rem; top: 22px; border-top: 1px solid #8a9a90 }
  .node-info { background: #fffdf8; border: 1px solid #d9d7ce; border-radius: 10px; padding: 10px 13px; overflow-wrap: anywhere }
  :is(#bin-09, #bin-10, #bin-11, #bin-15, #bin-16, #bin-17, #bin-18, #bin-19, #bin-20, #bin-21, #bin-22, #bin-23, #bin-40) > .node-info { background: #d9eeff; border-color: #8fb7d0 }
  .map-edit-legend span { display: inline-block; width: 1rem; height: 1rem; margin-inline-end: .4em; vertical-align: -.12em; background: #d9eeff; border: 1px solid #8fb7d0; border-radius: 3px }
  #bin-09 > .node-info[data-photo-layout] { background: #fffdf8; border-color: #d9d7ce }
  .media-summary { margin: .4rem 0; color: #344f46; font-size: .85rem }
  .media-details { margin: .25rem 0; font-size: .84rem }
  .media-details li + li { margin-top: .25rem }
  .node:target > .node-info { outline: 2px solid #557865 }
  .marker { color: #344f46; font-weight: 650; font-size: .82rem }
  .node-info > code { display: block }
  summary { cursor: pointer; color: #254c3f; padding: .25rem 0 }
  .branch > summary { margin-inline-start: .55rem; font-size: .9rem; font-weight: 650 }
  .routes { margin-top: .35rem; font-size: .87rem }
  .routes p { padding-inline-start: .5rem; margin: .35rem 0 }
  .direction > ul { list-style: none; margin: .25rem 0 .65rem; padding: 0 .6rem }
  .direction > ul > li { border-top: 1px solid #d9d7ce; padding: .4rem 0 }
  .direction li ul { margin: .25rem 0; padding-inline-start: 1.15rem }
  nav, .tools { display: flex; flex-wrap: wrap; gap: 8px 14px }
  button { cursor: pointer; font: inherit; color: #254c3f; background: #fffdf8; border: 1px solid #8a9a90; border-radius: 99px; padding: .4rem .85rem }
  @media (max-width: 520px) {
    .tree .tree { margin-inline-start: .3rem; padding-inline-start: .6rem }
    .tree .tree > .node::before { width: .6rem; inset-inline-start: -.6rem }
    .node-info { padding: 8px 9px }
  }
</style>
</head>
<body><main>
<a href="index.html">На главную BINELI</a>
<h1>Карта сайта BINELI</h1>
<p><strong>41 путь учтён в истории проекта</strong> · 39 страниц в действующей карте v2, одна удалённая и одна историческая. Карта сайта — отдельная служебная страница.
<strong>★ № 01★</strong> — страница из карты v2. Путь указан относительно папки <code>bineli-mockup</code>.</p>
<p>Дерево показывает вложенность разделов. В «Переходах» указаны реальные межстраничные ссылки текущего макета, включая пункты меню, футер и ссылки в содержимом.</p>
<details>
<summary>Об инвентаризации</summary>
<p>Проверены 190 ZIP-архивов, 24 рабочих копий и текущая папка. Повторные версии одного пути учтены в одной записи.</p>
<p>Русскоязычная главная — <a href="index.html"><code>index.html</code></a>. В <code>ru/</code> восемь тематических страниц. Отдельного <code>ru/index.html</code> в проверенных версиях нет.
<a href="documents.html">«Документы»</a> и <a href="ru/dokumenty-dlya-braka/index.html">«Документы для регистрации брака в Грузии»</a> открываются по разным адресам.</p>
</details>
<p class="map-edit-legend"><span aria-hidden="true"></span>Голубая заливка — страницы без адресных правок</p>
<p class="media-summary">Учтены изображения в основном содержимом. Для макетов «Для замены» означает размер будущего фото, а viewBox у SVG показывает размер векторного холста. Пустые места под фото указаны отдельно.</p>
<nav aria-label="Разделы карты"><a href="#main-page">Дерево страниц</a><a href="#archive">Архив и карта</a></nav>
'''


if __name__ == "__main__":
    records = json.loads(INVENTORY.read_text(encoding="utf-8"))
    (ROOT / "sitemap.html").write_text(render(records), encoding="utf-8")



