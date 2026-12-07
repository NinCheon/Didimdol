<?php

namespace Modules\Sirsoft\Jobfit\Services\Internship;

use Carbon\CarbonImmutable;
use Modules\Sirsoft\Jobfit\DTO\InternshipCandidate;
use Modules\Sirsoft\Jobfit\Enums\InternshipCategory;
use Modules\Sirsoft\Jobfit\Enums\InternshipStatus;
use Modules\Sirsoft\Jobfit\Models\JobfitInternship;
use Modules\Sirsoft\Jobfit\Repositories\Contracts\JobfitInternshipRepositoryInterface;

/**
 * 정부출연연구기관 채용 공고 수집기 — 학사 이하가 지원할 수 있는 공고만 올린다
 *
 * 1) 기관별 채용 게시판 목록(InstituteBoards)에서 인턴·일반 채용 공고를 고른다 (제목 분류)
 * 2) 상세 본문에서 학력 요건을 본다(EducationEligibility)
 *    - 학사 이하 지원 가능 → 자동 공개 설정대로
 *    - 석사·박사만 받음 → 숨김으로 저장 (다음 수집 때 다시 읽지 않게, 관리자가 다시 보이게 할 수 있다)
 *    - 판정 불가 → 인턴은 자동 공개 설정대로, 일반 채용은 관리자 확인 대기
 * 3) 접수 기간은 목록 줄 → 제목 → 상세 본문 순서로 찾는다
 * 4) 잡알리오(공공기관 채용정보시스템)에서 같은 기관 공고를 찾아 기관 게시판에 없는 것을 더한다 (AlioSource)
 * 5) 마감일을 아직 못 찾은 최근 공고는 하루 한 번 상세를 다시 확인한다
 *
 * 모든 요청 전에 robots.txt 를 확인하고, 수집기 이름을 숨기지 않는다. 막힌 곳은 건너뛴다.
 * 이미 저장된 공고의 공개 상태·관리자가 입력한 마감일은 덮어쓰지 않는다.
 */
class InternshipCollector
{
    /** 요청 사이 간격 (마이크로초) */
    protected int $delayMicros = 300_000;

    public function __construct(
        private InstituteBoardSource $source,
        private RobotsPolicy $robots,
        private PageFetcher $fetcher,
        private InternshipClassifier $classifier,
        private ApplyPeriodParser $periodParser,
        private TargetDetector $targetDetector,
        private JobfitInternshipRepositoryInterface $repository,
        private EducationEligibility $education,
        private AlioSource $alio,
    ) {}

    /**
     * 요청 간격을 바꿉니다 (테스트용).
     */
    public function setDelayMicros(int $micros): void
    {
        $this->delayMicros = max(0, $micros);
    }

