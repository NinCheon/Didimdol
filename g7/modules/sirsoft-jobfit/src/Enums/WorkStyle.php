<?php

namespace Modules\Sirsoft\Jobfit\Enums;

/**
 * AI 직무검사 작업 방식 유형 — 디딤돌 AI 엔진의 성향(style_share) 키와 같은 어휘다.
 *
 * 순서가 동점일 때의 대표 유형 우선순위다 (검사 화면의 결과 계산과 같다).
 */
enum WorkStyle: string
{
    /** 자료 속에서 이유를 찾는 탐구형 */
    case Analyze = 'analyze';

    /** 손으로 만들고 시험하는 구현형 */
    case Make = 'make';

    /** 사람과 생각을 잇는 협업형 */
    case Talk = 'talk';

    /** 복잡한 일을 정리하는 구조형 */
    case Plan = 'plan';

    /**
     * 허용 값 목록을 반환합니다.
     *
     * @return array<int, string> 유형 값 목록
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
