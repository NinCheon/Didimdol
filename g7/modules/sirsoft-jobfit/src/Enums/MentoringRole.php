<?php

namespace Modules\Sirsoft\Jobfit\Enums;

/**
 * 미팅룸에서 보는 사람의 자리
 */
enum MentoringRole: string
{
    /** 질문을 쓴 회원 */
    case Mentee = 'mentee';

    /** 멘토 권한이 있는 회원 (일정이 정해진 멘토이거나, 일정을 제안할 수 있는 멘토) */
    case Mentor = 'mentor';

    /** 그 밖의 회원 — 일정 내용과 미팅룸은 보지 못한다 */
    case Visitor = 'visitor';
}
