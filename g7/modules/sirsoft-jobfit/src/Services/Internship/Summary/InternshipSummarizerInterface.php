<?php

namespace Modules\Sirsoft\Jobfit\Services\Internship\Summary;

/**
 * 공고 원문(본문·첨부 글자)을 읽어 항목별 정리(배열)를 돌려준다
 */
interface InternshipSummarizerInterface
{
    /**
     * @param  string  $document  기관·제목·본문·첨부를 묶은 원문
     * @return array<string, mixed> 정규화 전 결과 (InternshipSummary::normalize 로 다듬는다)
     *
     * @throws InternshipSummaryException
     */
    public function summarize(string $document): array;

    /** 쓸 수 있는 상태인지 (키 설정 등) */
    public function available(): bool;

    /** 결과에 기록할 모델 이름 */
    public function model(): string;
}
