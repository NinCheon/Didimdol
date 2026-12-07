<?php

namespace Modules\Sirsoft\Jobfit\Tests\Unit\Services;

use Modules\Sirsoft\Jobfit\Models\JobfitProfile;
use Modules\Sirsoft\Jobfit\Repositories\Contracts\JobfitProfileRepositoryInterface;
use Modules\Sirsoft\Jobfit\Services\JobfitService;
use Modules\Sirsoft\Jobfit\Tests\ModuleTestCase;

class JobfitServiceTest extends ModuleTestCase
{
    public function test_it_returns_requirement_and_work_style_reasons_without_a_pass_probability(): void
    {
        $profile = new JobfitProfile([
            'prepared_requirement_keys' => ['spreadsheet', 'process_documentation'],
            'preferred_work_tags' => ['structured_process', 'data_focus'],
            'avoid_work_tags' => [],
        ]);

        $matches = $this->service()->matchesFor($profile);

        $this->assertCount(3, $matches);
        $this->assertSame('manufacturing_quality', $matches[0]['role_key']);
        $this->assertSame('partial', $matches[0]['requirement']['status']);
        $this->assertSame('aligned', $matches[0]['fit']['status']);
        $this->assertArrayHasKey('next_step', $matches[0]['requirement']);
        $this->assertArrayNotHasKey('score', $matches[0]);
        $this->assertStringContainsString('정해진 절차', $matches[0]['message']);
    }

    public function test_it_marks_conflicting_work_style_as_a_caution(): void
    {
        $profile = new JobfitProfile([
            'prepared_requirement_keys' => [],
            'preferred_work_tags' => [],
            'avoid_work_tags' => ['deadline_pressure'],
        ]);

        $matches = $this->service()->matchesFor($profile);
        $publicHealthMatch = collect($matches)->firstWhere('role_key', 'public_health_admin');

        $this->assertSame('caution', $publicHealthMatch['fit']['status']);
        $this->assertSame(['마감 압박'], $publicHealthMatch['fit']['caution_traits']);
        $this->assertStringContainsString('확인해 보세요', $publicHealthMatch['message']);
    }

    public function test_it_prioritizes_a_selected_target_role_when_other_evidence_is_equal(): void
    {
        $profile = new JobfitProfile([
            'target_roles' => ['software_development'],
            'prepared_requirement_keys' => [],
            'preferred_work_tags' => [],
            'avoid_work_tags' => [],
        ]);

        $matches = $this->service()->matchesFor($profile);

        $this->assertSame('software_development', $matches[0]['role_key']);
    }

    private function service(): JobfitService
    {
        $repository = new class implements JobfitProfileRepositoryInterface
        {
            public function findByUserId(int $userId): ?JobfitProfile
            {
                return null;
            }

            public function upsertForUser(int $userId, array $data): JobfitProfile
            {
                return new JobfitProfile($data + ['user_id' => $userId]);
            }
        };

        return new JobfitService($repository);
    }
}