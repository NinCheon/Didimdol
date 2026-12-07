<?php

namespace Modules\Sirsoft\Jobfit\Repositories\Contracts;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Modules\Sirsoft\Jobfit\Models\JobfitInternship;

interface JobfitInternshipRepositoryInterface
{
    /**
     * 수집원 식별자로 공고를 찾습니다.
     */
    public function findBySource(string $source, string $sourceKey): ?JobfitInternship;

    /**
     * 한 기관이 이 날짜 뒤에 올린 공고의 제목 (다른 수집원에서 같은 공고를 다시 넣지 않으려고 본다).
     *
     * @return Collection<int, JobfitInternship> id·title·posted_on
     */
    public function recentTitlesForInstitute(string $instituteCode, CarbonImmutable $since, int $limit): Collection;

    /**
     * 트렌드 분석에 쓸 최근 공고 (게시일 최신순, 상한 있음 — 숨김 공고도 포함: 석사·박사 채용도 기관의 채용 흐름이다).
     *
     * @return Collection<int, JobfitInternship>
     */
    public function recentForTrend(CarbonImmutable $since, int $limit): Collection;

    /**
     * 공개 공고 한 건을 찾습니다 (마감 여부 무관).
     */
    public function findPublished(int $id): ?JobfitInternship;

    /**
     * 공고를 생성합니다.
     *
     * @param  array<string, mixed>  $data  저장할 값
     */
    public function create(array $data): JobfitInternship;

    /**
     * 공고를 수정합니다.
     *
     * @param  array<string, mixed>  $data  바꿀 값
     */
    public function update(JobfitInternship $internship, array $data): JobfitInternship;

    /**
     * 공고를 삭제합니다.
     */
    public function delete(JobfitInternship $internship): void;

    /**
     * 사용자 화면 목록 (공개 공고만).
     *
     * @param  array{field?: string, target?: string, q?: string, sort?: string, include_closed?: bool}  $filters  필터
     * @param  CarbonImmutable  $today  오늘 (마감 판정 기준)
     * @param  int  $expireDays  마감일을 모르는 공고를 게시일로부터 노출할 일수
     */
    public function paginatePublic(array $filters, int $perPage, CarbonImmutable $today, int $expireDays): LengthAwarePaginator;

    /**
     * 관리자 목록 (모든 상태).
     *
     * @param  array{status?: string, q?: string, deadline?: string}  $filters  필터
     */
    public function paginateAdmin(array $filters, int $perPage): LengthAwarePaginator;

    /**
     * 마감일을 아직 못 찾은 최근 공고 (원문 재확인 대상).
     *
     * @param  CarbonImmutable  $postedSince  이 날짜 이후 게시분만
     * @param  CarbonImmutable  $checkedBefore  이 시각 전에 확인한 것만
     * @return Collection<int, JobfitInternship>
     */
    public function findMissingDeadline(CarbonImmutable $postedSince, CarbonImmutable $checkedBefore, int $limit): Collection;

    /**
     * 원문을 아직 읽지 않은 공고 (공개·확인 대기, 최근 게시순, 최대 $limit 건).
     *
     * @return Collection<int, JobfitInternship>
     */
    public function findWithoutContent(int $limit): Collection;

    /**
     * AI 정리가 필요한 공개 공고 — 원문을 읽었는데 정리가 없거나, 정리 뒤에 원문을 다시 읽었거나, 지난 정리가 실패한 것.
     * 거절(refused)·내용 없음(empty)은 원문이 바뀔 때까지 다시 고르지 않는다.
     *
     * @param  list<int>  $ids  이 공고만 (비우면 전체)
     * @param  bool  $force  이미 정리한 공고도 다시
     * @return Collection<int, JobfitInternship>
     */
    public function findNeedingSummary(int $limit, array $ids = [], bool $force = false): Collection;
}