    /**
     * 수집을 실행합니다.
     *
     * @param  array<int, string>|null  $only  이 기관 코드만 (null = 전체)
     * @param  bool  $autoPublish  새 공고를 바로 공개할지
     * @param  int  $expireDays  마감일을 모르는 공고의 노출 일수 (재확인 대상 범위)
     * @param  callable(string): void|null  $progress  진행 메시지 콜백
     * @return array{boards: int, failed_boards: int, blocked_boards: int, scanned: int, matched: int, created: int, known: int, refreshed: int, ineligible: int, unverified: int} 통계
     */
    public function collect(?array $only, bool $autoPublish, int $expireDays, ?callable $progress = null): array
    {
        $stats = ['boards' => 0, 'failed_boards' => 0, 'blocked_boards' => 0, 'scanned' => 0, 'matched' => 0, 'created' => 0, 'known' => 0, 'refreshed' => 0, 'ineligible' => 0, 'unverified' => 0, 'alio_created' => 0, 'alio_failed' => 0];

        foreach (InstituteBoards::BOARDS as $code => $boards) {
            if ($only !== null && ! in_array($code, $only, true)) {
                continue;
            }
            foreach ($boards as $board) {
                if (! $this->robots->allows($board['list'])) {
                    $stats['blocked_boards']++;
                    $progress && $progress("! {$code} robots.txt 가 목록 수집을 허용하지 않아 건너뜀");

                    continue;
                }
                $rows = $this->source->read($code, $board);
                $this->pause();
                if ($rows === null) {
                    $stats['failed_boards']++;
                    $progress && $progress("! {$code} 목록을 받지 못함: {$board['list']}");

                    continue;
                }
                $stats['boards']++;

                foreach ($rows as $row) {
                    $stats['scanned']++;
                    $candidate = $row['candidate'];
                    $category = $this->classifier->classify($candidate->title);
                    if ($category === null) {
                        continue;
                    }
                    $stats['matched']++;

                    if ($this->repository->findBySource($candidate->source, $candidate->sourceKey) !== null) {
                        $stats['known']++;

                        continue;
                    }

                    // 목록에 날짜가 없는 게시판(예: 생기원)은 지난 공고도 「오늘 올라온 공고」 처럼 보이므로 관리자 확인을 거친다
                    $publish = $autoPublish && $row['dated'];
                    [$record, $eligible] = $this->buildRecord($code, $candidate, $row['period'], $category, $board['detail'], $publish);
                    $this->repository->create($record);
                    $stats['created']++;
                    if ($eligible === false) {
                        $stats['ineligible']++;
                        $progress && $progress("- {$candidate->instituteName} | {$candidate->title} (석사·박사 대상 — 숨김)");
                    } elseif ($eligible === null && $category->needsEducationCheck()) {
                        $stats['unverified']++;
                        $progress && $progress("? {$candidate->instituteName} | {$candidate->title} (학력 요건 미확인 — 확인 대기)");
                    } else {
                        $progress && $progress("+ {$candidate->instituteName} | {$candidate->title}");
                    }
                }
            }
        }

        $this->collectAlio($only, $autoPublish, $stats, $progress);

        $stats['refreshed'] = $this->refreshMissingDeadlines($expireDays, $progress);

        return $stats;
    }

    /**
     * 잡알리오에서 기관별 공고를 찾아 더합니다.
     *
     * 기관 게시판에서 이미 넣은 공고(같은 기관·비슷한 날짜·같은 제목)는 건너뛴다.
     *
     * @param  array<int, string>|null  $only
     * @param  array<string, int>  $stats
     */
    private function collectAlio(?array $only, bool $autoPublish, array &$stats, ?callable $progress): void
    {
        foreach (InstituteCatalog::INSTITUTES as $code => $institute) {
            if ($only !== null && ! in_array($code, $only, true)) {
                continue;
            }
            $listUrl = AlioSource::listUrl($institute['name']);
            if (! $this->robots->allows($listUrl)) {
                $progress && $progress('! 잡알리오 robots.txt 가 목록 수집을 허용하지 않아 건너뜀');

                return;
            }
            $rows = $this->alio->search($institute['name']);
            $this->pause();
            if ($rows === null) {
                $stats['alio_failed']++;
                $progress && $progress("! 잡알리오 {$code} 목록을 받지 못함");

                continue;
            }

            $recent = null;
            foreach ($rows as $row) {
                /** @var InternshipCandidate $candidate */
                $candidate = $row['candidate'];
                if (InstituteCatalog::codeFor($row['institute']) !== $code) {
                    continue; // 다른 기관 공고 제목에 기관명이 들어간 경우
                }
                $stats['scanned']++;
                $category = $this->classifier->classify($candidate->title);
                if ($category === null) {
                    continue;
                }
                $stats['matched']++;
                if ($this->repository->findBySource($candidate->source, $candidate->sourceKey) !== null) {
                    $stats['known']++;

                    continue;
                }
                $recent ??= $this->repository->recentTitlesForInstitute($code, $candidate->postedOn->subDays(60), 200);
                if (self::alreadyCollected($candidate, $recent)) {
                    $stats['known']++;

                    continue;
                }

                $record = $this->alioRecord($code, $candidate, $row['period'], $category, $autoPublish);
                $this->repository->create($record);
                $stats['created']++;
                $stats['alio_created']++;
                $progress && $progress("+ (잡알리오) {$candidate->instituteName} | {$candidate->title}");
            }
        }
    }

