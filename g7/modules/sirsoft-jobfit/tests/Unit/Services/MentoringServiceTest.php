<?php

namespace Modules\Sirsoft\Jobfit\Tests\Unit\Services;

use App\Contracts\Extension\CacheInterface;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Mockery;
use Mockery\MockInterface;
use Modules\Sirsoft\Jobfit\Enums\MentoringRole;
use Modules\Sirsoft\Jobfit\Enums\MentoringRoomStatus;
use Modules\Sirsoft\Jobfit\Enums\MentoringSlotStatus;
use Modules\Sirsoft\Jobfit\Http\Requests\ProposeMentoringSlotRequest;
use Modules\Sirsoft\Jobfit\Models\JobfitMentoringMessage;
use Modules\Sirsoft\Jobfit\Models\JobfitMentoringRoom;
use Modules\Sirsoft\Jobfit\Models\JobfitMentoringSlot;
use Modules\Sirsoft\Jobfit\Repositories\Contracts\JobfitMentoringRepositoryInterface;
use Modules\Sirsoft\Jobfit\Services\MemberTypeService;
use Modules\Sirsoft\Jobfit\Services\Mentoring\MentoringException;
use Modules\Sirsoft\Jobfit\Services\Mentoring\MentoringPostLookupInterface;
use Modules\Sirsoft\Jobfit\Services\MentoringService;
use Modules\Sirsoft\Jobfit\Tests\ModuleTestCase;

/**
 * 멘토링 미팅룸 — 자리 판정 · 멘토 자리 맡기 · 일정 제안/수락/거절/취소 · 입장 · 신호 · 메시지
 *
 * 질문을 쓴 회원(멘티) = 1, 멘토 권한 회원 = 2·3, 일반 회원 = 4.
 */
class MentoringServiceTest extends ModuleTestCase
{
    private const MENTEE = 1;

    private const MENTOR = 2;

    private const OTHER_MENTOR = 3;

    private const MEMBER = 4;

    /** @var JobfitMentoringRepositoryInterface&MockInterface */
    private $repo;

    /** @var MentoringPostLookupInterface&MockInterface */
    private $posts;

    /** @var array<string, mixed> */
    private array $cacheStore = [];

    private MentoringService $service;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.timezone' => 'UTC', 'app.default_user_timezone' => 'Asia/Seoul']);

        $this->repo = Mockery::mock(JobfitMentoringRepositoryInterface::class);
        $this->posts = Mockery::mock(MentoringPostLookupInterface::class);
        $members = Mockery::mock(MemberTypeService::class);
        $members->shouldReceive('isMentorOrAbove')->andReturnUsing(fn (User $u) => in_array((int) $u->id, [self::MENTOR, self::OTHER_MENTOR], true));

        $store = &$this->cacheStore;
        $cache = Mockery::mock(CacheInterface::class);
        $cache->shouldReceive('get')->andReturnUsing(function (string $key, mixed $default = null) use (&$store) {
            return $store[$key] ?? $default;
        });
        $cache->shouldReceive('put')->andReturnUsing(function (string $key, mixed $value) use (&$store) {
            $store[$key] = $value;

            return true;
        });

