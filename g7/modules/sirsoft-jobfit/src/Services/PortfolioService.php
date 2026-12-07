<?php

namespace Modules\Sirsoft\Jobfit\Services;

use Illuminate\Http\UploadedFile;
use Modules\Sirsoft\Jobfit\Models\JobfitInternship;
use Modules\Sirsoft\Jobfit\Models\JobfitPortfolio;
use Modules\Sirsoft\Jobfit\Repositories\Contracts\JobfitPortfolioRepositoryInterface;
use Modules\Sirsoft\Jobfit\Services\Portfolio\GithubPortfolioReader;
use Modules\Sirsoft\Jobfit\Services\Portfolio\PortfolioAnalyzerInterface;
use Modules\Sirsoft\Jobfit\Services\Portfolio\PortfolioException;
use Modules\Sirsoft\Jobfit\Services\Portfolio\PortfolioSummary;

/**
 * 포트폴리오 정리 (GitHub · PDF → AI 정리 → 저장 → 공고 추천)
 *
 * PDF 원본은 저장하지 않는다 — 업로드 임시 파일을 읽어 AI 에 보내고 요청이 끝나면 PHP 가 지운다.
 * 정리 결과의 분야는 자기상태표 관심 분야에 더한다(지우지 않는다) — 공고 추천과 직무 탐색이 같은 기준을 쓰게.
 */
class PortfolioService
{
    /** 추천 공고 수 */
    public const RECOMMEND_LIMIT = 5;

    /** 거의 모든 공고 제목에 들어 있어 맞춰 볼 의미가 없는 말 */
    public const GENERIC_TERMS = ['인턴', '연구', '연구원', '학생', '학생연구원', '연수생', '채용', '모집', '공고', '공개채용', 'intern', 'internship', 'research', 'researcher'];

    public function __construct(
        private JobfitPortfolioRepositoryInterface $portfolios,
        private JobfitService $jobfit,
        private GithubPortfolioReader $github,
        private PortfolioAnalyzerInterface $analyzer,
        private InternshipService $internships,
    ) {}

    public function find(int $userId): ?JobfitPortfolio
    {
        return $this->portfolios->findByUserId($userId);
    }

    /**
     * 자료를 읽어 정리하고 저장합니다. 이전 결과는 새 결과로 바뀐다.
     *
     * @return array{portfolio: JobfitPortfolio, added_fields: list<string>, prefilled: array<string, string>}
     *
     * @throws PortfolioException
     */
    public function analyze(int $userId, ?string $githubUrl, ?UploadedFile $pdf): array
    {
        // 정리할 수 없는 상태면 GitHub·PDF 를 읽기 전에 멈춘다
        if (! $this->analyzer->available()) {
            throw new PortfolioException('not_configured', 503);
        }
        $githubUrl = $githubUrl !== null && trim($githubUrl) !== '' ? trim($githubUrl) : null;
        $githubText = $githubUrl !== null ? $this->github->read($githubUrl) : null;

        $pdfBinary = null;
        if ($pdf !== null) {
            $pdfBinary = @file_get_contents($pdf->getRealPath());
            if (! is_string($pdfBinary) || ! str_starts_with($pdfBinary, '%PDF-')) {
                throw new PortfolioException('pdf_unreadable');
            }
        }

        $summary = PortfolioSummary::normalize($this->analyzer->analyze($githubText, $pdfBinary));
        // 원본 바이트는 여기서 놓는다 (임시 파일은 요청이 끝나면 PHP 가 지운다)
        $pdfBinary = null;

        $portfolio = $this->portfolios->upsertForUser($userId, [
            'github_url' => $githubUrl,
            'pdf_name' => $pdf !== null ? mb_substr($pdf->getClientOriginalName(), 0, 255) : null,
            'summary' => $summary,
            'model' => $this->analyzer->model(),
            'analyzed_at' => now(),
        ]);

        return [
            'portfolio' => $portfolio,
            'added_fields' => $this->addInterestFields($userId, $summary['fields']),
            'prefilled' => $this->prefillMemo($userId, $summary),
        ];
    }

    /**
     * 정리 결과로 비어 있는 자기상태표 메모 칸을 채울 값 (사용자가 적은 칸은 건드리지 않는다).
     *
     * 관심 있는 일 ← 한 줄 소개 · 해 본 경험 ← 경험 목록 · 다음 한 칸 ← 보완할 점 첫째 · 더 알아볼 것 ← 보완할 점 둘째.
     * 길이는 자기상태표 입력 한도(UpsertJobfitProfileRequest)에 맞춘다.
     *
     * @param  array<string, mixed>  $summary  PortfolioSummary::normalize() 결과
     * @return array<string, string> 채울 칸 => 값
     */
    public static function memoFromSummary(array $summary): array
    {
        $experiences = [];
        foreach ((array) ($summary['experiences'] ?? []) as $e) {
            $title = trim((string) ($e['title'] ?? ''));
            if ($title === '') {
                continue;
            }
            $meta = implode(', ', array_filter([trim((string) ($e['role'] ?? '')), trim((string) ($e['period'] ?? ''))]));
            $desc = trim((string) ($e['description'] ?? ''));
            $experiences[] = '· '.$title.($meta !== '' ? ' ('.$meta.')' : '').($desc !== '' ? ' — '.$desc : '');
        }
        $next = array_values(array_filter(array_map('trim', (array) ($summary['next_steps'] ?? []))));

        return array_filter([
            'interest_note' => mb_substr(trim((string) ($summary['headline'] ?? '')), 0, 200),
            'experience_note' => mb_substr(implode("\n", $experiences), 0, 1000),
            'next_step' => mb_substr($next[0] ?? '', 0, 200),
            'explore_note' => mb_substr($next[1] ?? '', 0, 200),
        ], fn (string $v) => $v !== '');
    }

