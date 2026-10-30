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
}
