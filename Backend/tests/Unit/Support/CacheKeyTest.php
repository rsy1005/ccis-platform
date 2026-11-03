<?php

namespace Tests\Unit\Support;

use App\Support\Cache\CacheKey;
use PHPUnit\Framework\TestCase;

class CacheKeyTest extends TestCase
{
    public function test_键带统一前缀与层级(): void
    {
        $this->assertSame('eccis:dict:gender', CacheKey::dict('gender'));
        $this->assertSame('eccis:lock:ems-event:1:dispatch', CacheKey::lock('ems-event:1:dispatch'));
    }

    public function test_空段被丢弃避免出现双冒号(): void
    {
        $this->assertSame('eccis:setting:file', CacheKey::make('setting', '', 'file'));
    }

    public function test_实体键包含表名与主键(): void
    {
        $this->assertSame('eccis:entity:pat_patient:12', CacheKey::entity('pat_patient', 12));
    }

    public function test_用户权限键统一口径(): void
    {
        $this->assertSame('eccis:permission:user:9', CacheKey::permission(9));
    }

    public function test_令牌吊销与登录失败键(): void
    {
        $this->assertSame('eccis:auth:token:revoked:abc123', CacheKey::revokedToken('abc123'));
        $this->assertSame('eccis:auth:token:user:9', CacheKey::revokedUser(9));
        $this->assertSame('eccis:auth:login:attempt:admin', CacheKey::loginAttempt(' admin '));
    }

    public function test_幂等键带作用域避免不同动作互相覆盖(): void
    {
        $this->assertSame('eccis:idem:trf:create:20261103001', CacheKey::idempotency('trf:create', '20261103001'));
    }
}
