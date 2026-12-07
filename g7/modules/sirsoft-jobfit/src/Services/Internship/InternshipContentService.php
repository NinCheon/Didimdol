<?php

namespace Modules\Sirsoft\Jobfit\Services\Internship;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Log;
use Modules\Sirsoft\Jobfit\Enums\InternshipStatus;
use Modules\Sirsoft\Jobfit\Models\JobfitInternship;
use Modules\Sirsoft\Jobfit\Repositories\Contracts\JobfitInternshipRepositoryInterface;
use Modules\Sirsoft\Jobfit\Services\Didimdol\DidimdolEngineClient;
use Modules\Sirsoft\Jobfit\Services\Didimdol\DidimdolEngineException;

/**
 * 공고 원문 읽기 — 상세 페이지 본문과 첨부 파일 글자를 저장하고, 그 글자로 판정을 다시 한다
 *
 * 읽기는 디딤돌 AI 엔진이 한다 (PDF·HWP·HWPX·DOCX·ZIP 추출, robots.txt·요청 간격 준수, 지원서 양식 제외).
 * 목록·상세 페이지 글자만으로는 학력 요건이 첨부에만 있는 공고를 판정하지 못했다 — 첨부까지 읽으면
 *   - 확인 대기였던 일반 채용 공고: 학사 이하 근거가 있으면 공개(자동 공개 설정대로), 석사·박사 요건만 있으면 숨김
 *   - 마감일·지원 대상을 못 찾은 공고: 원문에서 다시 찾는다 (관리자가 입력한 마감일은 건드리지 않는다)
 * 이미 공개·숨김으로 정해진 공고의 상태는 바꾸지 않는다 (관리자 결정을 덮지 않는다).
 */
class InternshipContentService
{
    /** 첨부 하나에 저장하는 글자 수 상한 */
    public const MAX_ATTACHMENT_CHARS = 60000;

    public function __construct(
        private JobfitInternshipRepositoryInterface $repository,
        private DidimdolEngineClient $engine,
        private ApplyPeriodParser $periodParser,
        private TargetDetector $targetDetector,
        private EducationEligibility $education,
    ) {}

    public function available(): bool
    {
        return $this->engine->available();
    }

    /**
     * 원문을 아직 읽지 않은 공고를 읽는다.
     *
     * @param  callable(string): void|null  $progress
     * @return array{read: int, failed: int, published: int, hidden: int}
     */
    public function readMissing(int $limit, bool $autoPublish, ?callable $progress = null): array
    {
        $stats = ['read' => 0, 'failed' => 0, 'published' => 0, 'hidden' => 0];
        if (! $this->engine->available()) {
            $progress && $progress('! 디딤돌 AI 엔진 연결 설정이 없어 공고 원문을 읽지 않았습니다.');

            return $stats;
        }

        foreach ($this->repository->findWithoutContent($limit) as $internship) {
            $outcome = $this->read($internship, $autoPublish);
            $stats[$outcome === 'failed' ? 'failed' : 'read']++;
            if (in_array($outcome, ['published', 'hidden'], true)) {
                $stats[$outcome]++;
            }
            $progress && $progress(sprintf('%s %s | %s', $outcome === 'failed' ? '!' : '·', $internship->institute_name, $internship->title).($outcome === 'failed' ? ' (원문을 읽지 못함)' : ''));
        }

        return $stats;
    }

    /**
     * 공고 한 건의 원문을 읽어 저장합니다.
     *
     * @return string 'kept' · 'published' · 'hidden' · 'failed'
     */
    public function read(JobfitInternship $internship, bool $autoPublish): string
    {
        $url = $internship->original_url ?? $internship->source_url;
        try {
            $result = $this->engine->readPosting((string) $url, $internship->institute_code);
        } catch (DidimdolEngineException $e) {
            Log::error('[sirsoft-jobfit] 공고 원문을 읽지 못했습니다.', ['internship_id' => $internship->id, 'reason' => $e->reason]);
            $this->repository->update($internship, [
                'content_read_at' => CarbonImmutable::now(),
                'content_status' => $e->reason === 'robots' ? 'robots' : 'failed',
            ]);

            return 'failed';
        }

        return $this->apply($internship, $result, $autoPublish);
    }

    /**
     * 엔진 결과를 저장하고 판정을 다시 합니다.
     *
     * @param  array<string, mixed>  $result  엔진 /v1/postings/read 응답
     * @return string 'kept' · 'published' · 'hidden'
     */
    public function apply(JobfitInternship $internship, array $result, bool $autoPublish): string
    {
        $body = trim((string) ($result['body'] ?? ''));
        $attachments = [];
        foreach ((array) ($result['attachments'] ?? []) as $a) {
            $attachments[] = [
                'name' => mb_substr((string) ($a['name'] ?? ''), 0, 200),
                // 기관 페이지에서 온 주소다 — 화면 링크로 쓰므로 http(s) 만 남긴다
                'url' => preg_match('#^https?://#i', (string) ($a['url'] ?? '')) === 1 ? mb_substr((string) $a['url'], 0, 1000) : '',
                'ext' => mb_substr((string) ($a['ext'] ?? ''), 0, 10),
                'status' => mb_substr((string) ($a['status'] ?? ''), 0, 20),
                'text' => mb_substr((string) ($a['text'] ?? ''), 0, self::MAX_ATTACHMENT_CHARS),
            ];
        }
        $fullText = $body."\n".implode("\n", array_column($attachments, 'text'));

        $values = [
            'content_text' => $body,
            'attachments' => $attachments,
            'content_read_at' => CarbonImmutable::now(),
            'content_status' => 'ok',
        ];

        if ($internship->apply_end_on === null && $internship->deadline_origin !== 'manual'
            && ($period = $this->periodParser->parse($fullText)) !== null) {
            $values['apply_start_on'] = $period['start']?->toDateString();
            $values['apply_end_on'] = $period['end']->toDateString();
            $values['deadline_origin'] = 'page';
        }
        if (empty($internship->targets) && ($targets = $this->targetDetector->detect($fullText)) !== []) {
            $values['targets'] = $targets;
        }

        $outcome = 'kept';
        // 판정을 미뤄 둔 일반 채용 공고만 — 공개·숨김은 관리자 결정이거나 이미 판정한 것이다
        if ($internship->status === InternshipStatus::Pending && $internship->category?->needsEducationCheck()) {
            $eligible = $this->education->allowsBachelorOrBelow($fullText);
            if ($eligible === false) {
                $values['status'] = InternshipStatus::Hidden->value;
                $outcome = 'hidden';
            } elseif ($eligible === true && $autoPublish) {
                $values['status'] = InternshipStatus::Published->value;
                $outcome = 'published';
            }
        }

        $this->repository->update($internship, $values);

        return $outcome;
    }
}
