"""공고 한 건 읽기: 어댑터/일반 규칙 본문, 첨부 글자, 양식 제외, 실패 처리 (네트워크 없음)."""

import io
import unittest
import zipfile

from didimdol_ai.collector.http import RobotsDisallowed
from didimdol_ai.collector.read_posting import read_posting


def _docx(text: str) -> bytes:
    buf = io.BytesIO()
    with zipfile.ZipFile(buf, "w") as z:
        z.writestr("word/document.xml",
                   '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>'
                   f'<w:p><w:r><w:t>{text}</w:t></w:r></w:p></w:body></w:document>')
    return buf.getvalue()


class FakeFetcher:
    def __init__(self, html: str, files: dict[str, bytes], blocked=()):
        self.html, self.files, self.blocked, self.downloaded = html, files, set(blocked), []

    def get_text(self, url):
        return self.html

    def download(self, url, dest):
        if url in self.blocked:
            raise RobotsDisallowed(url)
        self.downloaded.append(url)
        with open(dest, "wb") as f:
            f.write(self.files[url])
        return ""


GENERIC = """<html><body><nav>메뉴 석·박사과정 학생모집</nav>
<div class="board-view"><h3>2026년 계약직 채용</h3><p>지원자격: 학사 이상 학위 소지자</p></div>
<div class="side">짧은 글</div>
<a href="/fileDown.do?id=1">채용공고문.docx</a>
<a href="/fileDown.do?id=2">입사지원서 양식.hwp</a>
<a href="/fileDown.do?id=3">안내.png</a>
<footer>주소 전화</footer></body></html>"""


class ReadPostingTest(unittest.TestCase):
    def test_generic_page_reads_body_and_attachment_text_and_skips_forms(self):
        f = FakeFetcher(GENERIC, {"https://inst.example/fileDown.do?id=1": _docx("전형 일정과 근무 조건")})
        out = read_posting("https://inst.example/view.do?id=9", "nosuch", fetcher=f).to_dict()
        self.assertEqual(out["adapter"], "generic")
        self.assertIn("학사 이상 학위 소지자", out["body"])
        self.assertNotIn("석·박사과정", out["body"], "메뉴 글자는 본문에 넣지 않는다")
        by_name = {a["name"]: a for a in out["attachments"]}
        self.assertEqual(by_name["채용공고문.docx"]["status"], "ok")
        self.assertIn("전형 일정과 근무 조건", by_name["채용공고문.docx"]["text"])
        self.assertEqual(by_name["입사지원서 양식.hwp"]["status"], "skipped_form")
        self.assertEqual(by_name["안내.png"]["status"], "unsupported")
        self.assertEqual(f.downloaded, ["https://inst.example/fileDown.do?id=1"], "양식·지원 안 하는 형식은 받지 않는다")

    def test_body_keeps_paragraph_breaks(self):
        f = FakeFetcher(GENERIC, {"https://inst.example/fileDown.do?id=1": _docx("x")})
        body = read_posting("https://inst.example/view.do?id=9", None, fetcher=f).body
        self.assertIn("2026년 계약직 채용\n", body)
        self.assertIn("지원자격: 학사 이상 학위 소지자", body.splitlines())

    def test_robots_blocked_attachment_is_reported_not_fatal(self):
        f = FakeFetcher(GENERIC, {}, blocked={"https://inst.example/fileDown.do?id=1"})
        out = read_posting("https://inst.example/view.do?id=9", None, fetcher=f).to_dict()
        self.assertEqual({a["name"]: a["status"] for a in out["attachments"]}["채용공고문.docx"], "robots")
        self.assertIn("학사 이상", out["body"])
