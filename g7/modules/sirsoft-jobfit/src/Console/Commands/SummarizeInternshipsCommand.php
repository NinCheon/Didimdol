<?php

namespace Modules\Sirsoft\Jobfit\Console\Commands;

use Illuminate\Console\Command;
use Modules\Sirsoft\Jobfit\Services\InternshipService;

/**
 * 공개 공고의 본문·첨부 글자를 Claude 로 정리해 저장합니다 (밀린 공고 채우기·특정 공고 다시 정리용).
 *
 * 매일 수집이 새 공고를 정리하므로 평소에는 필요 없다. 건마다 Claude 비용이 든다.
 *
 * @example php artisan sirsoft-jobfit:summarize-internships --limit=10
 * @example php artisan sirsoft-jobfit:summarize-internships --id=56 --force
 */
class SummarizeInternshipsCommand extends Command
{
    protected $signature = 'sirsoft-jobfit:summarize-internships
                            {--limit=50 : 한 번에 정리할 공고 수}
                            {--id=* : 이 공고만 (번호)}
                            {--force : 이미 정리한 공고도 다시 정리}';

    protected $description = '정부출연연구기관 공고의 본문·첨부 내용을 AI(Claude)로 항목별로 정리해 저장합니다.';

    public function __construct(
        private InternshipService $internshipService,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $ids = array_values(array_filter(array_map('intval', (array) $this->option('id')), fn (int $id) => $id > 0));
        $stats = $this->internshipService->summarizeContents(
            max(1, (int) $this->option('limit')),
            $ids,
            (bool) $this->option('force'),
            fn (string $line) => $this->line($line),
        );

        $this->info(sprintf('AI 정리 %d건 · 실패 %d건 · 정리할 내용 없음 %d건', $stats['summarized'], $stats['failed'], $stats['skipped']));

        return Command::SUCCESS;
    }
}
