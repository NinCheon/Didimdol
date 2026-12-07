"""공고 한 건 읽기: 상세 페이지 본문 + 첨부 파일 글자.

G7(맞는자리 모듈)이 수집한 공고의 원문 주소를 받아, 공고 내용 전체를 글자로 돌려준다.
- 기관 어댑터가 있으면 그 어댑터의 본문·첨부 규칙을 쓰고, 없으면 일반 규칙(본문처럼 보이는 가장 긴 영역 + 파일 링크)으로 읽는다.
- robots.txt·요청 간격·파일 크기 제한은 수집기(Fetcher)와 같다.
- 지원서·동의서 같은 양식 파일은 내용이 없어 받지 않는다(runner.FORM_PATTERN).
"""

from __future__ import annotations

import os
import re
import tempfile
import threading
from dataclasses import dataclass, field
from urllib.parse import urljoin

import lxml.html

from .models import AttachmentLink, PostingRef
from .adapters import ADAPTERS
from .adapters.base import FILE_NAME, text_of
from .extract import SUPPORTED, ext_of, extract_text
from .http import Fetcher, RobotsDisallowed
from .runner import FORM_PATTERN

MAX_ATTACHMENTS = 8
MAX_TEXT_PER_FILE = 60_000
MAX_BODY = 40_000

# 본문 후보 영역 (class·id 에 이런 말이 들어간 요소 중 가장 긴 것)
_CONTENT_HINT = re.compile(r"(view|content|cont|article|board|bbs|detail|txt|text|post)", re.I)
# 파일 내려받기로 보이는 주소
_DOWNLOAD_HREF = re.compile(r"(download|filedown|file_down|fileDown|atchFile|attach|getFile|downFile|FileDown)", re.I)


@dataclass
class AttachmentText:
    name: str
    url: str
    ext: str
    text: str = ""
    status: str = "ok"  # ok · skipped_form · unsupported · too_large · failed · robots

    def to_dict(self) -> dict:
        return {"name": self.name, "url": self.url, "ext": self.ext, "status": self.status,
                "chars": len(self.text), "text": self.text}


@dataclass
class PostingContent:
    url: str
    body: str = ""
    attachments: list[AttachmentText] = field(default_factory=list)
    adapter: str = "generic"

    def to_dict(self) -> dict:
        return {"url": self.url, "adapter": self.adapter, "body": self.body,
                "attachments": [a.to_dict() for a in self.attachments]}


_fetcher: Fetcher | None = None
_lock = threading.Lock()


def shared_fetcher() -> Fetcher:
    """요청 간격·robots 기록을 요청 사이에 공유한다 (한 번에 한 건씩)."""
    global _fetcher
    if _fetcher is None:
        _fetcher = Fetcher()
    return _fetcher


_BLOCK = {"p", "div", "li", "tr", "h1", "h2", "h3", "h4", "h5", "h6", "table", "ul", "ol", "section", "article", "dd", "dt"}


def _structured_text(el) -> str:
    """요소의 글자를 문단·줄바꿈을 살려 뽑는다 (text_of 는 모든 공백을 한 칸으로 합친다)."""
    parts: list[str] = []

    def walk(node):
        tag = node.tag if isinstance(node.tag, str) else ""
        if tag in ("script", "style"):
            return
        if tag == "br":
            parts.append("\n")
        if tag in _BLOCK:
            parts.append("\n")
        if node.text and tag not in ("script", "style"):
            parts.append(node.text)
        for child in node:
            walk(child)
            if child.tail:
                parts.append(child.tail)
        if tag in ("td", "th"):
            parts.append(" ")
        if tag in _BLOCK:
            parts.append("\n")

    walk(el)
    lines = [re.sub(r"[ \t\u00a0]+", " ", line).strip() for line in "".join(parts).split("\n")]
    return re.sub(r"\n{2,}", "\n", "\n".join(lines)).strip()


