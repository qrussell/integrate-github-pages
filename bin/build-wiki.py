#!/usr/bin/env python3
"""Build the GitHub wiki from the Markdown docs in this repository.

The docs in docs/ (and CHANGELOG.md) are the only copy anyone edits. This
script turns them into wiki pages, and .github/workflows/wiki.yml pushes the
result to the GitHub wiki on every push to main, so the wiki never drifts.

    bin/build-wiki.py OUT_DIR [--repo owner/name] [--ref SHA] [--link-ref main]

Each published file becomes a page named after it (docs/USER_GUIDE.md ->
User-Guide). Pages that exist only for the wiki live in docs/wiki/: Home.md
(the front page, with pictures) and Screenshots.md (the gallery). Write them
like any other doc, linking to ../USER_GUIDE.md and ../images/*.png, so they
also read correctly in the repository. Links are rewritten so they work in the wiki:

- links to another published file      -> that wiki page (anchors kept)
- images (Markdown or <img>)           -> raw.githubusercontent.com at --ref,
                                          so screenshots show without copying
- links to any other file or folder    -> github.com/<repo>/blob|tree/<link-ref>/...
- web links, mailto: and #anchors      -> unchanged

It also writes _Sidebar.md and _Footer.md, and a plain Home.md if
docs/wiki/Home.md is missing. Text inside code blocks
and inline code is left alone. Python 3 standard library only.
"""

import argparse
import os
import posixpath
import re
import sys

# Published files, in sidebar order: (repository path, wiki page name).
# Any other top-level docs/*.md is published too, after these.
PAGES = [
    ("docs/wiki/Home.md", "Home"),
    ("docs/USER_GUIDE.md", "User-Guide"),
    ("docs/wiki/Screenshots.md", "Screenshots"),
    ("CHANGELOG.md", "Changelog"),
    ("docs/WEBSITE.md", "Website-Setup"),
    ("docs/RELEASING.md", "Releasing"),
]
# Sidebar sections: pages listed under "For maintainers" instead of the docs.
MAINTAINER_PAGES = ("docs/WEBSITE.md", "docs/RELEASING.md")
WEBSITE = "https://ghpages.cielocloud.org/"

IMAGE_EXT = (".png", ".jpg", ".jpeg", ".gif", ".svg", ".webp", ".avif")

FENCE = re.compile(r"^\s{0,3}(`{3,}|~{3,})")
# [text](target) and ![alt](target), with an optional "title".
MD_LINK = re.compile(r"(!?)\[((?:[^\[\]]|\[[^\]]*\])*)\]\(\s*(<[^>]*>|[^)\s]+)(\s+\"[^\"]*\")?\s*\)")
# [id]: target   (reference-style definitions)
REF_DEF = re.compile(r"^(\s{0,3}\[[^\]]+\]:\s*)(<[^>]*>|\S+)(.*)$")
# src="..." / href="..." in inline HTML
HTML_ATTR = re.compile(r"(<(?:img|a|source)\b[^>]*?\b)(src|href|srcset)=([\"'])([^\"']*)\3", re.I)
INLINE_CODE = re.compile(r"(`+)(?:(?!\1).)+?\1")


def page_name(path):
    for p, name in PAGES:
        if p == path:
            return name
    stem = posixpath.splitext(posixpath.basename(path))[0]
    return "-".join(w.capitalize() for w in re.split(r"[_\-\s]+", stem) if w)


def published_files(root):
    files = [p for p, _ in PAGES if os.path.isfile(os.path.join(root, p))]
    for folder in ("docs", "docs/wiki"):
        full = os.path.join(root, folder)
        if not os.path.isdir(full):
            continue
        for f in sorted(os.listdir(full)):
            p = folder + "/" + f
            if f.lower().endswith(".md") and p not in files and os.path.isfile(os.path.join(root, p)):
                files.append(p)
    return files


