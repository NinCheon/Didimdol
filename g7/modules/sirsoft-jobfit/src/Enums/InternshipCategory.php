<?php

namespace Modules\Sirsoft\Jobfit\Enums;

/**
 * 공고 구분 (제목 키워드로 판정)
 *
 * 인턴 세 가지와, 인턴이 아니어도 학사 이하가 지원할 수 있는 일반 채용(job)을 둔다.
 */
enum InternshipCategory: string
{
    /** 연구 인턴 (인턴연구원·연구연수생·학생연구원 등) */
    case Research = 'research';

    /** 체험형·청년 인턴 */
    case Experience = 'experience';

    /** 행정 인턴 */
    case Admin = 'admin';

    /** 일반 채용 — 인턴이 아니지만 학사 이하가 지원할 수 있는 공고 (본문에서 학력 요건을 확인한 것) */
    case Job = 'job';

    /**
     * 구분 라벨을 반환합니다.
     *
     * @return string 다국어 라벨
     */
    public function label(): string
    {
        return __('sirsoft-jobfit::messages.internship.category.'.$this->value);
    }

    /**
     * 인턴이 아닌 일반 채용인지 — 학력 요건을 본문에서 확인해야 올린다.
     */
    public function needsEducationCheck(): bool
    {
        return $this === self::Job;
    }

    /**
     * 허용 값 목록을 반환합니다.
     *
     * @return array<int, string> 구분 값 목록
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
