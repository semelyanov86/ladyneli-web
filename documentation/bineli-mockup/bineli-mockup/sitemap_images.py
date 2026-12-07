"""Describe the images used in a built BINELI page."""

from collections import Counter
from functools import cache
from html import escape
from html.parser import HTMLParser
from pathlib import Path
import posixpath
import re
from urllib.parse import unquote, urlsplit
from xml.etree import ElementTree


def jpeg_size(data):
    position = 2
    while position + 3 < len(data):
        if data[position] != 0xff:
            break
        while position < len(data) and data[position] == 0xff:
            position += 1
        marker = data[position]
        position += 1
        if marker in (0xd9, 0xda):
            break
        if marker == 0x01 or 0xd0 <= marker <= 0xd7:
            continue
        length = int.from_bytes(data[position:position + 2], "big")
        if 0xc0 <= marker <= 0xcf and marker not in (0xc4, 0xc8, 0xcc):
            height = int.from_bytes(data[position + 3:position + 5], "big")
            width = int.from_bytes(data[position + 5:position + 7], "big")
            return width, height
        if length < 2:
            break
        position += length
    raise ValueError("Missing JPEG frame dimensions")


@cache
def image_dimensions(file):
    data = file.read_bytes()
    if data.startswith(b"\x89PNG\r\n\x1a\n"):
        return int.from_bytes(data[16:20], "big"), int.from_bytes(data[20:24], "big")
    if data.startswith(b"\xff\xd8"):
        return jpeg_size(data)
    if file.suffix.lower() == ".svg":
        svg = ElementTree.fromstring(data)
        return tuple(float(value) for value in re.split(r"[,\s]+", svg.attrib["viewBox"].strip())[2:])
    raise ValueError(f"Unsupported image: {file.name}")


def size_text(dimensions):
    width, height = dimensions
    return f"{width:g} × {height:g}"


class PageImages(HTMLParser):
    def __init__(self):
        super().__init__(convert_charrefs=True)
        self.main = False
        self.figure = None
        self.label = None
        self.entries = []
        self.covers = 0

    def handle_starttag(self, tag, pairs):
        attrs = dict(pairs)
        if tag == "main":
            self.main = True
        if not self.main:
            return
        classes = attrs.get("class", "").split()
        if tag == "figure":
            self.figure = None
            if "mock-photo" in classes:
                ratio = re.search(r"--photo-ratio:\s*(\d+)\s*/\s*(\d+)", attrs.get("style", ""))
                if ratio:
                    self.figure = {"requirement": tuple(map(int, ratio.groups()))}
            elif "blog-article-cover" in classes:
                self.covers += 1
        if tag == "img" and attrs.get("src"):
            entry = self.figure if self.figure is not None else {}
            entry.update(ref=attrs["src"], label=attrs.get("alt", ""))
            self.entries.append(entry)
        if tag == "span" and "mock-photo-label" in classes and self.figure is not None:
            self.label = self.figure
            self.label["label"] = ""

    def handle_data(self, text):
        if self.label is not None:
            self.label["label"] += text

    def handle_endtag(self, tag):
        if tag == "span":
            self.label = None
        elif tag == "figure":
            self.figure = None
        elif tag == "main":
            self.main = False


def page_images(root, page):
    if page == "sitemap.html":
        return [], 0
    source = (root / page).read_text(encoding="utf-8")
    parser = PageImages()
    parser.feed(source)
    entries = []
    for entry in parser.entries:
        url = urlsplit(entry.pop("ref"))
        if url.scheme or url.netloc:
            continue
        relative = posixpath.normpath(posixpath.join(posixpath.dirname(page), unquote(url.path)))
        file = root / relative
        if not file.is_file():
            continue
        unit = "viewBox" if file.suffix.lower() == ".svg" else "px"
        entries.append({**entry, "name": file.name, "size": image_dimensions(file), "unit": unit, "count": 1})
    atlas = root / "assets" / "images" / "blog-category-atlas.png"
    css = root / "assets" / "css" / "styles.css"
    if parser.covers and atlas.is_file() and atlas.name in css.read_text(encoding="utf-8"):
        width, height = image_dimensions(atlas)
        entries.append({"label": "Обложки карточек", "name": atlas.name, "size": (width // 2, height // 3),
                        "atlas": (width, height), "unit": "px", "count": parser.covers})
    containers = re.findall(r'<div class="article-photo-placeholders">(.*?)</div>', source, re.S)
    placeholders = sum(container.count("<figure>") for container in containers)
    return entries, placeholders


def image_summary(entries, placeholders):
    groups = Counter((entry["size"], entry["unit"]) for entry in entries for _ in range(entry["count"]))
    native = ", ".join(f"{size_text(size)} {unit}" + (f" ({count} шт.)" if count > 1 else "")
                       for (size, unit), count in groups.items())
    formats = Counter(entry["requirement"] for entry in entries if "requirement" in entry)
    requested = ", ".join(f"{size_text(size)} px" + (f" ({count} шт.)" if count > 1 else "")
                          for size, count in formats.items())
    fragments = [f"Изображений: {sum(entry['count'] for entry in entries)}"]
    if native:
        fragments.append(f"Исходники: {native}")
    if requested:
        fragments.append(f"Для замены: {requested}")
    if placeholders:
        fragments.append(f"Пустых мест под фото: {placeholders} (3:2)")
    return " · ".join(fragments)


def image_details(entries):
    if not entries:
        return ""
    items = []
    for entry in entries:
        filename = entry["name"]
        label = entry["label"] or filename
        line = f'{escape(label)} · <code>{escape(filename)}</code> · {size_text(entry["size"])} {entry["unit"]}'
        if entry["count"] > 1:
            line += f" × {entry['count']} шт."
        if "atlas" in entry:
            line += f" на обложку, полный атлас {size_text(entry['atlas'])} px"
        if "requirement" in entry:
            line += f" · для замены {size_text(entry['requirement'])} px"
        items.append(f"<li>{line}</li>")
    return '<details class="media-details"><summary>Изображения по файлам</summary><ul>' + "".join(items) + "</ul></details>"