class Rewriter:
    def __init__(self, root, repo, ref, link_ref, pages):
        self.root = root
        self.repo = repo
        self.ref = ref
        self.link_ref = link_ref
        self.pages = pages  # repo path -> page name

    def target(self, src_path, url, image):
        bracketed = url.startswith("<") and url.endswith(">")
        if bracketed:
            url = url[1:-1]
        if not url or url.startswith("#") or re.match(r"^[a-zA-Z][a-zA-Z0-9+.-]*:", url) or url.startswith("//"):
            return None
        path, sep, anchor = url.partition("#")
        path, qsep, query = path.partition("?")
        base = posixpath.dirname(src_path)
        resolved = posixpath.normpath(posixpath.join(base, path)) if not path.startswith("/") else path.lstrip("/")
        if resolved.startswith(".."):
            return None  # points outside the repository; leave it
        suffix = ("#" + anchor) if sep else ""
        if resolved in self.pages and not image:
            return self.pages[resolved] + suffix
        if image or resolved.lower().endswith(IMAGE_EXT):
            return "https://raw.githubusercontent.com/%s/%s/%s" % (self.repo, self.ref, resolved)
        kind = "tree" if os.path.isdir(os.path.join(self.root, resolved)) or resolved == "." else "blob"
        if resolved == ".":
            return "https://github.com/%s%s" % (self.repo, suffix)
        return "https://github.com/%s/%s/%s/%s%s" % (self.repo, kind, self.link_ref, resolved, suffix)

    def line(self, src_path, text):
        # Protect inline code spans.
        spans = []

        def keep(m):
            spans.append(m.group(0))
            return "\x00%d\x00" % (len(spans) - 1)

        text = INLINE_CODE.sub(keep, text)

        def md(m):
            bang, label, url, title = m.group(1), m.group(2), m.group(3), m.group(4) or ""
            # Images inside link text, e.g. [![alt](img)](link)
            label = MD_LINK.sub(md, label)
            new = self.target(src_path, url, bool(bang))
            return "%s[%s](%s%s)" % (bang, label, new if new is not None else url, title)

        text = MD_LINK.sub(md, text)

        m = REF_DEF.match(text)
        if m:
            new = self.target(src_path, m.group(2), m.group(2).lower().endswith(IMAGE_EXT))
            if new is not None:
                text = m.group(1) + new + m.group(3)

        def html(m):
            attr, url = m.group(2).lower(), m.group(4)
            if attr == "srcset":
                parts = []
                for item in url.split(","):
                    bits = item.strip().split(None, 1)
                    if bits:
                        new = self.target(src_path, bits[0], True)
                        parts.append(" ".join([new or bits[0]] + bits[1:]))
                return "%s%s=%s%s%s" % (m.group(1), m.group(2), m.group(3), ", ".join(parts), m.group(3))
            new = self.target(src_path, url, attr == "src")
            return "%s%s=%s%s%s" % (m.group(1), m.group(2), m.group(3), new if new is not None else url, m.group(3))

        text = HTML_ATTR.sub(html, text)
        return re.sub(r"\x00(\d+)\x00", lambda m: spans[int(m.group(1))], text)

    def file(self, src_path):
        with open(os.path.join(self.root, src_path), encoding="utf-8") as fh:
            lines = fh.read().split("\n")
        out, fence = [], None
        for ln in lines:
            m = FENCE.match(ln)
            if fence:
                out.append(ln)
                if m and m.group(1)[0] == fence[0] and len(m.group(1)) >= len(fence):
                    fence = None
                continue
            if m:
                fence = m.group(1)
                out.append(ln)
                continue
            out.append(self.line(src_path, ln))
        return "\n".join(out)


def title_of(root, path):
    with open(os.path.join(root, path), encoding="utf-8") as fh:
        for ln in fh:
            if ln.startswith("# "):
                return ln[2:].strip()
    return page_name(path).replace("-", " ")


def main():
    ap = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    ap.add_argument("out")
    ap.add_argument("--root", default=os.path.normpath(os.path.join(os.path.dirname(os.path.abspath(__file__)), "..")))
    ap.add_argument("--repo", default=os.environ.get("GITHUB_REPOSITORY", "qrussell/integrate-github-pages"))
    ap.add_argument("--ref", default=os.environ.get("GITHUB_SHA", "main"), help="commit for image links")
    ap.add_argument("--link-ref", default="main", help="branch for links to other files")
    a = ap.parse_args()

    files = published_files(a.root)
    if not files:
        sys.exit("No docs found under %s" % a.root)
    pages = {p: page_name(p) for p in files}
    rw = Rewriter(a.root, a.repo, a.ref, a.link_ref, pages)
    os.makedirs(a.out, exist_ok=True)

    for p in files:
        with open(os.path.join(a.out, pages[p] + ".md"), "w", encoding="utf-8") as fh:
            fh.write(rw.file(p).rstrip("\n") + "\n")

    repo_url = "https://github.com/" + a.repo
    if "Home" not in pages.values():
        write_home(a, files, pages, repo_url)

    docs = [p for p in files if pages[p] != "Home" and p not in MAINTAINER_PAGES]
    maint = [p for p in files if p in MAINTAINER_PAGES]
    label = lambda p: pages[p].replace("-", " ")
    sidebar = ["**[🏠 Home](Home)**", "", "**[🌐 Website](%s)**" % WEBSITE, ""]
    sidebar += ["- [%s](%s)" % (label(p), pages[p]) for p in docs]
    if maint:
        sidebar += ["", "**For maintainers**", ""] + ["- [%s](%s)" % (label(p), pages[p]) for p in maint]
    sidebar += [
        "",
        "[⬇️ Download](%s/releases/latest) · [Repository](%s) · [Issues](%s/issues)" % (repo_url, repo_url, repo_url),
    ]
    with open(os.path.join(a.out, "_Sidebar.md"), "w", encoding="utf-8") as fh:
        fh.write("\n".join(sidebar) + "\n")

    footer = (
        "This wiki is generated from the repository's [docs](%s/tree/%s/docs) at commit `%s`. "
        "Edits made here are overwritten on the next update: change the files in the repository instead."
        % (repo_url, a.link_ref, a.ref[:7])
    )
    with open(os.path.join(a.out, "_Footer.md"), "w", encoding="utf-8") as fh:
        fh.write(footer + "\n")

    names = [pages[p] for p in files] + ([] if "Home" in pages.values() else ["Home"])
    print("Wrote %d pages to %s: %s" % (len(names), a.out, ", ".join(names)))


def write_home(a, files, pages, repo_url):
    """A plain Home page, used only when docs/wiki/Home.md is missing."""
    listing = "\n".join("- [%s](%s)" % (title_of(a.root, p), pages[p]) for p in files)
    home = [
        "# Integrate GitHub Pages wiki",
        "",
        "Embed GitHub Pages, or any website, seamlessly in WordPress.",
        "",
        listing,
        "",
        "Website: " + WEBSITE + " · Code and downloads: [%s](%s) · [Latest release](%s/releases/latest)"
        % (a.repo, repo_url, repo_url),
    ]
    with open(os.path.join(a.out, "Home.md"), "w", encoding="utf-8") as fh:
        fh.write("\n".join(home) + "\n")


if __name__ == "__main__":
    main()
