"""Publish useful content from retired service pages on the relevant remaining pages."""

from html import escape, unescape
import json
import posixpath
import re
from urllib.parse import urlsplit


ANCHOR = re.compile(r'<a\b[^>]*\bhref="([^"]+)"[^>]*>')


def retirement_specs(root):
    return [json.loads(path.read_text(encoding="utf-8"))
            for path in sorted((root / "page-retirements").glob("*.json"))]


def relative_link(page, target):
    path, separator, fragment = target.partition("#")
    if path == page and separator:
        return separator + fragment
    return posixpath.relpath(path, posixpath.dirname(page) or ".") + separator + fragment


def redirect_links(page, source, specs):
    targets = {spec["path"]: spec["target"] for spec in specs}

    def redirect(match):
        href = unescape(match[1])
        url = urlsplit(href)
        if url.scheme or url.netloc or not url.path:
            return match[0]
        path = posixpath.normpath(posixpath.join(posixpath.dirname(page), url.path))
        if path not in targets:
            return match[0]
        new_href = escape(relative_link(page, targets[path]), quote=True)
        return match[0].replace(f'href="{match[1]}"', f'href="{new_href}"', 1)

    source = ANCHOR.sub(redirect, source)
    for old, destination in targets.items():
        source = source.replace(old, destination)
    return source


def render_sections(page, specs):
    from catalog_topics import TOPICS

    pieces = []
    for spec in specs:
        target, _, anchor = spec["target"].partition("#")
        if target != page:
            continue
        heading, intro, points, links = spec["heading"], spec.get("intro", ""), spec.get("points", []), spec["links"]
        if "topic" in spec:
            _, _, _, intro, points, topic_links = TOPICS[spec["topic"]]
            links = [*(link for link in topic_links if link[0] not in spec.get("skip_links", ())), *links]
        details = "".join(f"<p><strong>{escape(label)}</strong> {escape(copy)}</p>" for label, copy in points)
        choices = "".join(
            f'<li><a class="text-link" href="{escape(relative_link(page, path))}">{escape(label)}</a></li>'
            for path, label in links
        )
        formatted_details = f'<details><summary>Прочитать подробнее</summary>{details}</details>' if details else ""
        pieces.append(
            f'<section class="article-action-block" id="{escape(anchor)}"><h2>{escape(heading)}</h2>'
            f'<p>{escape(intro)}</p>{formatted_details}<ul>{choices}</ul></section>'
        )
    return '<div class="shell">' + "".join(pieces) + "</div>" if pieces else ""


def apply_retirements(root):
    specs = retirement_specs(root)
    for spec in specs:
        (root / spec["path"]).unlink(missing_ok=True)
    for path in root.rglob("*.html"):
        page = path.relative_to(root).as_posix()
        if page == "sitemap.html":
            continue
        data = path.read_bytes()
        source = redirect_links(page, data.decode("utf-8"), specs)
        sections = render_sections(page, specs)
        if sections:
            related = source.find("<section", source.rfind("</article>", 0, source.find("</main>")))
            if page.startswith("blog/") and related >= 0 and "data-seo-related" in source[related:source.find(">", related)]:
                source = source[:related] + sections + source[related:]
            else:
                source = source.replace("</main>", sections + "</main>", 1)
        updated = source.encode("utf-8")
        if updated != data:
            path.write_bytes(updated)
