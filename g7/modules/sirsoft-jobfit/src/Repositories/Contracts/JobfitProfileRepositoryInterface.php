<?php

namespace Modules\Sirsoft\Jobfit\Repositories\Contracts;

use Modules\Sirsoft\Jobfit\Models\JobfitProfile;

interface JobfitProfileRepositoryInterface
{
    public function findByUserId(int $userId): ?JobfitProfile;

    public function upsertForUser(int $userId, array $data): JobfitProfile;
}