    /**
     * 같은 기관이 비슷한 때(±14일) 같은 제목으로 올린 공고가 이미 있는지.
     *
     * @param  iterable<JobfitInternship>  $recent
     */
    public static function alreadyCollected(InternshipCandidate $candidate, iterable $recent): bool
    {
        $title = self::normalizeTitle($candidate->title);
        foreach ($recent as $existing) {
            $posted = $existing->posted_on instanceof \DateTimeInterface ? CarbonImmutable::instance($existing->posted_on) : null;
            if ($posted !== null && abs($posted->diffInDays($candidate->postedOn)) > 14) {
                continue;
            }
            $other = self::normalizeTitle((string) $existing->title);
            if ($other === '' || $title === '') {
                continue;
            }
            if ($other === $title || str_contains($other, $title) || str_contains($title, $other)) {
                return true;
            }
        }

        return false;
    }

    /**
     * 제목 비교용 — 괄호 안 기관명·공백·기호를 지운다.
     */
    public static function normalizeTitle(string $title): string
    {
        $title = preg_replace('/\[[^\]]*\]|\([^)]*\)|【[^】]*】/u', '', $title) ?? $title;
        $title = preg_replace('/[^\p{L}\p{N}]+/u', '', $title) ?? $title;

        return mb_strtolower($title);
    }

    /**
     * 잡알리오 공고 레코드 — 상세의 「학력정보」 칸으로 학사 이하 지원 가능 여부를 본다.
     *
     * @param  array{start: CarbonImmutable|null, end: CarbonImmutable}|null  $period
     * @return array<string, mixed>
     */
    private function alioRecord(string $code, InternshipCandidate $row, ?array $period, InternshipCategory $category, bool $autoPublish): array
    {
        $institute = InstituteCatalog::get($code);
        $record = [
            'source' => $row->source,
            'source_key' => $row->sourceKey,
            'institute_code' => $code,
            'institute_name' => $institute['name'] ?? $row->instituteName,
            'title' => mb_substr($row->title, 0, 300),
            'category' => $category->value,
            'fields' => $institute['fields'] ?? [],
            'targets' => [],
            'region' => $institute['region'] ?? null,
            'posted_on' => $row->postedOn->toDateString(),
            'source_url' => mb_substr($row->sourceUrl, 0, 500),
            'original_url' => null,
            'status' => ($autoPublish ? InternshipStatus::Published : InternshipStatus::Pending)->value,
            'detail_checked_at' => CarbonImmutable::now(),
        ];
        if ($period !== null) {
            $record['apply_start_on'] = $period['start']?->toDateString();
            $record['apply_end_on'] = $period['end']->toDateString();
            $record['deadline_origin'] = 'list';
        }

        $eligible = null;
        if ($this->robots->allows($row->sourceUrl)) {
            $detail = $this->alio->detail($row->sourceUrl);
            $this->pause();
            if ($detail !== null) {
                $eligible = $detail['eligible'] ?? $this->education->allowsBachelorOrBelow($detail['text']);
                $targets = $this->targetDetector->detect($detail['text']);
                if ($targets !== []) {
                    $record['targets'] = $targets;
                }
            }
        }

        if ($eligible === false) {
            $record['status'] = InternshipStatus::Hidden->value;
        } elseif ($eligible === null && $category->needsEducationCheck()) {
            $record['status'] = InternshipStatus::Pending->value;
        }

        return $record;
    }

