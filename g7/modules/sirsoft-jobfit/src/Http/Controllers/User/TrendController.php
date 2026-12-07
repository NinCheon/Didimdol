<?php

namespace Modules\Sirsoft\Jobfit\Http\Controllers\User;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Api\Base\PublicBaseController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Modules\Sirsoft\Jobfit\Services\LearningService;
use Modules\Sirsoft\Jobfit\Services\TrendService;
use Throwable;

/**
 * 정출연 채용 트렌드(공개)와 학습 추천(공통 공개 · 맞춤 로그인)
 */
class TrendController extends PublicBaseController
{
    public function __construct(
        private TrendService $trends,
        private LearningService $learning,
    ) {
        parent::__construct();
    }

    /**
     * 가장 최근 트렌드 분석 + 누구에게나 맞는 학습 추천.
     */
    public function latest(): JsonResponse
    {
        try {
            $trend = $this->trends->latest();

            return ResponseHelper::success('sirsoft-jobfit::messages.trend.fetched', [
                'trend' => $this->trends->latestView(),
                'learning' => $this->learning->general($trend),
            ]);
        } catch (Throwable $e) {
            Log::error('정출연 트렌드 조회 오류', ['type' => get_class($e), 'error' => $e->getMessage()]);

            return ResponseHelper::error('sirsoft-jobfit::messages.trend.unavailable', 500);
        }
    }

    /**
     * 로그인한 회원에게 맞는 학습 추천 (포트폴리오가 없으면 공통 추천).
     */
    public function learning(Request $request): JsonResponse
    {
        try {
            return ResponseHelper::success('sirsoft-jobfit::messages.trend.learning_fetched', $this->learning->forUser((int) $request->user()->id));
        } catch (Throwable $e) {
            Log::error('맞춤 학습 추천 조회 오류', ['type' => get_class($e), 'error' => $e->getMessage()]);

            return ResponseHelper::error('sirsoft-jobfit::messages.trend.unavailable', 500);
        }
    }
}
