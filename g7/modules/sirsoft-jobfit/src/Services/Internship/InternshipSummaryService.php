<?php

namespace Modules\Sirsoft\Jobfit\Services\Internship;

use Carbon\CarbonImmutable;
use Modules\Sirsoft\Jobfit\Models\JobfitInternship;
use Modules\Sirsoft\Jobfit\Repositories\Contracts\JobfitInternshipRepositoryInterface;
use Modules\Sirsoft\Jobfit\Services\Internship\Summary\InternshipSummarizerInterface;
use Modules\Sirsoft\Jobfit\Services\Internship\Summary\InternshipSummary;
use Modules\Sirsoft\Jobfit\Services\Internship\Summary\InternshipSummaryException;

/**
 * 공고 내용 AI 정리 — 원문 읽기(InternshipContentService)가 저장한 본문·첨부 글자를 Claude 가 항목별로 정리한다
 *
 * 공고 상세 화면은 기계적으로 뽑은 원문 글자 대신 이 정리를 보여 준다. 건마다 Claude 비용이 들므로
 * 공개된 공고만, 원문이 바뀌었을 때만 다시 정리한다 (거절된 공고는 원문이 바뀔 때까지 다시 보내지 않는다).
 */
class InternshipSummaryService
{
    /** 내용을 싣지 않는 첨부 (지원서·서약서 같은 제출 양식) */
    private const SKIP_STATUSES = ['skipped_form'];

    public function __construct(
        private JobfitInternshipRepositoryInterface $repository,
        private InternshipSummarizerInterface $summarizer,
    ) {}

    public function available(): bool
    {
        return $this->summarizer->available();
    }

    /**
     * 정리가 없거나 낡은 공개 공고를 정리합니다.
     *
     * @param  list<int>  $ids  이 공고만 (비우면 정리가 필요한 공고 전체에서 $limit 건)
     * @param  callable(string): void|null  $progress
     * @return array{summarized: int, failed: int, skipped: int}
     */
    public function summarizeMissing(int $limit, array $ids = [], bool $force = false, ?callable $progress = null): array
    {
        $stats = ['summarized' => 0, 'failed' => 0, 'skipped' => 0];
        if (! $this->summarizer->available()) {
            $progress && $progress('! Claude API 키(JOBFIT_ANTHROPIC_API_KEY)가 없어 공고 내용을 정리하지 않았습니다.');

            return $stats;
        }

        foreach ($this->repository->findNeedingSummary($limit, $ids, $force) as $internship) {
            $outcome = $this->summarize($internship);
            $stats[$outcome === 'ok' ? 'summarized' : ($outcome === 'empty' ? 'skipped' : 'failed')]++;
            $progress && $progress(sprintf('%s %s | %s%s', $outcome === 'ok' ? '·' : '!', $internship->institute_name, $internship->title, $outcome === 'ok' ? '' : " ({$outcome})"));
        }

        return $stats;
    }

    /**
     * 공고 한 건을 정리해 저장합니다.
     *
     * @return string 'ok' · 'empty' · 'failed' · 'refused'
     */
    public function summarize(JobfitInternship $internship): string
    {
        $now = CarbonImmutable::now();
        $model = $this->summarizer->model();

        try {
            $summary = InternshipSummary::normalize($this->summarizer->summarize($this->document($internship)));
        } catch (InternshipSummaryException $e) {
            $status = $e->reason === 'refused' ? 'refused' : 'failed';
            $this->repository->update($internship, ['content_summary_at' => $now, 'content_summary_status' => $status, 'content_summary_model' => $model]);

            return $status;
        }

        $empty = InternshipSummary::isEmpty($summary);
        $values = [
            'content_summary' => $empty ? null : $summary,
            'content_summary_at' => $now,
            'content_summary_status' => $empty ? 'empty' : 'ok',
            'content_summary_model' => $model,
        ] + $this->deadlineFromSummary($internship, $summary);
        $this->repository->update($internship, $values);

        return $empty ? 'empty' : 'ok';
    }

    /**
     * 수집기가 마감일을 찾지 못한 공고는 AI 가 원문에서 읽은 접수 기간으로 채운다.
     *
     * 관리자가 넣은 마감일(manual)과 이미 찾은 마감일은 건드리지 않는다. 게시일과 동떨어진 날짜(게시 1년 전·2년 뒤)는 버린다.
     *
     * @param  array<string, mixed>  $summary  normalize 결과
     * @return array<string, mixed>
     */
    private function deadlineFromSummary(JobfitInternship $internship, array $summary): array
    {
        $end = (string) ($summary['apply_end'] ?? '');
        if ($end === '' || $internship->apply_end_on !== null || $internship->deadline_origin === 'manual') {
            return [];
        }
        if ($internship->posted_on !== null) {
            $endDate = CarbonImmutable::parse($end);
            if ($endDate->lt($internship->posted_on->copy()->subYear()) || $endDate->gt($internship->posted_on->copy()->addYears(2))) {
                return [];
            }
        }
        $start = (string) ($summary['apply_start'] ?? '');

        return [
            'apply_start_on' => $start !== '' ? $start : $internship->apply_start_on?->toDateString(),
            'apply_end_on' => $end,
            'deadline_origin' => 'ai',
        ];
    }

    /**
     * Claude 에 보낼 원문 — 기관·제목·게시일·접수 기간과 본문·첨부 글자 (제출 양식은 이름만).
     */
    public function document(JobfitInternship $internship): string
    {
        $lines = [
            '<posting>',
            '기관: '.$internship->institute_name,
            '제목: '.$internship->title,
        ];
        if ($internship->posted_on !== null) {
            $lines[] = '게시일: '.$internship->posted_on->toDateString();
        }
        if ($internship->apply_end_on !== null) {
            $lines[] = '접수 기간(수집기가 찾은 값): '.($internship->apply_start_on?->toDateString() ?? '?').' ~ '.$internship->apply_end_on->toDateString();
        }
        $lines[] = '<page_body>';
        $lines[] = trim((string) $internship->content_text);
        $lines[] = '</page_body>';

        foreach ($internship->attachments ?? [] as $a) {
            $name = str_replace(['"', '<', '>'], '', (string) ($a['name'] ?? ''));
            $text = trim((string) ($a['text'] ?? ''));
            if (in_array($a['status'] ?? '', self::SKIP_STATUSES, true)) {
                $lines[] = '<attachment name="'.$name.'">(제출 양식 — 내용 생략)</attachment>';
            } elseif ($text !== '') {
                $lines[] = '<attachment name="'.$name.'">';
                $lines[] = $text;
                $lines[] = '</attachment>';
            } else {
                $lines[] = '<attachment name="'.$name.'">(글자를 읽지 못한 파일)</attachment>';
            }
        }
        $lines[] = '</posting>';

        return implode("\n", $lines);
    }
}
