"""Apply approved metadata and related-reading blocks after the main build."""

import json
import re
from html import escape
from pathlib import Path
from posixpath import dirname, relpath
from urllib.parse import urlsplit, urlunsplit

TITLE = re.compile(r"(<title>).*?(</title>)", re.S)
DESCRIPTION = re.compile(r'(<meta name="description" content=")[^"]*(">)')
BLOCK = re.compile(r'\n<section class="section section-paper" data-seo-related>.*?</section>\n', re.S)


def relative_url(page, target):
    url = urlsplit(target)
    path = relpath(url.path, dirname(page) or ".")
    return urlunsplit(("", "", path, url.query, url.fragment))


def transform(page, source, plan):
    title = plan["title"]
    if title is not None:
        source, count = TITLE.subn(lambda m: m[1] + escape(title) + m[2], source)
        if count != 1:
            raise ValueError(f"{page}: expected a single title")
    description = plan["description"]
    if description is not None:
        source, count = DESCRIPTION.subn(lambda m: m[1] + escape(description) + m[2], source)
        if count != 1:
            raise ValueError(f"{page}: expected a single meta description")
    source = BLOCK.sub("", source)
    if not plan["links"]:
        return source

    cards = "\n".join(
        f'      <a href="{escape(relative_url(page, link["target"]))}"><b>{escape(link["anchor"])}</b>'
        f'<span>{escape(link["description"])}</span></a>'
        for link in plan["links"]
    )
    block = (
        '\n<section class="section section-paper" data-seo-related>\n'
        '  <div class="shell">\n'
        f'    <div class="section-heading"><h2>{escape(plan["heading"])}</h2><p>{escape(plan["intro"])}</p></div>\n'
        '    <div class="related-grid">\n'
        f'{cards}\n'
        '    </div>\n'
        '  </div>\n'
        '</section>\n'
    )
    if source.count("</main>") != 1 or not re.search(r"</main>\s*<footer\b", source):
        raise ValueError(f"{page}: cannot locate the end of main content before the footer")
    return source.replace("</main>", block + "</main>", 1)


def apply_seo(root: Path):
    data = json.loads((root / "seo-pages.json").read_text(encoding="utf-8"))
    for page, plan in data.items():
        target = root / page
        # Preserve the line endings of the existing document.
        with target.open(encoding="utf-8", newline="") as file:
            original = file.read()
        updated = transform(page, original, plan)
        if updated != original:
            with target.open("w", encoding="utf-8", newline="") as file:
                file.write(updated)
