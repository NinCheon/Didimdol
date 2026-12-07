<?php

namespace Modules\Sirsoft\Jobfit\Tests\Unit\Services;

use Modules\Sirsoft\Jobfit\Http\Requests\AnalyzePortfolioRequest;
use Modules\Sirsoft\Jobfit\Listeners\PortfolioCleanupListener;
use Modules\Sirsoft\Jobfit\Models\JobfitInternship;
use Modules\Sirsoft\Jobfit\Services\Portfolio\GithubPortfolioReader;
use Modules\Sirsoft\Jobfit\Services\Portfolio\PortfolioSummary;
use Modules\Sirsoft\Jobfit\Services\PortfolioService;
use Modules\Sirsoft\Jobfit\Tests\ModuleTestCase;

/**
 * 포트폴리오 정리 — AI 결과 정규화 · GitHub 주소 · 공고 추천 점수 · 업로드 한도 · 탈퇴 정리
 */
class PortfolioTest extends ModuleTestCase
{
    public function test_AI_결과에서_허용되지_않은_분야와_넘치는_항목을_잘라낸다(): void
    {
        $raw = [
            'headline' => str_repeat('가', 300),
            'summary' => '요약',
            'fields' => ['energy', 'hacking', 'ai', 'energy', 'it', 'chem'],
            'skills' => array_fill(0, 30, ['name' => 'Python', 'category' => 'weird', 'evidence' => 'x']),
            'experiences' => [['title' => '', 'source' => 'pdf'], ['title' => '배터리 연구', 'role' => '', 'period' => '', 'description' => 'd', 'source' => 'email']],
            'strengths' => ['a', '', 'b'],
            'keywords' => 'not-a-list',
            'next_steps' => [],
        ];
        $out = PortfolioSummary::normalize($raw);

        $this->assertSame(120, mb_strlen($out['headline']));
        $this->assertSame(['energy', 'ai', 'it'], $out['fields']);
        $this->assertCount(20, $out['skills']);
        $this->assertSame('domain', $out['skills'][0]['category']);
        $this->assertCount(1, $out['experiences']);
        $this->assertSame('pdf', $out['experiences'][0]['source']);
        $this->assertSame(['a', 'b'], $out['strengths']);
        $this->assertSame([], $out['keywords']);
    }

    public function test_스키마의_분야_어휘는_자기상태표_분야와_같다(): void
    {
        $schema = PortfolioSummary::schema();
        $this->assertSame(['mech', 'elec', 'chem', 'it', 'ai', 'material', 'energy', 'infra'], $schema['properties']['fields']['items']['enum']);
        $this->assertFalse($schema['additionalProperties']);
    }

    public function test_GitHub_주소는_github_com_의_사용자나_저장소만_받는다(): void
    {
        $this->assertSame(['owner' => 'didim', 'repo' => null], GithubPortfolioReader::parse('https://github.com/didim'));
        $this->assertSame(['owner' => 'didim', 'repo' => 'lab'], GithubPortfolioReader::parse('https://github.com/didim/lab.git'));
        $this->assertSame(['owner' => 'didim', 'repo' => 'lab'], GithubPortfolioReader::parse('https://github.com/didim/lab/tree/main'));
        foreach (['https://evil.com/github.com/a', 'https://github.com.evil.com/a', 'https://github.com/../x', 'https://github.com/a/..', 'ftp://github.com/a', 'github.com/a'] as $bad) {
            $this->assertNull(GithubPortfolioReader::parse($bad), $bad);
        }
    }

    public function test_추천은_분야_일치를_키워드보다_무겁게_보고_0점_공고는_뺀다(): void
    {
        $make = fn (int $id, string $title, array $fields) => (new JobfitInternship)->forceFill(['id' => $id, 'title' => $title, 'fields' => $fields]);
        $candidates = [
            $make(1, '행정 인턴 모집', ['infra']),
            $make(2, 'Python 데이터 분석 인턴', ['it']),
            $make(3, '이차전지 소재 연구 인턴', ['energy', 'material']),
        ];
        $summary = ['fields' => ['energy'], 'keywords' => ['python', '배', '인턴', '연구'], 'skills' => [['name' => '데이터 분석']]];

        $ranked = PortfolioService::rank($summary, $candidates, 5);

        $this->assertSame([3, 2], array_map(fn ($r) => $r['internship']->id, $ranked));
        $this->assertSame(['energy'], $ranked[0]['matched_fields']);
        // 대소문자 무시, 한 글자 검색어와 모든 공고에 있는 말(인턴·연구)은 쓰지 않는다
        $this->assertSame(['python', '데이터 분석'], $ranked[1]['matched_keywords']);
    }

    public function test_업로드_한도는_서버_설정과_목표_상한_중_작은_값이다(): void
    {
        $this->assertSame(2 * 1024 * 1024, AnalyzePortfolioRequest::iniBytes('2M'));
        $this->assertSame(512 * 1024, AnalyzePortfolioRequest::iniBytes('512k'));
        $this->assertSame(0, AnalyzePortfolioRequest::iniBytes(''));
        $this->assertTrue(AnalyzePortfolioRequest::maxPdfKilobytes() <= AnalyzePortfolioRequest::MAX_PDF_KB);
    }

    public function test_탈퇴와_삭제_전에_정리_결과를_동기로_지운다(): void
    {
        $hooks = PortfolioCleanupListener::getSubscribedHooks();
        foreach (['core.user.before_withdraw', 'core.user.before_delete'] as $hook) {
            $this->assertSame('purge', $hooks[$hook]['method']);
            $this->assertTrue($hooks[$hook]['sync']);
        }
    }

    public function test_정리_결과로_메모_칸을_채울_값을_만든다_길이는_입력_한도까지(): void
    {
        $memo = PortfolioService::memoFromSummary([
            'headline' => str_repeat('가', 250),
            'experiences' => [
                ['title' => '수전해 촉매 실험', 'role' => '학부연구생', 'period' => '2026', 'description' => '전류밀도 조건을 설계했어요'],
                ['title' => '', 'description' => '제목 없는 경험은 뺀다'],
                ['title' => '데이터 분석 동아리'],
            ],
            'next_steps' => ['연구 노트 정리하기', '전기화학 측정법 알아보기', '세 번째'],
        ]);

        $this->assertSame(200, mb_strlen($memo['interest_note']));
        $this->assertSame("· 수전해 촉매 실험 (학부연구생, 2026) — 전류밀도 조건을 설계했어요\n· 데이터 분석 동아리", $memo['experience_note']);
        $this->assertSame('연구 노트 정리하기', $memo['next_step']);
        $this->assertSame('전기화학 측정법 알아보기', $memo['explore_note']);
        $this->assertSame([], PortfolioService::memoFromSummary(['headline' => '  ', 'experiences' => [], 'next_steps' => []]));
    }
}
