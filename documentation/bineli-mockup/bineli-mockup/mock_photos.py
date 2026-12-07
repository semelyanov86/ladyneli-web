"""Render labelled photo mockups in the selected BINELI page layouts."""

from html import escape
import json
import posixpath
import re

from service_catalog import CITY_PHOTOS


PLACEHOLDERS = re.compile(r'<div class="article-photo-placeholders">.*?</div>', re.S)
HERO_IMAGE = re.compile(r'<div class="hero-art"><img [^>]*>.*?</div>', re.S)


def figure(page, item, *, eager=False):
    folder = posixpath.dirname(page) or "."
    source = posixpath.relpath("assets/images/" + item["image"], folder)
    width, height = item["size"]
    accessibility = "fetchpriority=\"high\"" if eager else 'loading="lazy"'
    tile = item.get("tile")
    crop = f'data-tile="{escape(tile)}"' if tile else ""
    label = escape(item["label"])
    credits = ""
    if city := item.get("city"):
        _, author, link, license_name, license_url = CITY_PHOTOS[city]
        credits = (
            f'<span class="mock-photo-credit"><a href="{escape(link)}">{escape(author)}</a> · '
            f'<a href="{escape(license_url)}">{escape(license_name)}</a> · кадрирование</span>'
        )
    return (
        f'<figure class="mock-photo" {crop} style="--photo-ratio:{width}/{height}">'
        '<div class="mock-photo-frame">'
        f'<img src="{escape(source)}" alt="" {accessibility} decoding="async">'
        '</div><figcaption class="mock-photo-caption">'
        f'<span class="mock-photo-label">Макет · {label}</span>'
        f'<strong class="mock-photo-size">{width} × {height} px</strong>{credits}</figcaption></figure>'
    )


def add_near_heading(source, page, item):
    heading = item.get("heading")
    card = item.get("card")
    if card:
        prefix = rf'<article\b[^>]*\bid="{re.escape(card)}"[^>]*>(?:(?!</article>).)*?'
        pattern = prefix + r"<h3\b[^>]*>.*?</h3>"
    else:
        pattern = rf"<h3\b[^>]*>{re.escape(heading)}</h3>"
    def insert(hit):
        photo = figure(page, item)
        if page in {"packages.html", "services.html"}:
            start = hit[0].index("<h3")
            return hit[0][:start] + photo + hit[0][start:]
        return hit[0] + photo

    return re.sub(pattern, insert, source, count=1, flags=re.S)


def update_photo_layout(source, layout):
    page, items = layout["page"], layout["photos"]
    mode = layout["mode"]
    if mode == "hero":
        illustration = figure(page, items[0], eager=True)
        updated = HERO_IMAGE.sub(lambda _: f'<div class="hero-art">{illustration}</div>', source, count=1)
    elif mode == "gallery":
        images = "".join(figure(page, item) for item in items)
        gallery = f'<div class="mock-photo-gallery" data-count="{len(items)}">{images}</div>'
        if PLACEHOLDERS.search(source):
            updated = PLACEHOLDERS.sub(lambda _: gallery, source, count=1)
        else:
            marker = '<div id="draft-text">'
            updated = source.replace(marker, marker + gallery, 1)
    else:
        updated = source
        for item in items:
            updated = add_near_heading(updated, page, item)
    if updated == source:
        return source
    css = posixpath.relpath("assets/css/mock-photos.css", posixpath.dirname(page) or ".")
    return updated.replace("</head>", f'<link rel="stylesheet" href="{escape(css)}"></head>', 1)


def apply_photo_layouts(root):
    assets = root / "assets" / "images"
    for path in sorted((root / "photo-layouts").glob("*.json")):
        layout = json.loads(path.read_text(encoding="utf-8"))
        for item in layout["photos"]:
            if not (assets / item["image"]).is_file():
                item.pop("city", None)
                if (assets / "blog-category-atlas.png").is_file():
                    item.update(image="blog-category-atlas.png", tile="mountains")
                else:
                    item.pop("tile", None)
                    item["image"] = (
                        "b13-wedding-ceremony.png" if (assets / "b13-wedding-ceremony.png").is_file()
                        else "hero.svg"
                    )
        page = root / layout["page"]
        if page.is_file():
            original = page.read_bytes()
            updated = update_photo_layout(original.decode("utf-8"), layout).encode("utf-8")
            if original != updated:
                page.write_bytes(updated)
