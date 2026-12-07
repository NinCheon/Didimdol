<?php

namespace Modules\Sirsoft\Jobfit\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Modules\Sirsoft\Jobfit\Services\InternshipService;
use Throwable;

/**
 * 정부출연연구기관 인턴 공고 수집 커맨드 (매일 실행)
 *
 * @example php artisan sirsoft-jobfit:collect-internships
 * @example php artisan sirsoft-jobfit:collect-internships --institute=etri --institute=kriss
 */
class CollectInternshipsCommand extends Command
{
    protected $signature = 'sirsoft-jobfit:collect-internships
                            {--institute=* : 이 기관 코드만 수집 (예: etri)}';

    protected $description = '정부출연연구기관 채용 게시판에서 학부생·학사 대상 인턴 공고를 수집합니다.';

    public function __construct(
        private InternshipService $internshipService,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $only = $this->option('institute') ?: null;

        try {
            $stats = $this->internshipService->collect($only, fn (string $line) => $this->line($line), summarize: true);
        } catch (Throwable $e) {
            // 출하 기본 로그 수준이 error 라 warning 은 기록되지 않는다
            Log::error('정부출연연구기관 인턴 공고 수집 실패', ['error' => $e->getMessage()]);
            $this->error($e->getMessage());

            return Command::FAILURE;
        }

        $this->info(sprintf(
            '게시판 %d곳 (실패 %d · robots 차단 %d) · 공고 %d건 확인 · 후보 %d건 (신규 %d · 기존 %d) · 신규 중 석사·박사 대상 숨김 %d · 학력 미확인 대기 %d · 마감일 새로 확인 %d건',
            $stats['boards'], $stats['failed_boards'], $stats['blocked_boards'], $stats['scanned'], $stats['matched'], $stats['created'], $stats['known'], $stats['ineligible'], $stats['unverified'], $stats['refreshed']
        ));

        $this->info(sprintf('원문 읽음 %d건 · 실패 %d건 · 확인 대기에서 공개 %d건 · 숨김 %d건',
            $stats['content_read'] ?? 0, $stats['content_failed'] ?? 0, $stats['content_published'] ?? 0, $stats['content_hidden'] ?? 0));
        $this->info(sprintf('공고 내용 AI 정리 %d건 · 실패 %d건', $stats['summarized'] ?? 0, $stats['summary_failed'] ?? 0));

        if ($stats['failed_boards'] > 0) {
            // 출하 기본 로그 수준이 error 라 warning 은 기록되지 않는다
            Log::error('정부출연연구기관 인턴 공고 수집: 일부 기관 게시판을 받지 못했습니다', ['failed_boards' => $stats['failed_boards']]);
        }
        if ($stats['boards'] === 0) {

            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}
