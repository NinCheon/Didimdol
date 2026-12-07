<?php

namespace Modules\Sirsoft\Jobfit\Console\Commands;

use Illuminate\Console\Command;
use Modules\Sirsoft\Jobfit\Services\InternshipService;

/**
 * 원문을 아직 읽지 않은 공고의 상세 본문·첨부 파일을 읽어 저장합니다 (밀린 공고 채우기용).
 *
 * 매일 수집이 새 공고를 읽으므로 평소에는 필요 없다. 기관 홈페이지에 직접 요청하므로 요청 간격을 지킨다.
 */
class ReadInternshipContentsCommand extends Command
{
    protected $signature = 'sirsoft-jobfit:read-internships {--limit=200 : 한 번에 읽을 공고 수}';

    protected $description = '정부출연연구기관 공고의 상세 본문과 첨부 파일(PDF·HWP 등)을 읽어 저장합니다.';

    public function __construct(
        private InternshipService $internshipService,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $stats = $this->internshipService->readContents(max(1, (int) $this->option('limit')), fn (string $line) => $this->line($line));

        $this->info(sprintf('원문 읽음 %d건 · 실패 %d건 · 확인 대기에서 공개 %d건 · 숨김 %d건', $stats['read'], $stats['failed'], $stats['published'], $stats['hidden']));

        return Command::SUCCESS;
    }
}
