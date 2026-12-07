"""Remove the retired owner-review page from the built site."""

import re


REVIEW_LINK = re.compile(
    r'<a\b[^>]*\bhref="(?:\.\./)*review\.html(?:[?#][^"]*)?"[^>]*>.*?</a>'
    r'(?:<span class="control-badge"[^>]*>[BL]\d+</span>)?', re.S
)


def without_review_links(source):
    return REVIEW_LINK.sub("", source)


def remove_review_page(root):
    (root / "review.html").unlink(missing_ok=True)
    for page in root.rglob("*.html"):
        source = page.read_bytes()
        updated = without_review_links(source.decode("utf-8")).encode("utf-8")
        if source != updated:
            page.write_bytes(updated)
