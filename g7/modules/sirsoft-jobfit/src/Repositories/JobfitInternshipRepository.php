<?php

namespace Modules\Sirsoft\Jobfit\Repositories;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\Sirsoft\Jobfit\Enums\InternshipStatus;
use Modules\Sirsoft\Jobfit\Models\JobfitInternship;
use Modules\Sirsoft\Jobfit\Repositories\Contracts\JobfitInternshipRepositoryInterface;

class JobfitInternshipRepository implements JobfitInternshipRepositoryInterface
{
    /** 목록이 실제로 쓰는 컬럼 */
    private const LIST_COLUMNS = [
        'id', 'institute_code', 'institute_name', 'title', 'category', 'fields', 'targets', 'region',
        'posted_on', 'apply_start_on', 'apply_end_on', 'deadline_origin', 'source_url', 'original_url', 'status',
    ];

    public function findBySource(string $source, string $sourceKey): ?JobfitInternship
    {
        return JobfitInternship::query()
            ->where('source', $source)
            ->where('source_key', $sourceKey)
            ->first();
    }

    public function recentTitlesForInstitute(string $instituteCode, CarbonImmutable $since, int $limit): Collection
    {
        return JobfitInternship::query()
            ->where('institute_code', $instituteCode)
            ->where('posted_on', '>=', $since->toDateString())
            ->orderByDesc('posted_on')
            ->orderByDesc('id')
            ->limit($limit)
            ->get(['id', 'title', 'posted_on']);
    }

    public function recentForTrend(CarbonImmutable $since, int $limit): Collection
    {
        return JobfitInternship::query()
            ->where('posted_on', '>=', $since->toDateString())
            ->orderByDesc('posted_on')
            ->orderByDesc('id')
            ->limit($limit)
            ->get(['id', 'source', 'institute_code', 'institute_name', 'title', 'category', 'fields', 'targets', 'region', 'posted_on', 'apply_end_on', 'status', 'content_summary']);
    }

    public function findPublished(int $id): ?JobfitInternship
    {
        return JobfitInternship::query()
            ->whereKey($id)
            ->where('status', InternshipStatus::Published->value)
            ->first();
    }

    public function create(array $data): JobfitInternship
    {
        return JobfitInternship::query()->create($data);
    }

    public function update(JobfitInternship $internship, array $data): JobfitInternship
    {
        $internship->fill($data)->save();

        return $internship->refresh();
    }

    public function delete(JobfitInternship $internship): void
    {
        $internship->delete();
    }

    public function paginatePublic(array $filters, int $perPage, CarbonImmutable $today, int $expireDays): LengthAwarePaginator
    {
        $query = JobfitInternship::query()->where('status', InternshipStatus::Published->value);

        if (empty($filters['include_closed'])) {
            $this->whereOpen($query, $today, $expireDays);
        }
        if (! empty($filters['field'])) {
            $query->whereJsonContains('fields', $filters['field']);
        }
        if (! empty($filters['target'])) {
            $query->whereJsonContains('targets', $filters['target']);
        }
        if (! empty($filters['q'])) {
            $this->whereKeyword($query, $filters['q']);
        }

        // 접수 중 여부 (whereOpen 과 같은 기준). 지난 공고를 함께 보여 줄 때 접수 중인 공고를 맨 위에 둔다
        $openSql = '(CASE WHEN apply_end_on >= ? OR (apply_end_on IS NULL AND posted_on >= ?) THEN 1 ELSE 0 END)';
        $openBindings = [$today->toDateString(), $today->subDays($expireDays)->toDateString()];

        if (! empty($filters['include_closed'])) {
            // 목록 컬럼 + 접수 중 여부 (화면의 「마감」 표시가 목록 정렬과 같은 기준을 쓰도록)
            $query->select(self::LIST_COLUMNS)->selectRaw($openSql.' as is_open_now', $openBindings);
            $query->orderByRaw($openSql.' desc', $openBindings);
        }

        // 정렬은 닫힌 집합 — 요청 값을 컬럼명으로 쓰지 않는다
        if (($filters['sort'] ?? 'deadline') === 'latest') {
            $query->orderByDesc('posted_on');
        } elseif (! empty($filters['include_closed'])) {
            // 접수 중: 마감 임박순(마감일 모름은 뒤로) · 지난 공고: 최근 게시순
            $query->orderByRaw('CASE WHEN '.$openSql.' = 1 THEN (apply_end_on IS NULL) END', $openBindings)
                ->orderByRaw('CASE WHEN '.$openSql.' = 1 THEN apply_end_on END asc', $openBindings)
                ->orderByDesc('posted_on');
        } else {
            // 마감 임박순, 마감일을 모르는 공고는 뒤로
            $query->orderByRaw('apply_end_on is null')->orderBy('apply_end_on')->orderByDesc('posted_on');
        }

        return $query->orderByDesc('id')->paginate($perPage, self::LIST_COLUMNS);
    }

