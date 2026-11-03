<?php

namespace Tests\Feature\Foundation;

use App\Support\Cache\CacheKey;
use App\Support\Cache\CacheStore;
use Illuminate\Support\Facades\Cache;
use RuntimeException;
use Tests\TestCase;

/**
 * 缓存读写与降级：命中不重复回源、写路径能主动失效、缓存故障不影响接口。
 *
 * 测试用 array 驱动（phpunit.xml），不依赖真实 Redis。
 */
class CacheStoreTest extends TestCase
{
    private string $key;

    protected function setUp(): void
    {
        parent::setUp();

        $this->key = CacheKey::statistics('cache-store-test');
        CacheStore::forget($this->key);
    }

    public function test_未命中时回源一次并写回缓存(): void
    {
        $calls = 0;
        $callback = function () use (&$calls) {
            $calls++;

            return ['total' => 3];
        };

        $this->assertSame(['total' => 3], CacheStore::remember($this->key, 30, $callback));
        $this->assertSame(['total' => 3], CacheStore::remember($this->key, 30, $callback));
        $this->assertSame(1, $calls);
    }

    public function test_主动失效后再次回源(): void
    {
        CacheStore::remember($this->key, 30, fn () => 'v1');
        CacheStore::forget($this->key);

        $this->assertSame('v2', CacheStore::remember($this->key, 30, fn () => 'v2'));
    }

    public function test_计数器按次数累加(): void
    {
        $key = CacheKey::loginAttempt('admin');

        $this->assertSame(1, CacheStore::increment($key, 900));
        $this->assertSame(2, CacheStore::increment($key, 900));
        $this->assertSame(2, CacheStore::get($key));

        CacheStore::forget($key);
    }

    public function test_缓存故障时降级回源而不抛出(): void
    {
        Cache::shouldReceive('get')->andThrow(new RuntimeException('Connection refused'));
        Cache::shouldReceive('put')->andThrow(new RuntimeException('Connection refused'));

        $this->assertSame('db-value', CacheStore::remember($this->key, 30, fn () => 'db-value'));
        $this->assertNull(CacheStore::get($this->key));
        $this->assertFalse(CacheStore::put($this->key, 'x', 30));
    }
}
