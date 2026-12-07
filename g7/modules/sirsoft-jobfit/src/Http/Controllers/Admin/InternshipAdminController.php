<?php

namespace Modules\Sirsoft\Jobfit\Http\Controllers\Admin;

use App\Http\Controllers\Api\Base\AdminBaseController;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Modules\Sirsoft\Jobfit\Http\Requests\AdminInternshipIndexRequest;
use Modules\Sirsoft\Jobfit\Http\Requests\UpdateInternshipRequest;
use Modules\Sirsoft\Jobfit\Http\Requests\UpdateInternshipSettingsRequest;
use Modules\Sirsoft\Jobfit\Http\Resources\AdminInternshipResource;
use Modules\Sirsoft\Jobfit\Http\Resources\InternshipCollection;
use Modules\Sirsoft\Jobfit\Models\JobfitInternship;
use Modules\Sirsoft\Jobfit\Services\InternshipService;
use Throwable;

/**
 * 정부출연연구기관 인턴 공고 관리 (관리자)
 */
class InternshipAdminController extends AdminBaseController
{
    public function __construct(
        private InternshipService $internshipService,
    ) {
        parent::__construct();
    }

    /**
     * 공고 목록 (모든 상태) + 수집 설정.
     */
    public function index(AdminInternshipIndexRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $items = $this->internshipService->adminList($validated, (int) ($validated['per_page'] ?? 30));

        return $this->success('sirsoft-jobfit::messages.internship.fetched', [
            ...(new InternshipCollection($items))->forAdmin()->toArray($request),
            'settings' => $this->internshipService->settings(),
        ]);
    }

    /**
     * 공개 상태·접수 기간·구분·지원 대상 수정.
     */
    public function update(UpdateInternshipRequest $request, JobfitInternship $internship): JsonResponse
    {
        $updated = $this->internshipService->update($internship, $request->validated());

        return $this->success('sirsoft-jobfit::messages.internship.updated', new AdminInternshipResource($updated));
    }

    /**
     * 삭제.
     */
    public function destroy(JobfitInternship $internship): JsonResponse
    {
        $this->internshipService->delete($internship);

        return $this->success('sirsoft-jobfit::messages.internship.deleted');
    }

    /**
     * 지금 수집 (각 기관 게시판 첫 쪽).
     */
    public function collect(): JsonResponse
    {
        try {
            $stats = $this->internshipService->collect();
        } catch (Throwable $e) {
            Log::error('정부출연연구기관 인턴 공고 수동 수집 실패', ['error' => $e->getMessage()]);

            return $this->error('sirsoft-jobfit::messages.internship.collect_failed', 500, $e);
        }

        return $this->success('sirsoft-jobfit::messages.internship.collected', $stats, 200, [
            'created' => $stats['created'],
            'refreshed' => $stats['refreshed'],
        ]);
    }

    /**
     * 수집 설정 저장.
     */
    public function updateSettings(UpdateInternshipSettingsRequest $request): JsonResponse
    {
        return $this->success('sirsoft-jobfit::messages.internship.settings_saved', $this->internshipService->saveSettings($request->validated()));
    }
}