    public function paginateAdmin(array $filters, int $perPage): LengthAwarePaginator
    {
        $query = JobfitInternship::query();

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (($filters['deadline'] ?? null) === 'missing') {
            $query->whereNull('apply_end_on');
        }
        if (! empty($filters['q'])) {
            $this->whereKeyword($query, $filters['q']);
        }

        return $query->orderByDesc('posted_on')->orderByDesc('id')
            ->paginate($perPage, [...self::LIST_COLUMNS, 'detail_checked_at', 'created_at']);
    }

    public function findMissingDeadline(CarbonImmutable $postedSince, CarbonImmutable $checkedBefore, int $limit): Collection
    {
        return JobfitInternship::query()
            ->whereNull('apply_end_on')
            ->whereNull('deadline_origin')
            ->where('posted_on', '>=', $postedSince->toDateString())
            ->where(fn (Builder $q) => $q->whereNull('detail_checked_at')->orWhere('detail_checked_at', '<', $checkedBefore))
            ->where('status', '!=', InternshipStatus::Hidden->value)
            ->orderByDesc('posted_on')
            ->limit($limit)
            ->get();
    }

    /**
     * 접수 중인 공고만 남깁니다: 마감일이 오늘 이후이거나, 마감일을 모르면 게시 후 $expireDays 일 이내.
     */
    private function whereOpen(Builder $query, CarbonImmutable $today, int $expireDays): void
    {
        $query->where(function (Builder $q) use ($today, $expireDays) {
            $q->where('apply_end_on', '>=', $today->toDateString())
                ->orWhere(fn (Builder $q2) => $q2->whereNull('apply_end_on')
                    ->where('posted_on', '>=', $today->subDays($expireDays)->toDateString()));
        });
    }

    /**
     * 기관명·제목 부분일치 (와일드카드 문자는 이스케이프).
     */
    private function whereKeyword(Builder $query, string $keyword): void
    {
        $like = '%'.addcslashes(trim($keyword), '%_\\').'%';
        $query->where(fn (Builder $q) => $q->where('title', 'like', $like)->orWhere('institute_name', 'like', $like));
    }

    public function findWithoutContent(int $limit): Collection
    {
        return JobfitInternship::query()
            ->whereNull('content_read_at')
            ->whereIn('status', [InternshipStatus::Published->value, InternshipStatus::Pending->value])
            ->orderByDesc('posted_on')->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    public function findNeedingSummary(int $limit, array $ids = [], bool $force = false): Collection
    {
        return JobfitInternship::query()
            ->where('status', InternshipStatus::Published->value)
            ->where('content_status', 'ok')
            ->when($ids !== [], fn ($q) => $q->whereIn('id', $ids))
            ->when(! $force, fn ($q) => $q->where(fn ($w) => $w
                ->whereNull('content_summary_at')
                ->orWhereColumn('content_summary_at', '<', 'content_read_at')
                ->orWhere('content_summary_status', 'failed')))
            ->orderByDesc('posted_on')->orderByDesc('id')
            ->limit($limit)
            ->get();
    }
}