        $this->service = new MentoringService($this->repo, $this->posts, $members, $cache);
    }

    private function user(int $id, string $name = ''): User
    {
        $user = new User;
        $user->forceFill(['id' => $id, 'name' => $name ?: 'user'.$id, 'nickname' => null]);

        return $user;
    }

    private function room(?int $mentorId = null, ?CarbonImmutable $scheduledAt = null): JobfitMentoringRoom
    {
        $room = new JobfitMentoringRoom;
        $room->forceFill([
            'id' => 10,
            'post_id' => 77,
            'mentee_user_id' => self::MENTEE,
            'mentor_user_id' => $mentorId,
            'status' => ($mentorId !== null ? MentoringRoomStatus::Confirmed : MentoringRoomStatus::Scheduling)->value,
            'scheduled_at' => $scheduledAt,
            'duration_minutes' => 60,
        ]);
        $room->setRelation('mentee', $this->user(self::MENTEE, '새싹'));
        $room->setRelation('mentor', $mentorId !== null ? $this->user($mentorId, '김멘토') : null);

        return $room;
    }

    private function slot(int $id, int $by, MentoringRole $role, CarbonImmutable $at, MentoringSlotStatus $status = MentoringSlotStatus::Proposed): JobfitMentoringSlot
    {
        $slot = new JobfitMentoringSlot;
        $slot->forceFill(['id' => $id, 'room_id' => 10, 'proposed_by' => $by, 'proposer_role' => $role->value, 'starts_at' => $at, 'status' => $status->value]);
        $slot->setRelation('proposer', $this->user($by));

        return $slot;
    }

    private function assertMentoringError(string $reason, int $status, callable $fn): void
    {
        try {
            $fn();
            $this->fail('MentoringException 이 나야 한다: '.$reason);
        } catch (MentoringException $e) {
            $this->assertSame($reason, $e->reason);
            $this->assertSame($status, $e->status);
            $this->assertSame('sirsoft-jobfit::messages.mentoring.errors.'.$reason, $e->getMessageKey());
        }
    }

    // ------------------------------------------------------------------ 자리

    public function test_질문_작성자는_멘티이고_멘토_자리가_비면_멘토_권한_회원이_모두_멘토_자리다(): void
    {
        $room = $this->room();
        $this->assertSame(MentoringRole::Mentee, $this->service->roleOf($room, $this->user(self::MENTEE)));
        $this->assertSame(MentoringRole::Mentor, $this->service->roleOf($room, $this->user(self::MENTOR)));
        $this->assertSame(MentoringRole::Mentor, $this->service->roleOf($room, $this->user(self::OTHER_MENTOR)));
        $this->assertSame(MentoringRole::Visitor, $this->service->roleOf($room, $this->user(self::MEMBER)));
    }

    public function test_멘토가_정해지면_그_멘토만_멘토이고_다른_멘토는_방문자다(): void
    {
        $room = $this->room(self::MENTOR, CarbonImmutable::now()->addDay());
        $this->assertSame(MentoringRole::Mentor, $this->service->roleOf($room, $this->user(self::MENTOR)));
        $this->assertSame(MentoringRole::Visitor, $this->service->roleOf($room, $this->user(self::OTHER_MENTOR)));
        $this->assertTrue($this->service->isParticipant($room, $this->user(self::MENTOR)));
        $this->assertFalse($this->service->isParticipant($room, $this->user(self::OTHER_MENTOR)));
    }

    public function test_질문_글이_없거나_작성자를_모르면_404(): void
    {
        $this->posts->shouldReceive('find')->with(5)->andReturn(null);
        $this->posts->shouldReceive('find')->with(6)->andReturn(['id' => 6, 'user_id' => null, 'title' => '비회원 글']);
        $this->assertMentoringError('post_not_found', 404, fn () => $this->service->roomForPost(5));
        $this->assertMentoringError('post_not_found', 404, fn () => $this->service->roomForPost(6));
    }

    public function test_처음_열면_질문_작성자를_멘티로_방을_만든다(): void
    {
        $room = $this->room();
        $this->posts->shouldReceive('find')->with(77)->andReturn(['id' => 77, 'user_id' => self::MENTEE, 'title' => '질문']);
        $this->repo->shouldReceive('firstOrCreateRoom')->once()->with(77, self::MENTEE)->andReturn($room);
        $this->repo->shouldReceive('loadParticipants')->once()->with($room)->andReturn($room);

        $this->assertSame($room, $this->service->roomForPost(77));
    }

    // ------------------------------------------------------------------ 일정 제안

    public function test_방문자는_제안할_수_없고_확정된_방에도_제안할_수_없다(): void
    {
        $at = CarbonImmutable::now()->addDays(2);
        $this->assertMentoringError('forbidden', 403, fn () => $this->service->propose($this->room(), $this->user(self::MEMBER), $at));
        $this->assertMentoringError('already_confirmed', 409, fn () => $this->service->propose($this->room(self::MENTOR, $at), $this->user(self::MENTEE), $at));
    }

    public function test_답을_기다리는_제안은_한_사람당_3개까지(): void
    {
        $this->repo->shouldReceive('countOpenSlotsBy')->with(10, self::MENTEE)->andReturn(MentoringService::MAX_OPEN_SLOTS);
        $this->assertMentoringError('too_many_slots', 422, fn () => $this->service->propose($this->room(), $this->user(self::MENTEE), CarbonImmutable::now()->addDay()));
    }

    public function test_멘토가_빈_방에_시간을_내면_그_방의_멘토가_되어_바로_들어갈_수_있다(): void
    {
        $room = $this->room();
        $this->repo->shouldReceive('countOpenSlotsBy')->andReturn(0);
        $this->repo->shouldReceive('claimMentor')->once()->with($room, self::MENTOR)->andReturnUsing(function (JobfitMentoringRoom $r) {
            $r->mentor_user_id = self::MENTOR;

            return $r;
        });
        $this->repo->shouldReceive('loadParticipants')->andReturnUsing(fn (JobfitMentoringRoom $r) => $r);
        $this->repo->shouldReceive('createSlot')->once()->with(Mockery::on(fn (array $d) => $d['proposer_role'] === 'mentor' && $d['proposed_by'] === self::MENTOR))->andReturn(new JobfitMentoringSlot);

        $this->service->propose($room, $this->user(self::MENTOR), CarbonImmutable::now()->addHour());

        $this->assertSame(self::MENTOR, $room->mentor_user_id);
        $this->assertSame(MentoringRole::Mentor, $this->service->roleOf($room, $this->user(self::MENTOR)));
        $this->assertSame(MentoringRole::Visitor, $this->service->roleOf($room, $this->user(self::OTHER_MENTOR)));
    }

    public function test_멘티가_제안하면_제안한_쪽을_멘티로_UTC_시각으로_저장한다(): void
    {
        $at = CarbonImmutable::parse('2026-12-20 19:00', 'Asia/Seoul');
        $this->repo->shouldReceive('countOpenSlotsBy')->andReturn(0);
        $this->repo->shouldReceive('createSlot')->once()->with(Mockery::on(function (array $data) {
            return $data['room_id'] === 10
                && $data['proposed_by'] === self::MENTEE
                && $data['proposer_role'] === 'mentee'
                && $data['status'] === 'proposed'
                && $data['starts_at']->format('Y-m-d H:i e') === '2026-12-20 10:00 UTC';
        }))->andReturn(new JobfitMentoringSlot);

        $this->service->propose($this->room(), $this->user(self::MENTEE), $at);
    }

    // ------------------------------------------------------------------ 수락

    public function test_멘티가_낸_제안은_멘토가_수락하고_수락한_멘토가_그_방의_멘토가_된다(): void
    {
        $room = $this->room();
        $slot = $this->slot(5, self::MENTEE, MentoringRole::Mentee, CarbonImmutable::now()->addDay());
        $this->repo->shouldReceive('findSlot')->with(10, 5)->andReturn($slot);
        $this->repo->shouldReceive('confirm')->once()->with($room, $slot, self::OTHER_MENTOR, self::OTHER_MENTOR)->andReturn($room);
        $this->repo->shouldReceive('loadParticipants')->andReturn($room);

        $this->service->accept($room, $this->user(self::OTHER_MENTOR), 5);
    }

    public function test_멘토가_낸_제안은_멘티만_수락하고_제안한_멘토가_그_방의_멘토가_된다(): void
    {
        $room = $this->room();
        $slot = $this->slot(6, self::MENTOR, MentoringRole::Mentor, CarbonImmutable::now()->addDay());
        $this->repo->shouldReceive('findSlot')->with(10, 6)->andReturn($slot);
        $this->repo->shouldReceive('confirm')->once()->with($room, $slot, self::MENTOR, self::MENTEE)->andReturn($room);
        $this->repo->shouldReceive('loadParticipants')->andReturn($room);

        $this->service->accept($room, $this->user(self::MENTEE), 6);

        // 다른 멘토는 멘토의 제안을 수락할 수 없다
        $this->assertMentoringError('forbidden', 403, fn () => $this->service->accept($this->room(), $this->user(self::OTHER_MENTOR), 6));
    }

    public function test_자기_제안과_닫힌_제안은_수락할_수_없다(): void
    {
        $mine = $this->slot(7, self::MENTEE, MentoringRole::Mentee, CarbonImmutable::now()->addDay());
        $closed = $this->slot(9, self::MENTOR, MentoringRole::Mentor, CarbonImmutable::now()->addDay(), MentoringSlotStatus::Declined);
        $this->repo->shouldReceive('findSlot')->with(10, 7)->andReturn($mine);
        $this->repo->shouldReceive('findSlot')->with(10, 9)->andReturn($closed);
        $this->repo->shouldReceive('findSlot')->with(10, 99)->andReturn(null);
        $this->repo->shouldNotReceive('confirm');

        $this->assertMentoringError('forbidden', 403, fn () => $this->service->accept($this->room(), $this->user(self::MENTEE), 7));
        $this->assertMentoringError('slot_closed', 409, fn () => $this->service->accept($this->room(), $this->user(self::MENTEE), 9));
        $this->assertMentoringError('slot_not_found', 404, fn () => $this->service->accept($this->room(), $this->user(self::MENTEE), 99));
    }

    // ------------------------------------------------------------------ 거절·철회·취소

    public function test_제안한_사람은_철회하고_멘티는_멘토의_제안을_거절한다(): void
    {
        $mineSlot = $this->slot(11, self::MENTOR, MentoringRole::Mentor, CarbonImmutable::now()->addDay());
        $this->repo->shouldReceive('findSlot')->with(10, 11)->andReturn($mineSlot);
        $this->repo->shouldReceive('updateSlot')->once()->with($mineSlot, ['status' => 'withdrawn'])->andReturn($mineSlot);
        $this->service->decline($this->room(), $this->user(self::MENTOR), 11);

        $mentorSlot = $this->slot(12, self::MENTOR, MentoringRole::Mentor, CarbonImmutable::now()->addDay());
        $this->repo->shouldReceive('findSlot')->with(10, 12)->andReturn($mentorSlot);
        $this->repo->shouldReceive('updateSlot')->once()->with($mentorSlot, ['status' => 'declined', 'responded_by' => self::MENTEE])->andReturn($mentorSlot);
        $this->service->decline($this->room(), $this->user(self::MENTEE), 12);
    }

    public function test_멘토는_멘티의_제안을_닫지_못한다_다른_멘토가_수락할_수_있어야_한다(): void
    {
        $slot = $this->slot(13, self::MENTEE, MentoringRole::Mentee, CarbonImmutable::now()->addDay());
        $this->repo->shouldReceive('findSlot')->with(10, 13)->andReturn($slot);
        $this->repo->shouldNotReceive('updateSlot');
        $this->assertMentoringError('forbidden', 403, fn () => $this->service->decline($this->room(), $this->user(self::MENTOR), 13));
    }

    public function test_확정은_멘티나_그_멘토만_취소한다(): void
    {
        $room = $this->room(self::MENTOR, CarbonImmutable::now()->addDay());
        $this->assertMentoringError('forbidden', 403, fn () => $this->service->cancel($room, $this->user(self::OTHER_MENTOR)));
        $this->assertMentoringError('not_confirmed', 409, fn () => $this->service->cancel($this->room(), $this->user(self::MENTEE)));

        $this->repo->shouldReceive('resetSchedule')->once()->with($room)->andReturn($room);
        $this->repo->shouldReceive('loadParticipants')->andReturn($room);
        $this->service->cancel($room, $this->user(self::MENTOR));
    }

    // ------------------------------------------------------------------ 입장

    public function test_멘티와_그_방의_멘토는_일정_없이도_언제든_들어간다(): void
    {
        $room = $this->room(self::MENTOR);
        $room->status = MentoringRoomStatus::Scheduling;
        $this->repo->shouldNotReceive('claimMentor');

        $info = $this->service->enter($room, $this->user(self::MENTEE));
        $this->assertSame(['role' => 'mentee', 'name' => '새싹'], $info['me']);
        $this->assertSame(['role' => 'mentor', 'name' => '김멘토'], $info['peer']);
        $this->assertNull($info['scheduled_label']);

        $this->assertSame('mentor', $this->service->enter($room, $this->user(self::MENTOR))['me']['role']);

        // 멘토가 아직 없어도 멘티는 들어가 기다린다 (상대 이름은 비어 있다)
        $waiting = $this->service->enter($this->room(), $this->user(self::MENTEE));
        $this->assertSame('mentee', $waiting['me']['role']);
        $this->assertSame(['role' => 'mentor', 'name' => null], $waiting['peer']);
    }

    public function test_멘토_자리가_비었으면_들어온_멘토가_맡는다(): void
    {
        $room = $this->room();
        $this->repo->shouldReceive('claimMentor')->once()->with($room, self::MENTOR)->andReturnUsing(function (JobfitMentoringRoom $r) {
            $r->mentor_user_id = self::MENTOR;
            $r->setRelation('mentor', $this->user(self::MENTOR, '김멘토'));

            return $r;
        });
        $this->repo->shouldReceive('loadParticipants')->andReturnUsing(fn (JobfitMentoringRoom $r) => $r);

        $info = $this->service->enter($room, $this->user(self::MENTOR));

        $this->assertSame(['role' => 'mentor', 'name' => '김멘토'], $info['me']);
        $this->assertSame(['role' => 'mentee', 'name' => '새싹'], $info['peer']);
        $this->assertSame(self::MENTOR, $room->mentor_user_id);
    }

    public function test_그_사이_다른_멘토가_먼저_맡았으면_들어가지_못한다(): void
    {
        $room = $this->room();
        // 조건부 갱신이 다른 멘토의 자리를 덮어쓰지 않는다 — 다시 읽으니 다른 멘토가 맡고 있다
        $this->repo->shouldReceive('claimMentor')->once()->andReturnUsing(function (JobfitMentoringRoom $r) {
            $r->mentor_user_id = self::OTHER_MENTOR;

            return $r;
        });
        $this->repo->shouldReceive('loadParticipants')->andReturnUsing(fn (JobfitMentoringRoom $r) => $r);

        $this->assertMentoringError('seat_taken', 403, fn () => $this->service->enter($room, $this->user(self::MENTOR)));
    }

    public function test_멘토가_정해진_방에_다른_회원은_들어가지_못한다(): void
    {
        $room = $this->room(self::MENTOR);
        $this->repo->shouldNotReceive('claimMentor');

        $this->assertMentoringError('not_participant', 403, fn () => $this->service->enter($room, $this->user(self::OTHER_MENTOR)));
        $this->assertMentoringError('not_participant', 403, fn () => $this->service->enter($this->room(), $this->user(self::MEMBER)));
    }

    public function test_상태는_들어갈_수_있는_사람에게_입장을_연다(): void
    {
        $this->repo->shouldReceive('countOpenSlotsBy')->andReturn(0);
        $this->repo->shouldReceive('slotsForRoom')->andReturn(new Collection);

        $empty = $this->service->state($this->room(), $this->user(self::MENTOR));
        $this->assertTrue($empty['can_enter']);
        $this->assertFalse($empty['is_participant']);
        $this->assertFalse($empty['mentor_assigned']);

        $this->assertTrue($this->service->state($this->room(), $this->user(self::MENTEE))['can_enter']);
        $this->assertTrue($this->service->state($this->room(self::MENTOR), $this->user(self::MENTOR))['mentor_assigned']);
        $this->assertFalse($this->service->state($this->room(self::MENTOR), $this->user(self::OTHER_MENTOR))['can_enter']);
    }

    public function test_상태에는_방문자에게_제안_목록을_싣지_않는다(): void
    {
        $this->repo->shouldReceive('countOpenSlotsBy')->andReturn(0);
        $this->repo->shouldNotReceive('slotsForRoom');
        $state = $this->service->state($this->room(), $this->user(self::MEMBER));

        $this->assertSame('visitor', $state['role']);
        $this->assertSame([], $state['slots']);
        $this->assertFalse($state['can_enter']);
        $this->assertFalse($state['can_propose']);
    }

    public function test_상태의_제안마다_할_수_있는_일을_싣는다(): void
    {
        $now = CarbonImmutable::parse('2026-12-01 00:00:00', 'UTC');
        $slots = new Collection([
            $this->slot(21, self::MENTEE, MentoringRole::Mentee, $now->addDay()),
            $this->slot(22, self::MENTOR, MentoringRole::Mentor, $now->addDays(2)),
        ]);
        $this->repo->shouldReceive('slotsForRoom')->andReturn($slots);
        $this->repo->shouldReceive('countOpenSlotsBy')->andReturn(1);

        $mentee = $this->service->state($this->room(), $this->user(self::MENTEE), $now);
        $this->assertSame([false, true], array_column($mentee['slots'], 'can_accept'));
        $this->assertSame([false, true], array_column($mentee['slots'], 'can_decline'));
        $this->assertSame([true, false], array_column($mentee['slots'], 'can_withdraw'));
        $this->assertTrue($mentee['can_propose']);

        $other = $this->service->state($this->room(), $this->user(self::OTHER_MENTOR), $now);
        $this->assertSame([true, false], array_column($other['slots'], 'can_accept'));
        $this->assertSame([false, false], array_column($other['slots'], 'can_decline'));
    }

    // ------------------------------------------------------------------ 신호 · 메시지

    public function test_신호는_내_위치를_남기고_최근에_신호를_보낸_상대만_돌려준다(): void
    {
        $at = CarbonImmutable::parse('2026-12-09 10:00:00', 'UTC');
        $room = $this->room(self::MENTOR, $at);
        $this->repo->shouldReceive('messagesAfter')->andReturn(new Collection);

        $first = $this->service->sync($room, $this->user(self::MENTEE), ['x' => -1.234, 'z' => 2.0, 'ry' => 3.1, 'moving' => true], 0, $at);
        $this->assertNull($first['peer']);
        $this->assertSame(-1.23, $this->cacheStore['mentoring.presence.10']['mentee']['x']);

        $second = $this->service->sync($room, $this->user(self::MENTOR), ['x' => 1.0, 'z' => 0.2, 'ry' => -1.5, 'moving' => false], 0, $at->addSeconds(5));
        $this->assertSame(['role' => 'mentee', 'name' => '새싹', 'x' => -1.23, 'z' => 2.0, 'ry' => 3.1, 'moving' => true], $second['peer']);

        // 신호가 끊긴 지 오래면 상대가 나간 것으로 본다
        $later = $this->service->sync($room, $this->user(self::MENTOR), ['x' => 1.0, 'z' => 0.2, 'ry' => 0, 'moving' => false], 0, $at->addSeconds(5 + MentoringService::PRESENCE_WINDOW + 1));
        $this->assertNull($later['peer']);
    }

    public function test_메시지는_정리해서_저장하고_비어_있으면_거절한다(): void
    {
        $at = CarbonImmutable::parse('2026-12-09 10:00:00', 'UTC');
        $room = $this->room(self::MENTOR, $at);
        $this->assertMentoringError('empty_message', 422, fn () => $this->service->sendMessage($room, $this->user(self::MENTEE), " \u{200B}\n\t "));

        $saved = new JobfitMentoringMessage;
        $saved->forceFill(['id' => 31, 'room_id' => 10, 'user_id' => self::MENTEE, 'body' => '안녕하세요', 'created_at' => $at]);
        $this->repo->shouldReceive('createMessage')->once()->with(10, self::MENTEE, '안녕하세요')->andReturn($saved);

        $view = $this->service->sendMessage($room, $this->user(self::MENTEE, '새싹'), "  안녕하세요\u{0007} ");
        $this->assertSame(31, $view['id']);
        $this->assertTrue($view['mine']);
        $this->assertSame('mentee', $view['sender_role']);
        $this->assertSame('19:00', $view['time_label']); // 사이트 시간대(한국)
    }

    public function test_메시지_정리_규칙(): void
    {
        $this->assertSame("첫 줄\n\n셋째 줄 공백", MentoringService::cleanMessage("  첫 줄\r\n\r\n\r\n\r\n셋째   줄\t공백\u{0000} "));
    }

    public function test_제안_시각은_사이트_시간대로_읽는다(): void
    {
        $request = ProposeMentoringSlotRequest::create('/x', 'POST', ['starts_at' => '2026-12-20T19:30']);
        $this->assertSame('2026-12-20 10:30:00', $request->startsAt()?->format('Y-m-d H:i:s'));

        $this->assertNull(ProposeMentoringSlotRequest::create('/x', 'POST', ['starts_at' => '2026-02-30T10:00'])->startsAt());
    }

    public function test_제안_시각은_지금부터_60일_안이면_분_단위로_받는다(): void
    {
        // 한국 시각 2026-12-08 03:30 — 화면에서 「지금 바로」 고른 시각도 받는다
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-07 18:30:00', 'UTC'));
        try {
            $fails = function (string $value): bool {
                $request = ProposeMentoringSlotRequest::create('/x', 'POST', ['starts_at' => $value]);
                $validator = \Illuminate\Support\Facades\Validator::make($request->all(), $request->rules());
                $request->withValidator($validator);

                return $validator->fails();
            };

            $this->assertFalse($fails('2026-12-08T03:45'), '15분 뒤, 10분 단위가 아니어도 받는다');
            $this->assertFalse($fails('2026-12-08T03:30'), '지금');
            $this->assertFalse($fails('2026-12-08T03:25'), '조금 전(허용 범위 안)');
            $this->assertTrue($fails('2026-12-08T03:00'), '30분 전은 지난 시간');
            $this->assertTrue($fails('2027-03-01T10:00'), '60일 넘게 뒤');
        } finally {
            CarbonImmutable::setTestNow();
        }
    }
}
