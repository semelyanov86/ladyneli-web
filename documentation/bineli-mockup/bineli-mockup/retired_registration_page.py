"""Retire the standalone registration package and route visitors to services and prices."""

import posixpath
import re
from urllib.parse import urlsplit


RETIRED_PATH = "packages/registration.html"
DESTINATION = "packages.html"
ANCHOR_START = re.compile(r'<a\b[^>]*\bhref="([^"]+)"[^>]*>')
OLD_ACTION = 'data-action-purpose="Открывает описание регистрации брака без торжества."'
NEW_ACTION = 'data-action-purpose="Открывает страницу «Услуги и цены»."'


def update_registration_links(page, source):
    folder = posixpath.dirname(page)

    def redirect(match):
        url = urlsplit(match[1])
        if url.scheme or url.netloc or posixpath.normpath(posixpath.join(folder, url.path)) != RETIRED_PATH:
            return match[0]
        new_href = posixpath.relpath(DESTINATION, folder or ".")
        return match[0].replace(f'href="{match[1]}"', f'href="{new_href}"', 1).replace(OLD_ACTION, NEW_ACTION)

    return ANCHOR_START.sub(redirect, source).replace(RETIRED_PATH, DESTINATION)


def remove_registration_page(root):
    (root / RETIRED_PATH).unlink(missing_ok=True)
    for path in root.rglob("*.html"):
        if path == root / "sitemap.html":
            continue
        data = path.read_bytes()
        updated = update_registration_links(path.relative_to(root).as_posix(), data.decode("utf-8")).encode("utf-8")
        if updated != data:
            path.write_bytes(updated)
