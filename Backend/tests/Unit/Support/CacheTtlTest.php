<?php

namespace Tests\Unit\Support;

use App\Support\Cache\CacheTtl;
use PHPUnit\Framework\TestCase;

class CacheTtlTest extends TestCase
{
    public function test_统计档位按功能清单取值(): void
    {
        $this->assertSame(10, CacheTtl::TEN_SECONDS);
        $this->assertSame(30, CacheTtl::THIRTY_SECONDS);
    }

    public function test_档位递增且全部为正数(): void
    {
        $values = [
            CacheTtl::TEN_SECONDS,
            CacheTtl::THIRTY_SECONDS,
            CacheTtl::MINUTE,
            CacheTtl::SHORT,
            CacheTtl::LOGIN_ATTEMPT,
            CacheTtl::MEDIUM,
            CacheTtl::LONG,
        ];

        foreach ($values as $value) {
            $this->assertGreaterThan(0, $value);
        }

        $sorted = $values;
        sort($sorted);

        $this->assertSame($sorted, $values);
    }
}
