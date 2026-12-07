<?php

namespace Modules\Sirsoft\Jobfit\Http\Controllers\User;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Api\Base\AuthBaseController;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Modules\Sirsoft\Jobfit\Http\Requests\UpsertJobfitProfileRequest;
use Modules\Sirsoft\Jobfit\Http\Resources\JobfitProfileResource;
use Modules\Sirsoft\Jobfit\Services\JobfitService;

class JobfitProfileController extends AuthBaseController
{
    public function __construct(
        private JobfitService $jobfitService,
    ) {}

    public function show(): JsonResponse
    {
        $profile = $this->jobfitService->profileForUser((int) Auth::id());

        return ResponseHelper::successWithResource(
            'sirsoft-jobfit::messages.profile.fetched',
            new JobfitProfileResource($profile)
        );
    }

    public function update(UpsertJobfitProfileRequest $request): JsonResponse
    {
        $profile = $this->jobfitService->updateProfile((int) Auth::id(), $request->validated());

        return ResponseHelper::successWithResource(
            'sirsoft-jobfit::messages.profile.updated',
            new JobfitProfileResource($profile)
        );
    }

    public function matches(): JsonResponse
    {
        $profile = $this->jobfitService->profileForUser((int) Auth::id());

        return ResponseHelper::success('sirsoft-jobfit::messages.matches.fetched', [
            'matches' => $this->jobfitService->matchesFor($profile),
        ]);
    }
}