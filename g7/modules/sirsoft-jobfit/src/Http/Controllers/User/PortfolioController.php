<?php

namespace Modules\Sirsoft\Jobfit\Http\Controllers\User;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Api\Base\AuthBaseController;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Modules\Sirsoft\Jobfit\Http\Requests\AnalyzePortfolioRequest;
use Modules\Sirsoft\Jobfit\Http\Resources\InternshipResource;
use Modules\Sirsoft\Jobfit\Http\Resources\PortfolioResource;
use Modules\Sirsoft\Jobfit\Services\Portfolio\PortfolioException;
use Modules\Sirsoft\Jobfit\Services\PortfolioService;

/**
 * 내 포트폴리오 정리 (GitHub · PDF → AI 정리)
 */
class PortfolioController extends AuthBaseController
{
    public function __construct(
        private PortfolioService $service,
    ) {}

    /**
     * 저장된 정리 결과와 추천 공고. 아직 없으면 portfolio 가 null 이다.
     */
    public function show(): JsonResponse
    {
        $portfolio = $this->service->find((int) Auth::id());

        return ResponseHelper::success('sirsoft-jobfit::messages.portfolio.fetched', $this->payload($portfolio));
    }

    /**
     * 자료를 정리합니다. AI 호출이 수십 초 걸릴 수 있어 이 요청만 실행 시간을 늘린다.
     */
    public function analyze(AnalyzePortfolioRequest $request): JsonResponse
    {
        @set_time_limit(180);

        try {
            $result = $this->service->analyze((int) Auth::id(), $request->validated('github_url'), $request->file('pdf'));
        } catch (PortfolioException $e) {
            return ResponseHelper::error($e->getMessageKey(), $e->status, null, $e->getMessageParams());
        }

        return ResponseHelper::success('sirsoft-jobfit::messages.portfolio.analyzed', $this->payload($result['portfolio']) + [
            'added_fields' => $result['added_fields'],
            'prefilled' => (object) $result['prefilled'],
        ]);
    }

    public function destroy(): JsonResponse
    {
        $this->service->delete((int) Auth::id());

        return ResponseHelper::success('sirsoft-jobfit::messages.portfolio.deleted', $this->payload(null));
    }

    /**
     * @return array<string, mixed>
     */
    private function payload($portfolio): array
    {
        $recommendations = [];
        if ($portfolio !== null) {
            foreach ($this->service->recommendations($portfolio) as $row) {
                $recommendations[] = [
                    'internship' => (new InternshipResource($row['internship']))->resolve(request()),
                    'score' => $row['score'],
                    'matched_fields' => $row['matched_fields'],
                    'matched_keywords' => $row['matched_keywords'],
                ];
            }
        }

        return [
            'portfolio' => $portfolio !== null ? (new PortfolioResource($portfolio))->resolve(request()) : null,
            'recommendations' => $recommendations,
            'limits' => ['pdf_max_kb' => AnalyzePortfolioRequest::maxPdfKilobytes()],
        ];
    }
}
