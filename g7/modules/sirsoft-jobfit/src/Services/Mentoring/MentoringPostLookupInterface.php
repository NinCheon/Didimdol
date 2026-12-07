<?php

namespace Modules\Sirsoft\Jobfit\Services\Mentoring;

/**
 * 멘토링 게시판 질문 글 조회 — 미팅룸은 질문 글 하나에 하나이고, 멘티는 그 글을 쓴 회원이다
 */
interface MentoringPostLookupInterface
{
    /**
     * 멘토링 게시판의 질문 글을 찾습니다. 없거나 지워졌으면 null.
     *
     * @return array{id: int, user_id: int|null, title: string}|null
     */
    public function find(int $postId): ?array;
}
