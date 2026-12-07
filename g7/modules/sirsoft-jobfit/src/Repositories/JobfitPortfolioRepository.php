<?php

namespace Modules\Sirsoft\Jobfit\Repositories;

use Modules\Sirsoft\Jobfit\Models\JobfitPortfolio;
use Modules\Sirsoft\Jobfit\Repositories\Contracts\JobfitPortfolioRepositoryInterface;

class JobfitPortfolioRepository implements JobfitPortfolioRepositoryInterface
{
    public function findByUserId(int $userId): ?JobfitPortfolio
    {
        return JobfitPortfolio::query()->where('user_id', $userId)->first();
    }

    public function upsertForUser(int $userId, array $data): JobfitPortfolio
    {
        return JobfitPortfolio::query()->updateOrCreate(['user_id' => $userId], $data + ['user_id' => $userId]);
    }

    public function deleteForUser(int $userId): bool
    {
        return JobfitPortfolio::query()->where('user_id', $userId)->delete() > 0;
    }
}
