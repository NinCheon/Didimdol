<?php

namespace Modules\Sirsoft\Jobfit\Http\Resources;

use App\Http\Resources\BaseApiResource;
use Illuminate\Http\Request;
use Modules\Sirsoft\Jobfit\Services\Internship\Summary\InternshipSummary;
use Modules\Sirsoft\Jobfit\Support\SiteDate;

/**
 * 정부출연연구기관 인턴 공고 (사용자 화면용)
 */
class InternshipResource extends BaseApiResource
{
    public function toArray(Request $request): array
    {
        $today = SiteDate::today();
        $end = $this->apply_end_on;
        $dDay = $end !== null ? (int) $today->diffInDays($end, false) : null;

        return [
            'id' => $this->id,
            'institute' => [
                'code' => $this->institute_code,
                'name' => $this->institute_name,
            ],
            'title' => $this->title,
            'category' => $this->category?->value,
            'fields' => $this->fields ?? [],
            'targets' => $this->targets ?? [],
            'region' => $this->region,
            'posted_on' => $this->posted_on?->toDateString(),
            'apply_start_on' => $this->apply_start_on?->toDateString(),
            'apply_end_on' => $end?->toDateString(),
            'd_day' => $dDay,
            // 지난 공고까지 보여 주는 목록은 서버가 접수 중 여부를 함께 계산한다 (마감일을 모르는 오래된 공고도 마감으로)
            'is_closed' => isset($this->is_open_now) ? ! (bool) $this->is_open_now : ($dDay !== null && $dDay < 0),
            'official_url' => $this->original_url ?? $this->source_url,
            'source_url' => $this->source_url,
            // 원문 내용은 상세 조회에서만 싣는다 (목록 쿼리는 이 컬럼을 고르지 않는다)
            ...(array_key_exists('content_read_at', $this->resource->getAttributes()) ? ['content' => $this->contentPayload()] : []),
        ];
    }

    /**
     * 공고 내용 — AI 가 원문(본문·첨부)을 항목별로 정리한 결과와 첨부 파일 목록 (원문을 읽지 않았으면 null).
     *
     * 기계적으로 뽑은 원문 글자는 화면에 내보내지 않는다 (표가 풀리고 HTML 잔재가 섞여 읽을 수 없다).
     * 정리가 아직 없으면 summary 가 null 이고, 화면은 원문 링크로 안내한다.
     *
     * @return array<string, mixed>|null
     */
    private function contentPayload(): ?array
    {
        if ($this->content_read_at === null || $this->content_status !== 'ok') {
            return null;
        }
        $summaryOk = $this->content_summary_status === 'ok' && is_array($this->content_summary);

        return [
            // 예전 형태(묶음 없이 positions)로 저장된 정리도 같은 형태로 내보낸다
            'summary' => $summaryOk ? InternshipSummary::normalize($this->content_summary) : null,
            'summarized_at' => $summaryOk ? $this->content_summary_at?->toIso8601String() : null,
            'attachments' => array_values(array_map(fn (array $a) => [
                'name' => $a['name'] ?? '',
                'url' => $a['url'] ?? '',
                'ext' => $a['ext'] ?? '',
                'status' => $a['status'] ?? '',
            ], $this->attachments ?? [])),
            'read_at' => $this->content_read_at->toIso8601String(),
        ];
    }
}
