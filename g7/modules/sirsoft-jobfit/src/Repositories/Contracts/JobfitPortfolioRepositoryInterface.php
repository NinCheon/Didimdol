<?php

namespace Modules\Sirsoft\Jobfit\Repositories\Contracts;

use Modules\Sirsoft\Jobfit\Models\JobfitPortfolio;

interface JobfitPortfolioRepositoryInterface
{
    public function findByUserId(int $userId): ?JobfitPortfolio;

    /**
     * @param  array<string, mixed>  $data  저장할 값
     */
    public function upsertForUser(int $userId, array $data): JobfitPortfolio;

    /**
     * @return bool 지운 행이 있었으면 true
     */
    public function deleteForUser(int $userId): bool;
}