    /**
     * 비어 있는 메모 칸만 정리 결과로 채워 저장합니다.
     *
     * @param  array<string, mixed>  $summary
     * @return array<string, string> 실제로 채운 칸 => 값
     */
    private function prefillMemo(int $userId, array $summary): array
    {
        $profile = $this->jobfit->profileForUser($userId);
        $fill = array_filter(self::memoFromSummary($summary), fn ($v, $key) => trim((string) ($profile->{$key} ?? '')) === '', ARRAY_FILTER_USE_BOTH);
        if ($fill !== []) {
            $this->jobfit->updateProfile($userId, $fill);
        }

        return $fill;
    }

    /**
     * 정리 결과를 지웁니다 (자기상태표 관심 분야는 그대로 둔다 — 사용자가 직접 고친 값일 수 있다).
     */
    public function delete(int $userId): bool
    {
        return $this->portfolios->deleteForUser($userId);
    }

    /**
     * 정리 결과와 잘 맞는 접수 중 공고.
     *
     * 점수: 분야 일치 3점 + 키워드·기술이 공고 제목에 있으면 1점씩. 0점 공고는 추천하지 않는다.
     *
     * @return list<array{internship: JobfitInternship, score: int, matched_fields: list<string>, matched_keywords: list<string>}>
     */
    public function recommendations(JobfitPortfolio $portfolio): array
    {
        return self::rank($portfolio->summary ?? [], $this->internships->openForRecommendation(), self::RECOMMEND_LIMIT);
    }

    /**
     * 점수 계산 (DB 없이 검증할 수 있게 분리).
     *
     * @param  array<string, mixed>  $summary  정리 결과
     * @param  iterable<JobfitInternship>  $candidates  후보 공고
     * @return list<array{internship: JobfitInternship, score: int, matched_fields: list<string>, matched_keywords: list<string>}>
     */
    public static function rank(array $summary, iterable $candidates, int $limit): array
    {
        $fields = is_array($summary['fields'] ?? null) ? $summary['fields'] : [];
        $terms = [];
        foreach (array_merge(is_array($summary['keywords'] ?? null) ? $summary['keywords'] : [], array_column(is_array($summary['skills'] ?? null) ? $summary['skills'] : [], 'name')) as $term) {
            $term = trim((string) $term);
            // 한 글자·너무 흔한 말은 제목과 우연히 겹치기 쉽다
            if (mb_strlen($term) >= 2 && ! in_array(mb_strtolower($term), self::GENERIC_TERMS, true)) {
                $terms[mb_strtolower($term)] = $term;
            }
        }

        $ranked = [];
        foreach ($candidates as $internship) {
            $matchedFields = array_values(array_intersect($fields, $internship->fields ?? []));
            $title = mb_strtolower((string) $internship->title);
            $matchedKeywords = [];
            foreach ($terms as $lower => $original) {
                if (str_contains($title, $lower)) {
                    $matchedKeywords[] = $original;
                }
            }
            $score = count($matchedFields) * 3 + count($matchedKeywords);
            if ($score > 0) {
                $ranked[] = ['internship' => $internship, 'score' => $score, 'matched_fields' => $matchedFields, 'matched_keywords' => array_slice($matchedKeywords, 0, 5)];
            }
        }

        // 점수 높은 순, 같으면 마감 임박순(후보가 이미 그 순서다 — 안정 정렬)
        usort($ranked, fn ($a, $b) => $b['score'] <=> $a['score']);

        return array_slice($ranked, 0, $limit);
    }

    /**
     * 자기상태표 관심 분야에 정리 결과의 분야를 더합니다.
     *
     * @param  list<string>  $fields  정리 결과 분야
     * @return list<string> 새로 더한 분야
     */
    private function addInterestFields(int $userId, array $fields): array
    {
        if ($fields === []) {
            return [];
        }
        // 자기상태표가 없으면 화면과 같은 기본값으로 만든 뒤 더한다
        $profile = $this->jobfit->profileForUser($userId);
        $current = is_array($profile->interest_fields) ? $profile->interest_fields : [];
        $added = array_values(array_diff($fields, $current));
        if ($added !== []) {
            $this->jobfit->updateProfile($userId, ['interest_fields' => array_values(array_unique(array_merge($current, $added)))]);
        }

        return $added;
    }
}
