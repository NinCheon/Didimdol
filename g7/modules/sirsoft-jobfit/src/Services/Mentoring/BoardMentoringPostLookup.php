<?php

namespace Modules\Sirsoft\Jobfit\Services\Mentoring;

use Illuminate\Support\Facades\Log;
use Modules\Sirsoft\Board\Repositories\Contracts\PostRepositoryInterface;
use Throwable;

/**
 * sirsoft-board 의 mentoring 게시판에서 질문 글을 읽는다
 *
 * 게시판 모듈의 공개 Repository 인터페이스만 쓴다 (module.json 의 dependencies.modules.sirsoft-board).
 */
class BoardMentoringPostLookup implements MentoringPostLookupInterface
{
    /** 멘토링 게시판 slug */
    public const BOARD_SLUG = 'mentoring';

    public function find(int $postId): ?array
    {
        if (! interface_exists(PostRepositoryInterface::class)) {
            return null;
        }

        try {
            $post = app(PostRepositoryInterface::class)->find(self::BOARD_SLUG, $postId);
        } catch (Throwable $e) {
            Log::error('멘토링 질문 글을 읽지 못했습니다', ['post_id' => $postId, 'error' => $e->getMessage()]);

            return null;
        }
        if ($post === null || $post->deleted_at !== null) {
            return null;
        }

        return [
            'id' => (int) $post->id,
            'user_id' => $post->user_id !== null ? (int) $post->user_id : null,
            'title' => (string) $post->title,
        ];
    }
}
