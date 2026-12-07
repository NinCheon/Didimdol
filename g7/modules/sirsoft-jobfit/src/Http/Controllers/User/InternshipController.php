<?php

namespace Modules\Sirsoft\Jobfit\Http\Controllers\User;

use App\Http\Controllers\Api\Base\PublicBaseController;
use Illuminate\Http\JsonResponse;
use Modules\Sirsoft\Jobfit\Http\Requests\InternshipIndexRequest;
use Modules\Sirsoft\Jobfit\Http\Resources\InternshipCollection;
use Modules\Sirsoft\Jobfit\Http\Resources\InternshipResource;
use Modules\Sirsoft\Jobfit\Services\InternshipService;

/**
 * 정부출연연구기관 인턴 공고 (공개)
 */
class InternshipController extends PublicBaseController
{
    public function __construct(
        private InternshipService $internshipService,
    ) {
        parent::__construct();
    }

    /**
     * 접수 중인 공개 공고 목록.
     */
    public function index(InternshipIndexRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $items = $this->internshipService->publicList($validated, (int) ($validated['per_page'] ?? 20));

        return $this->success('sirsoft-jobfit::messages.internship.fetched', new InternshipCollection($items));
    }

    /**
     * 공개 공고 한 건 (마감된 공고도 상세는 보인다).
     */
    public function show(int $id): JsonResponse
    {
        $internship = $this->internshipService->publicFind($id);
        if ($internship === null) {
            return $this->notFound('sirsoft-jobfit::messages.internship.not_found');
        }

        return $this->success('sirsoft-jobfit::messages.internship.fetched', new InternshipResource($internship));
    }
}
