<?php

namespace Plugins\Sirsoft\SocialLogin\Tests\Unit;

use App\Contracts\Extension\CacheInterface;
use Plugins\Sirsoft\SocialLogin\Services\TicketStore;
use Plugins\Sirsoft\SocialLogin\Tests\PluginTestCase;

/**
 * 일회용 값 — 한 번만 쓸 수 있고, 원래 값은 저장하지 않는다
 */
class TicketStoreTest extends PluginTestCase
{
    private function store(array &$bag): TicketStore
    {
        // 메모리 캐시 — CacheInterface 계약 중 TicketStore 가 쓰는 get/put/forget 만 실제로 동작
        $cache = new class($bag) implements CacheInterface
        {
            public function __construct(private array &$bag) {}

            public function get(string $key, mixed $default = null): mixed { return $this->bag[$key] ?? $default; }

            public function put(string $key, mixed $value, ?int $ttl = null): bool { $this->bag[$key] = $value; return true; }

            public function has(string $key): bool { return isset($this->bag[$key]); }

            public function forget(string $key): bool { unset($this->bag[$key]); return true; }

            public function remember(string $key, callable $callback, ?int $ttl = null, array $tags = []): mixed { return $callback(); }

            public function rememberQuery(string $queryHash, callable $callback, ?int $ttl = null, array $tags = []): mixed { return $callback(); }

            public function many(array $keys): array { return []; }

            public function putMany(array $values, ?int $ttl = null): bool { return true; }

            public function flush(): bool { $this->bag = []; return true; }

            public function flushTags(array $tags): bool { return true; }

            public function refresh(string $key, callable $callback, ?int $ttl = null, array $tags = []): mixed { return $callback(); }

            public function supportsTags(): bool { return false; }

            public function getStore(): string { return 'array'; }

            public function withStore(string $store): static { return $this; }

            public function resolveKey(string $key): string { return $key; }
        };

        return new TicketStore($cache);
    }

    public function test_take_는_한_번만_돌려준다(): void
    {
        $bag = [];
        $store = $this->store($bag);
        $ticket = $store->issue('login', ['user_id' => 7], 120);

        $this->assertSame(['user_id' => 7], $store->take('login', $ticket));
        $this->assertNull($store->take('login', $ticket));
    }

    public function test_종류가_다르면_꺼낼_수_없고_원래_값은_키에_없다(): void
    {
        $bag = [];
        $store = $this->store($bag);
        $ticket = $store->issue('signup', ['x' => 1], 60);

        $this->assertNull($store->take('login', $ticket));
        $this->assertSame(['x' => 1], $store->peek('signup', $ticket));
        foreach (array_keys($bag) as $key) {
            $this->assertStringNotContainsString($ticket, $key);
        }
    }
}
