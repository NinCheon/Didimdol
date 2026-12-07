<?php

namespace Modules\Sirsoft\Jobfit\Services;

use Modules\Sirsoft\Jobfit\Models\JobfitProfile;
use Modules\Sirsoft\Jobfit\Repositories\Contracts\JobfitProfileRepositoryInterface;

class JobfitService
{
    private const REQUIREMENT_LABELS = [
        'spreadsheet' => '스프레드시트 활용',
        'process_documentation' => '업무 기록과 문서화',
        'quality_basics' => '품질관리 기초',
        'document_writing' => '문서 작성',
        'public_service' => '공공·보건 서비스 이해',
        'schedule_management' => '일정 관리',
        'programming_basics' => '프로그래밍 기초',
        'team_project' => '팀 프로젝트 경험',
        'portfolio' => '포트폴리오',
    ];

    private const WORK_TAG_LABELS = [
        'structured_process' => '정해진 절차',
        'data_focus' => '데이터와 기록',
        'cross_team' => '부서 간 협업',
        'people_interaction' => '사람 응대',
        'deadline_pressure' => '마감 압박',
        'problem_solving' => '문제 해결',
        'deep_focus' => '깊은 집중',
        'collaboration' => '팀 협업',
    ];

    private const ROLE_CATALOG = [
        [
            'key' => 'manufacturing_quality',
            'title' => '제조 품질관리',
            'requirements' => ['spreadsheet', 'process_documentation', 'quality_basics'],
            'work_tags' => ['structured_process', 'data_focus', 'cross_team'],
            'senior_observation' => '신입은 검사 기록과 원인 정리를 맡고, 현장과 사무실을 오가며 품질 기준을 맞춥니다.',
        ],
        [
            'key' => 'public_health_admin',
            'title' => '공공·보건 행정',
            'requirements' => ['document_writing', 'public_service', 'schedule_management'],
            'work_tags' => ['people_interaction', 'structured_process', 'deadline_pressure'],
            'senior_observation' => '민원과 협력기관을 조율하며, 사업 일정과 공문·보고서 마감이 업무의 중심이 됩니다.',
        ],
        [
            'key' => 'software_development',
            'title' => 'SW 개발',
            'requirements' => ['programming_basics', 'team_project', 'portfolio'],
            'work_tags' => ['problem_solving', 'deep_focus', 'collaboration'],
            'senior_observation' => '신입도 작은 기능을 맡아 문제를 해결하고, 코드 리뷰와 팀 회의로 작업 방식을 맞춥니다.',
        ],
    ];

    public function __construct(
        private JobfitProfileRepositoryInterface $profileRepository,
    ) {}

    public function profileForUser(int $userId): JobfitProfile
    {
        return $this->profileRepository->findByUserId($userId)
            ?? $this->profileRepository->upsertForUser($userId, $this->defaultProfileData());
    }

    public function updateProfile(int $userId, array $data): JobfitProfile
    {
        return $this->profileRepository->upsertForUser($userId, $data);
    }

    public function matchesFor(JobfitProfile $profile): array
    {
        $preparedKeys = $profile->prepared_requirement_keys ?? [];
        $preferredTags = $profile->preferred_work_tags ?? [];
        $avoidTags = $profile->avoid_work_tags ?? [];
        $targetRoles = $profile->target_roles ?? [];
        $matches = [];

        foreach (self::ROLE_CATALOG as $role) {
            $matchedRequirements = array_values(array_intersect($role['requirements'], $preparedKeys));
            $nextRequirements = array_values(array_diff($role['requirements'], $preparedKeys));
            $alignedTags = array_values(array_intersect($role['work_tags'], $preferredTags));
            $cautionTags = array_values(array_intersect($role['work_tags'], $avoidTags));
            $requirementStatus = $nextRequirements === [] ? 'ready' : ($matchedRequirements === [] ? 'next_step' : 'partial');
            $fitStatus = $cautionTags !== [] ? 'caution' : ($alignedTags === [] ? 'explore' : 'aligned');

            $matches[] = [
                'role_key' => $role['key'],
                'title' => $role['title'],
                'requirement' => [
                    'status' => $requirementStatus,
                    'matched' => $this->labelsForRequirements($matchedRequirements),
                    'next_step' => $this->labelsForRequirements($nextRequirements),
                ],
                'fit' => [
                    'status' => $fitStatus,
                    'aligned_traits' => $this->labelsForWorkTags($alignedTags),
                    'caution_traits' => $this->labelsForWorkTags($cautionTags),
                ],
                'work_style' => [
                    'tags' => $this->labelsForWorkTags($role['work_tags']),
                    'senior_observation' => $role['senior_observation'],
                    'source' => '파일럿 직무 카드',
                ],
                'message' => $this->matchMessage($role['title'], $matchedRequirements, $nextRequirements, $alignedTags, $cautionTags),
                '_priority' => $this->priorityFor(
                    $requirementStatus,
                    $fitStatus,
                    in_array($role['key'], $targetRoles, true),
                ),
            ];
        }

        usort($matches, static fn (array $left, array $right): int => $right['_priority'] <=> $left['_priority'] ?: $left['role_key'] <=> $right['role_key']);

        foreach ($matches as &$match) {
            unset($match['_priority']);
        }

        return array_slice($matches, 0, 3);
    }

    private function defaultProfileData(): array
    {
        return [
            'region' => 'daegu-gyeongbuk',
            'target_roles' => [],
            'prepared_requirement_keys' => [],
            'preferred_work_tags' => [],
            'avoid_work_tags' => [],
            'experience_summary' => null,
            'interest_fields' => [],
            'interest_note' => null,
            'experience_note' => null,
            'explore_note' => null,
            'next_step' => null,
        ];
    }

    private function labelsForRequirements(array $keys): array
    {
        return array_values(array_map(
            static fn (string $key): string => self::REQUIREMENT_LABELS[$key],
            $keys
        ));
    }

    private function labelsForWorkTags(array $keys): array
    {
        return array_values(array_map(
            static fn (string $key): string => self::WORK_TAG_LABELS[$key],
            $keys
        ));
    }

    private function matchMessage(string $title, array $matchedRequirements, array $nextRequirements, array $alignedTags, array $cautionTags): string
    {
        if ($cautionTags !== []) {
            return sprintf('%s은(는) %s 성격이 있어, 지원 전 실제 업무 비중을 확인해 보세요.', $title, implode(', ', $this->labelsForWorkTags($cautionTags)));
        }

        if ($alignedTags !== []) {
            return sprintf('%s은(는) %s와 겹치는 일이 있습니다.', $title, implode(', ', $this->labelsForWorkTags($alignedTags)));
        }

        if ($matchedRequirements !== []) {
            return sprintf('%s에서 이미 가진 요건은 %s입니다. 다음 한 칸은 %s입니다.', $title, implode(', ', $this->labelsForRequirements($matchedRequirements)), implode(', ', $this->labelsForRequirements($nextRequirements)));
        }

        return sprintf('%s의 첫 준비 항목은 %s입니다.', $title, implode(', ', $this->labelsForRequirements($nextRequirements)));
    }

    private function priorityFor(string $requirementStatus, string $fitStatus, bool $isTargetRole): int
    {
        $requirementPriority = ['ready' => 3, 'partial' => 2, 'next_step' => 1][$requirementStatus];
        $fitPriority = ['aligned' => 3, 'explore' => 2, 'caution' => 1][$fitStatus];

        return $requirementPriority + $fitPriority + ($isTargetRole ? 1 : 0);
    }
}