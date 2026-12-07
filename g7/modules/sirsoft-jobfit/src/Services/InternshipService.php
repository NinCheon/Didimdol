<?php

namespace Modules\Sirsoft\Jobfit\Services;

use App\Services\ModuleSettingsService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Modules\Sirsoft\Jobfit\Models\JobfitInternship;
use Modules\Sirsoft\Jobfit\Repositories\Contracts\JobfitInternshipRepositoryInterface;
use Modules\Sirsoft\Jobfit\Services\Internship\InternshipCollector;
use Modules\Sirsoft\Jobfit\Services\Internship\InternshipContentService;
use Modules\Sirsoft\Jobfit\Services\Internship\InternshipSummaryService;
use Modules\Sirsoft\Jobfit\Support\SiteDate;

/**
 * 정부출연연구기관 인턴 공고 조회·관리·수집
 */
class InternshipService
{
    public const MODULE = 'sirsoft-jobfit';

    public function __construct(
        private JobfitInternshipRepositoryInterface $repository,
        private InternshipCollector $collector,
        private ModuleSettingsService $settingsService,
        private InternshipContentService $contents,
        private InternshipSummaryService $summaries,
    ) {}

    /** 한 번 수집할 때 원문을 읽는 공고 수 상한 (첨부를 받느라 공고마다 수 초~수십 초 걸린다) */
    public const READ_PER_COLLECT = 40;

    /** 한 번 수집할 때 AI 로 정리하는 공고 수 상한 (건마다 Claude 비용이 든다) */
    public const SUMMARIZE_PER_COLLECT = 40;

    /**
     * 사용자 화면 목록.
     *
     * @param  array<string, mixed>  $filters  검증된 필터
     */
    public function publicList(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->repository->paginatePublic($filters, $perPage, SiteDate::today(), $this->settings()['expire_days']);
    }

    /**
     * 추천 후보 — 접수 중인 공개 공고 (마감 임박순, 최대 $limit 건).
     *
     * @return list<JobfitInternship>
     */
    public function openForRecommendation(int $limit = 200): array
    {
        return $this->publicList([], $limit)->items();
    }

    /**
     * 공개 공고 한 건.
     */
    public function publicFind(int $id): ?JobfitInternship
    {
        return $this->repository->findPublished($id);
    }

    /**
     * 관리자 목록.
     *
     * @param  array<string, mixed>  $filters  검증된 필터
     */
    public function adminList(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->repository->paginateAdmin($filters, $perPage);
    }

    /**
     * 관리자 수정. 마감일을 직접 넣으면 출처를 manual 로 기록해 수집기가 덮어쓰지 않게 한다.
     *
     * @param  array<string, mixed>  $data  검증된 값
     */
    public function update(JobfitInternship $internship, array $data): JobfitInternship
    {
        if (array_key_exists('apply_end_on', $data)) {
            $data['deadline_origin'] = $data['apply_end_on'] !== null ? 'manual' : null;
        }

        return $this->repository->update($internship, $data);
    }

    /**
     * 삭제. 같은 공고가 다음 수집에서 다시 들어오므로, 다시 보이지 않게 하려면 숨김을 권한다.
     */
    public function delete(JobfitInternship $internship): void
    {
        $this->repository->delete($internship);
    }

    /**
     * 수집을 실행합니다.
     *
     * @param  array<int, string>|null  $only  이 기관 코드만 (null = 수집 가능한 전 기관)
     * @param  callable(string): void|null  $progress  진행 메시지 콜백
     * @param  bool  $summarize  공고 내용 AI 정리까지 (건마다 1~2분 걸려 매일 수집 명령에서만 켠다 — 관리자 화면의 수집 요청은 끈다)
     * @return array<string, int> 통계
     */
    public function collect(?array $only = null, ?callable $progress = null, bool $summarize = false): array
    {
        $settings = $this->settings();

        $stats = $this->collector->collect($only, $settings['auto_publish'], $settings['expire_days'], $progress);

        // 새 공고(와 아직 못 읽은 공고)의 상세 본문·첨부를 읽어 학력 요건·마감일을 다시 판정한다
        $read = $this->contents->readMissing(self::READ_PER_COLLECT, $settings['auto_publish'], $progress);

        // 공개된 공고의 원문을 Claude 가 항목별로 정리한다 (상세 화면은 원문 글자 대신 정리를 보여 준다)
        $summary = $summarize
            ? $this->summaries->summarizeMissing(self::SUMMARIZE_PER_COLLECT, progress: $progress)
            : ['summarized' => 0, 'failed' => 0, 'skipped' => 0];

        return $stats + [
            'content_read' => $read['read'], 'content_failed' => $read['failed'], 'content_published' => $read['published'], 'content_hidden' => $read['hidden'],
            'summarized' => $summary['summarized'], 'summary_failed' => $summary['failed'],
        ];
    }

    /**
     * 원문을 아직 읽지 않은 공고를 읽습니다 (수집과 별개로 밀린 공고를 채울 때).
     *
     * @param  callable(string): void|null  $progress
     * @return array{read: int, failed: int, published: int, hidden: int}
     */
    public function readContents(int $limit, ?callable $progress = null): array
    {
        return $this->contents->readMissing($limit, $this->settings()['auto_publish'], $progress);
    }

    /**
     * 공개 공고의 원문을 AI 로 정리합니다 (밀린 공고를 채우거나 특정 공고를 다시 정리할 때).
     *
     * @param  list<int>  $ids
     * @param  callable(string): void|null  $progress
     * @return array{summarized: int, failed: int, skipped: int}
     */
    public function summarizeContents(int $limit, array $ids = [], bool $force = false, ?callable $progress = null): array
    {
        return $this->summaries->summarizeMissing($limit, $ids, $force, $progress);
    }

    /**
     * 인턴 공고 설정.
     *
     * @return array{auto_publish: bool, expire_days: int} 설정
     */
    public function settings(): array
    {
        $saved = (array) $this->settingsService->get(self::MODULE, 'internship', []);

        return [
            'auto_publish' => (bool) ($saved['auto_publish'] ?? true),
            'expire_days' => max(1, (int) ($saved['expire_days'] ?? 30)),
        ];
    }

    /**
     * 인턴 공고 설정을 저장합니다.
     *
     * @param  array{auto_publish: bool, expire_days: int}  $data  검증된 값
     * @return array{auto_publish: bool, expire_days: int} 저장 후 설정
     */
    public function saveSettings(array $data): array
    {
        $this->settingsService->save(self::MODULE, ['internship' => array_merge($this->settings(), $data)]);

        return $this->settings();
    }
}
