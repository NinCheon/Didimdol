<?php

namespace Modules\Sirsoft\Jobfit\Services\Portfolio;

/**
 * 포트폴리오 자료(GitHub 글·PDF)를 읽어 정리 결과(배열)를 돌려준다
 */
interface PortfolioAnalyzerInterface
{
    /**
     * @param  string|null  $githubText  GitHub 공개 정보를 정리한 글
     * @param  string|null  $pdfBinary  PDF 파일 내용 (원본 바이트)
     * @return array<string, mixed> 정규화 전 결과 (PortfolioSummary::normalize 로 다듬는다)
     *
     * @throws PortfolioException
     */
    public function analyze(?string $githubText, ?string $pdfBinary): array;

    /** 쓸 수 있는 상태인지 (키 설정 등) — 아니면 자료를 읽기 전에 멈춘다 */
    public function available(): bool;

    /** 결과에 기록할 모델 이름 */
    public function model(): string;
}