    /**
     * 새 공고 레코드를 만듭니다.
     *
     * @param  array{start: CarbonImmutable|null, end: CarbonImmutable}|null  $listPeriod  목록 줄에서 찾은 접수 기간
     * @return array{0: array<string, mixed>, 1: bool|null} [저장할 값, 학사 이하 지원 가능 여부]
     */
    private function buildRecord(string $code, InternshipCandidate $row, ?array $listPeriod, InternshipCategory $category, bool $readDetail, bool $autoPublish): array
    {
        $institute = InstituteCatalog::get($code);

        $record = [
            'source' => $row->source,
            'source_key' => $row->sourceKey,
            'institute_code' => $code,
            'institute_name' => $institute['name'] ?? $row->instituteName,
            'title' => mb_substr($row->title, 0, 300),
            'category' => $category->value,
            'fields' => $institute['fields'] ?? [],
            'targets' => [],
            'region' => $institute['region'] ?? null,
            'posted_on' => $row->postedOn->toDateString(),
            'source_url' => mb_substr($row->sourceUrl, 0, 500),
            'original_url' => null,
            'status' => ($autoPublish ? InternshipStatus::Published : InternshipStatus::Pending)->value,
        ];

        [$period, $origin] = $listPeriod !== null
            ? [$listPeriod, 'list']
            : [$this->periodParser->parse($row->title, requireLabel: false), 'title'];
        if ($period !== null) {
            $record['apply_start_on'] = $period['start']?->toDateString();
            $record['apply_end_on'] = $period['end']->toDateString();
            $record['deadline_origin'] = $origin;
        }

        $eligible = null;
        if (! $readDetail) {
            $record['detail_checked_at'] = CarbonImmutable::now();
        } else {
            [$found, $eligible] = $this->readOriginal($row->sourceUrl, $period === null);
            $record = array_merge($record, $found);
        }

        // 학력 요건: 대학원 학위만 받으면 숨김, 일반 채용인데 확인하지 못했으면 관리자 확인 대기
        if ($eligible === false) {
            $record['status'] = InternshipStatus::Hidden->value;
        } elseif ($eligible === null && $category->needsEducationCheck()) {
            $record['status'] = InternshipStatus::Pending->value;
        }

        return [$record, $eligible];
    }

    /**
     * 공고 상세 페이지에서 접수 기간·지원 대상·학력 요건을 읽습니다.
     *
     * @param  bool  $wantPeriod  접수 기간도 찾을지
     * @return array{0: array<string, mixed>, 1: bool|null} [찾은 값 (+ detail_checked_at), 학사 이하 지원 가능 여부]
     */
    private function readOriginal(?string $url, bool $wantPeriod): array
    {
        $found = ['detail_checked_at' => CarbonImmutable::now()];
        if ($url === null || ! $this->robots->allows($url)) {
            return [$found, null];
        }

        $html = $this->fetcher->get($url);
        $this->pause();
        if ($html === null) {
            return [$found, null];
        }
        $text = PageFetcher::plainText($html);

        if ($wantPeriod && ($period = $this->periodParser->parse($text)) !== null) {
            $found['apply_start_on'] = $period['start']->toDateString();
            $found['apply_end_on'] = $period['end']->toDateString();
            $found['deadline_origin'] = 'page';
        }

        $targets = $this->targetDetector->detect($text);
        if ($targets !== []) {
            $found['targets'] = $targets;
        }

        return [$found, $this->education->allowsBachelorOrBelow($text)];
    }

    /**
     * 마감일을 못 찾은 최근 공고의 원문을 다시 확인합니다 (기관이 본문을 나중에 올리는 경우).
     *
     * @return int 마감일을 새로 찾은 건수
     */
    private function refreshMissingDeadlines(int $expireDays, ?callable $progress): int
    {
        $now = CarbonImmutable::now();
        $targets = $this->repository->findMissingDeadline($now->subDays($expireDays)->startOfDay(), $now->subHours(20), 20);
        $found = 0;

        /** @var JobfitInternship $internship */
        foreach ($targets as $internship) {
            $board = InstituteBoards::BOARDS[$internship->institute_code][0] ?? null;
            if ($board !== null && ! $board['detail']) {
                continue;
            }
            [$values] = $this->readOriginal($internship->original_url ?? $internship->source_url, true);
            if (! empty($internship->targets)) {
                unset($values['targets']);
            }
            $this->repository->update($internship, $values);
            if (isset($values['apply_end_on'])) {
                $found++;
                $progress && $progress("~ {$internship->institute_name} | {$internship->title} → {$values['apply_end_on']}");
            }
        }

        return $found;
    }

    private function pause(): void
    {
        if ($this->delayMicros > 0) {
            usleep($this->delayMicros);
        }
    }
}
