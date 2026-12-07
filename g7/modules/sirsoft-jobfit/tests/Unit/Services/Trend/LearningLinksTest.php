<?php

namespace Modules\Sirsoft\Jobfit\Tests\Unit\Services\Trend;

use Modules\Sirsoft\Jobfit\Services\Trend\LearningLinks;
use Modules\Sirsoft\Jobfit\Services\Trend\TrendAnalysis;
use Modules\Sirsoft\Jobfit\Tests\ModuleTestCase;

/**
 * 학습 추천 주소는 서버가 만든다 — AI 가 쓴 주소·모르는 공급처는 쓰지 않는다
 */
class LearningLinksTest extends ModuleTestCase
{
    public function test_공급처_검색_주소로_만들고_모르는_공급처는_버린다(): void
    {
        $items = LearningLinks::normalize([
            ['type' => 'course', 'title' => 'Machine Learning', 'provider' => 'coursera', 'query' => 'machine learning & python', 'reason' => 'AI 공고가 늘었다', 'url' => 'https://evil.example/'],
            ['type' => 'certificate', 'title' => 'ADsP', 'provider' => 'dataq', 'query' => 'ADsP', 'reason' => '데이터 분석'],
            ['type' => 'course', 'title' => '수상한 강의', 'provider' => 'unknown', 'query' => 'x', 'reason' => ''],
            ['type' => 'weird', 'title' => '   ', 'provider' => 'edx', 'query' => 'x', 'reason' => ''],
        ]);

        $this->assertCount(2, $items);
        $this->assertSame('https://www.coursera.org/search?query=machine%20learning%20%26%20python', $items[0]['url']);
        $this->assertSame('Coursera', $items[0]['provider_name']);
        $this->assertSame('certificate', $items[1]['type']);
        $this->assertStringStartsWith('https://www.dataq.or.kr/', $items[1]['url']);
    }

    public function test_분석_결과의_개수·길이를_자르고_모르는_분야를_버린다(): void
    {
        $out = TrendAnalysis::normalize([
            'headline' => str_repeat('가', 100),
            'summary' => "요약\n문장",
            'insights' => [['title' => 'A', 'detail' => 'a'], ['title' => 'B', 'detail' => 'b'], ['title' => 'C', 'detail' => 'c'], ['title' => 'D', 'detail' => 'd']],
            'hot_skills' => ['Python', 'Python', 'MATLAB', ''],
            'field_notes' => [['field' => 'ai', 'note' => '많음'], ['field' => 'space', 'note' => '없는 분야']],
            'learning' => [],
        ]);

        $this->assertSame(60, mb_strlen($out['headline']));
        $this->assertSame('요약 문장', $out['summary']);
        $this->assertCount(3, $out['insights']);
        $this->assertSame(['Python', 'MATLAB'], $out['hot_skills']);
        $this->assertSame([['field' => 'ai', 'note' => '많음']], $out['field_notes']);
    }

    public function test_구조화_출력_스키마의_공급처는_링크를_만들_수_있는_것만(): void
    {
        $schema = TrendAnalysis::learningItemSchema();
        $this->assertSame(LearningLinks::providers(), $schema['properties']['provider']['enum']);
        $this->assertArrayNotHasKey('url', $schema['properties']);
    }
}