def _restructure(html: str, flat_body: str) -> str:
    """어댑터가 돌려준 한 줄짜리 본문을, 같은 글자를 가진 요소에서 줄바꿈을 살려 다시 뽑는다."""
    if not flat_body:
        return flat_body
    doc = lxml.html.fromstring(html)
    for el in doc.iter():
        if isinstance(el.tag, str) and len(el.text_content()) >= len(flat_body) * 0.9 and text_of(el) == flat_body:
            return _structured_text(el)
    return flat_body


def _generic_detail(html: str, url: str) -> tuple[str, list[AttachmentLink]]:
    doc = lxml.html.fromstring(html)
    for bad in doc.xpath("//script|//style|//noscript|//header|//footer|//nav"):
        bad.drop_tree()
    candidates = [el for el in doc.xpath("//div|//section|//article|//td")
                  if _CONTENT_HINT.search((el.get("class") or "") + " " + (el.get("id") or ""))]
    body_el = max(candidates, key=lambda e: len(e.text_content()), default=None)
    target = body_el if body_el is not None else doc.find("body")
    body = _structured_text(target) if target is not None else ""
    links = [a for a in doc.xpath("//a[@href]")
             if FILE_NAME.search(text_of(a) + " " + (a.get("title") or "") + " " + (a.get("download") or ""))
             or _DOWNLOAD_HREF.search(a.get("href") or "")]
    seen: dict[str, AttachmentLink] = {}
    for a in links:
        href = a.get("href") or ""
        if href.startswith(("javascript:", "#", "mailto:")):
            continue
        full = urljoin(url, href)
        name = text_of(a)
        m = FILE_NAME.search(name + " " + (a.get("title") or "") + " " + (a.get("download") or ""))
        seen.setdefault(full, AttachmentLink(m.group(0).strip() if m else (name or full.rsplit("/", 1)[-1]), full))
    return body, list(seen.values())


def _detail(html: str, url: str, institute: str | None) -> tuple[str, list[AttachmentLink], str]:
    adapter_cls = ADAPTERS.get((institute or "").lower())
    if adapter_cls is not None:
        try:
            ref = PostingRef(institute=institute, external_id="", title="", url=url)
            body, links = adapter_cls().parse_detail(html, ref)
            if body or links:
                return _restructure(html, body), links, institute
        except Exception:  # 게시판 구조가 바뀌었으면 일반 규칙으로
            pass
    body, links = _generic_detail(html, url)
    return body, links, "generic"


def read_posting(url: str, institute: str | None = None, fetcher: Fetcher | None = None) -> PostingContent:
    """공고 상세 페이지와 첨부를 읽는다. 페이지를 받지 못하면 예외(RobotsDisallowed·requests 오류)가 난다."""
    with _lock:
        f = fetcher or shared_fetcher()
        html = f.get_text(url)
        body, links, used = _detail(html, url, institute)
        content = PostingContent(url=url, body=body.strip()[:MAX_BODY], adapter=used)
        for link in links[: MAX_ATTACHMENTS * 2]:
            if len(content.attachments) >= MAX_ATTACHMENTS:
                break
            name = link.name or link.url.rsplit("/", 1)[-1]
            item = AttachmentText(name=name, url=link.url, ext=ext_of(name))
            content.attachments.append(item)
            if FORM_PATTERN.search(name):
                item.status = "skipped_form"
                continue
            if item.ext and item.ext not in SUPPORTED:
                item.status = "unsupported"
                continue
            fd, tmp = tempfile.mkstemp(prefix="didimdol-read-")
            os.close(fd)
            try:
                disposition = f.download(link.url, tmp)
                if not item.ext:
                    m = FILE_NAME.search(disposition or "")
                    if m:
                        item.name, item.ext = m.group(0).strip(), ext_of(m.group(0))
                if item.ext not in SUPPORTED:
                    item.status = "unsupported"
                    continue
                with open(tmp, "rb") as fh:
                    item.text = extract_text(item.name, fh.read())[:MAX_TEXT_PER_FILE]
                if not item.text.strip():
                    item.status = "no_text"
            except RobotsDisallowed:
                item.status = "robots"
            except ValueError:
                item.status = "too_large"
            except Exception:
                item.status = "failed"
            finally:
                try:
                    os.unlink(tmp)
                except OSError:
                    pass
        return content
