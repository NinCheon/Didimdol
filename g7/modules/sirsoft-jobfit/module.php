<?php

namespace Modules\Sirsoft\Jobfit;

use App\Extension\AbstractModule;
use Modules\Sirsoft\Jobfit\Listeners\MemberTypeListener;
use Modules\Sirsoft\Jobfit\Listeners\MentoringCleanupListener;
use Modules\Sirsoft\Jobfit\Listeners\PortfolioCleanupListener;

class Module extends AbstractModule
{
    /**
     * 역할 — 멘토 (일반 사용자 역할과 함께 가진다).
     *
     * @return array 역할 정의
     */
    public function getRoles(): array
    {
        return [
            [
                'identifier' => 'sirsoft-jobfit.mentor',
                'name' => ['ko' => '멘토', 'en' => 'Mentor'],
                'description' => ['ko' => '연구직 멘토 — 일반 사용자 권한에 멘토 권한이 더해진다', 'en' => 'Research mentor — member permissions plus mentor permissions'],
            ],
        ];
    }

    /**
     * 훅 리스너.
     *
     * @return array<class-string>
     */
    public function getHookListeners(): array
    {
        return [
            MemberTypeListener::class,
            PortfolioCleanupListener::class,
            MentoringCleanupListener::class,
        ];
    }

    /**
     * 권한 정의 — 멘토 화면, 정부출연연구기관 인턴 공고 관리.
     *
     * @return array 권한 구조
     */
    public function getPermissions(): array
    {
        return [
            'name' => ['ko' => '디딤돌 직무 탐색', 'en' => 'Didimdol Job Explore'],
            'description' => ['ko' => '디딤돌 직무 탐색 모듈 권한', 'en' => 'Didimdol job explore module permissions'],
            'categories' => [
                [
                    'identifier' => 'mentor',
                    'name' => ['ko' => '멘토', 'en' => 'Mentor'],
                    'description' => ['ko' => '멘토 이상 회원 권한', 'en' => 'Mentor-level member permissions'],
                    'permissions' => [
                        [
                            'action' => 'access',
                            'name' => ['ko' => '멘토 화면 이용', 'en' => 'Use mentor features'],
                            'description' => ['ko' => '멘토 이상만 보는 화면(마이페이지 마일리지 등)', 'en' => 'Screens shown only to mentors and above (e.g. My Page mileage)'],
                            'type' => 'user',
                            'roles' => ['admin', 'manager', 'sirsoft-jobfit.mentor'],
                        ],
                    ],
                ],
                [
                    'identifier' => 'internships',
                    'resource_route_key' => 'internship',
                    'name' => ['ko' => '정부출연연구기관 인턴 공고 관리', 'en' => 'Research Internship Postings'],
                    'description' => ['ko' => '수집한 정부출연연구기관 인턴 공고 관리 권한', 'en' => 'Manage collected research institute internship postings'],
                    'permissions' => [
                        [
                            'action' => 'read',
                            'name' => ['ko' => '인턴 공고 조회', 'en' => 'View Postings'],
                            'description' => ['ko' => '수집한 공고 목록 조회', 'en' => 'View collected postings'],
                            'type' => 'admin',
                            'roles' => ['admin', 'manager'],
                        ],
                        [
                            'action' => 'update',
                            'name' => ['ko' => '인턴 공고 수정', 'en' => 'Update Postings'],
                            'description' => ['ko' => '공개 상태·접수 기간 수정, 지금 수집, 수집 설정', 'en' => 'Change visibility and dates, collect now, collection settings'],
                            'type' => 'admin',
                            'roles' => ['admin', 'manager'],
                        ],
                        [
                            'action' => 'delete',
                            'name' => ['ko' => '인턴 공고 삭제', 'en' => 'Delete Postings'],
                            'description' => ['ko' => '수집한 공고 삭제', 'en' => 'Delete collected postings'],
                            'type' => 'admin',
                            'roles' => ['admin'],
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * 관리자 메뉴.
     *
     * @return array 메뉴 정의
     */
    public function getAdminMenus(): array
    {
        return [
            [
                'name' => ['ko' => '정부출연연구기관 인턴 공고', 'en' => 'Research Internships'],
                'slug' => 'sirsoft-jobfit',
                'url' => '/admin/internships',
                'icon' => 'fas fa-briefcase',
                'order' => 26,
                'permission' => 'sirsoft-jobfit.internships.read',
            ],
        ];
    }

    /**
     * 스케줄 — 매일 정부출연연구기관 인턴 공고 수집 · 채용 트렌드 분석.
     *
     * @return array 스케줄 정의
     */
    public function getSchedules(): array
    {
        return [
            [
                'command' => 'sirsoft-jobfit:collect-internships',
                'schedule' => 'daily',
                'description' => '정부출연연구기관 채용 게시판에서 인턴 공고 수집',
                'enabled_config' => null,
            ],
            [
                'command' => 'sirsoft-jobfit:analyze-trends',
                'schedule' => 'daily',
                'description' => '정부출연연구기관 채용 트렌드 분석 (홈 배너·학습 추천)',
                'enabled_config' => null,
            ],
        ];
    }

    /**
     * 설정 기본값 (config/settings/defaults.json).
     *
     * @return array 기본값
     */
    public function getConfigValues(): array
    {
        $path = $this->getSettingsDefaultsPath();
        if ($path === null) {
            return [];
        }

        return json_decode((string) file_get_contents($path), true) ?: [];
    }
}
