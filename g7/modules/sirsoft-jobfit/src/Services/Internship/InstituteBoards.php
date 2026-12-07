<?php

namespace Modules\Sirsoft\Jobfit\Services\Internship;

/**
 * 정부출연연구기관별 채용 게시판 수집 설정
 *
 * - list: 채용 게시판 목록 주소 (첫 쪽만 읽는다 — 매일 수집하므로 최근 공고면 충분하다)
 * - link: 목록의 링크(href 또는 onclick)에서 공고 식별자를 꺼내는 정규식 (첫 캡처 = 식별자)
 * - view: 공고 상세 주소 템플릿 ({id} 치환)
 * - detail: 상세 페이지 본문을 읽어 접수 기간·지원 대상을 찾을지 (자바스크립트로만 그리는 채용 시스템은 false)
 *
 * 링크는 <a> 의 href·onclick 뿐 아니라 줄 전체에 걸린 onclick(예: <tr onclick="location.href='…'">)에서도 찾는다.
 *
 * 수집하지 않는 기관은 UNAVAILABLE 에 사유와 함께 둔다. 사이트 구조가 바뀌면 이 표만 고친다.
 */
class InstituteBoards
{
    /**
     * @var array<string, array<int, array{list: string, link: string, view: string, detail: bool}>>
     */
    public const BOARDS = [
        'kist' => [
            ['list' => 'https://kist.re.kr/ko/notice/employment-announcement.do', 'link' => '/[?&]mode=view&articleNo=(\d+)/', 'view' => 'https://kist.re.kr/ko/notice/employment-announcement.do?mode=view&articleNo={id}', 'detail' => true],
            ['list' => 'https://kist.re.kr/ko/notice/recruiting-students.do', 'link' => '/[?&]mode=view&articleNo=(\d+)/', 'view' => 'https://kist.re.kr/ko/notice/recruiting-students.do?mode=view&articleNo={id}', 'detail' => true],
        ],
        'nigt' => [
            ['list' => 'https://nigt.re.kr/gtck/recruit.do', 'link' => '/[?&]mode=view&articleNo=(\d+)/', 'view' => 'https://nigt.re.kr/gtck/recruit.do?mode=view&articleNo={id}', 'detail' => true],
        ],
        'kbsi' => [
            ['list' => 'https://www.kbsi.re.kr/board?menuId=MENU002051102000000&boardId=BOARD00086&siteId=SITE00002', 'link' => '/boardId=BOARD00086.*?titleId=([A-Za-z0-9]+)/', 'view' => 'https://www.kbsi.re.kr/board/view?menuId=MENU002051102000000&titleId={id}&boardId=BOARD00086', 'detail' => true],
        ],
        'kribb' => [
            ['list' => 'https://www.kribb.re.kr/kor/sub03/sub03_01_01.jsp', 'link' => '/sub03_01_01_view\.jsp\?b_idx=(\d+)/', 'view' => 'https://www.kribb.re.kr/kor/sub03/sub03_01_01_view.jsp?b_idx={id}', 'detail' => true],
        ],
        'kiom' => [
            ['list' => 'https://kiom.re.kr/board.es?mid=a10503020000&bid=0038', 'link' => '/bid=0038&act=view&list_no=(\d+)/', 'view' => 'https://kiom.re.kr/board.es?mid=a10503020000&bid=0038&act=view&list_no={id}', 'detail' => true],
        ],
        'kitech' => [
            ['list' => 'https://www.kitech.re.kr/communication/recruit', 'link' => '#recruit\.kitech\.re\.kr/announcement/detail/(\d+)#', 'view' => 'https://recruit.kitech.re.kr/announcement/detail/{id}', 'detail' => false],
        ],
        'etri' => [
            ['list' => 'https://www.etri.re.kr/kor/bbs/list.etri?b_board_id=ETRI39', 'link' => '/view\.etri.*?b_idx=(\d+)/', 'view' => 'https://www.etri.re.kr/kor/bbs/view.etri?b_board_id=ETRI39&b_idx={id}', 'detail' => true],
        ],
        'kict' => [
            ['list' => 'https://www.kict.re.kr/announcementRecruitWeb/getAnnouncementRecruitList.es?mid=a10513030000', 'link' => "/egov_recruit_detail\\(this\\.href,\\s*'(\\d+)'/", 'view' => 'https://www.kict.re.kr/announcementRecruitWeb/getAnnouncementRecruitView.es?mid=a10513030000&id={id}', 'detail' => true],
        ],
        'krri' => [
            ['list' => 'https://www.krri.re.kr/web/contents/krri030502.do', 'link' => '/fn_goView\(\D*(\d+)/', 'view' => 'https://www.krri.re.kr/web/contents/krri030502.do?id={id}&schM=view', 'detail' => true],
        ],
        'kriss' => [
            ['list' => 'https://www.kriss.re.kr/board.es?mid=a10502020000&bid=0006', 'link' => '/bid=0006&.*?list_no=(\d+)/', 'view' => 'https://www.kriss.re.kr/board.es?mid=a10502020000&bid=0006&act=view&list_no={id}', 'detail' => true],
        ],
        'kfri' => [
            ['list' => 'https://www.kfri.re.kr/web/board/13/postList', 'link' => '#/web/board/13/(\d+)#', 'view' => 'https://www.kfri.re.kr/web/board/13/{id}', 'detail' => true],
        ],
        'wikim' => [
            ['list' => 'https://www.wikim.re.kr/board.es?mid=a10403020000&bid=0010', 'link' => '/bid=0010&.*?list_no=(\d+)/', 'view' => 'https://www.wikim.re.kr/board.es?mid=a10403020000&bid=0010&act=view&list_no={id}', 'detail' => true],
        ],
        'kigam' => [
            ['list' => 'https://www.kigam.re.kr/board.es?mid=a10705030000&bid=0029', 'link' => '/bid=0029&.*?list_no=(\d+)/', 'view' => 'https://www.kigam.re.kr/board.es?mid=a10705030000&bid=0029&act=view&list_no={id}', 'detail' => true],
        ],
        'kimm' => [
            ['list' => 'https://www.kimm.re.kr/sub050301', 'link' => '#/sub050301/view/id/(\d+)#', 'view' => 'https://www.kimm.re.kr/sub050301/view/id/{id}', 'detail' => true],
            ['list' => 'https://www.kimm.re.kr/sub050302', 'link' => '#/sub050302/view/id/(\d+)#', 'view' => 'https://www.kimm.re.kr/sub050302/view/id/{id}', 'detail' => true],
        ],
        'kims' => [
            ['list' => 'https://www.kims.re.kr/v17/bbx/board.php?bx_table=03_05', 'link' => '/bx_table=03_05&wr_id=(\d+)/', 'view' => 'https://www.kims.re.kr/v17/bbx/board.php?bx_table=03_05&wr_id={id}', 'detail' => true],
        ],
        'kfe' => [
            ['list' => 'https://www.kfe.re.kr/board.es?mid=a10304010000&bid=0013', 'link' => '/bid=0013&.*?list_no=(\d+)/', 'view' => 'https://www.kfe.re.kr/board.es?mid=a10304010000&bid=0013&act=view&list_no={id}', 'detail' => true],
        ],
        'kaeri' => [
            ['list' => 'https://www.kaeri.re.kr/board?menuId=MENU00428', 'link' => '/linkId=(\d+)&menuId=MENU00428/', 'view' => 'https://www.kaeri.re.kr/board/view?menuId=MENU00428&linkId={id}', 'detail' => true],
        ],
    ];

    /**
     * 수집하지 않는 기관과 사유 (관리자 화면에 그대로 안내한다)
     *
     * @var array<string, string>
     */
    public const UNAVAILABLE = [
        'krict' => 'robots',
        'kit' => 'robots',
        'kisti' => 'unreachable',
        'nsr' => 'unreachable',
        'keri' => 'unreachable',
        'kier' => 'unreachable',
    ];
}
