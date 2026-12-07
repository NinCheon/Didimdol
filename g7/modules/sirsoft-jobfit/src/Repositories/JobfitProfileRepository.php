<?php

namespace Modules\Sirsoft\Jobfit\Repositories;

use Modules\Sirsoft\Jobfit\Models\JobfitProfile;
use Modules\Sirsoft\Jobfit\Repositories\Contracts\JobfitProfileRepositoryInterface;

class JobfitProfileRepository implements JobfitProfileRepositoryInterface
{
    public function findByUserId(int $userId): ?JobfitProfile
    {
        return JobfitProfile::query()
            ->where('user_id', $userId)
            ->first();
    }

    public function upsertForUser(int $userId, array $data): JobfitProfile
    {
        return JobfitProfile::query()->updateOrCreate(
            ['user_id' => $userId],
            $data + ['user_id' => $userId]
        );
    }
}