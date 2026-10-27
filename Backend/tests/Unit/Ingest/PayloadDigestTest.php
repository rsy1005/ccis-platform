<?php

namespace Tests\Unit\Ingest;

use App\Services\Ingest\PayloadDigest;
use PHPUnit\Framework\TestCase;

/**
 * 载荷摘要必须"同内容同摘要、异内容异摘要"，
 * 否则幂等与冲突判断会失真。
 */
class PayloadDigestTest extends TestCase
{
    public function test_键顺序不同但内容相同的载荷摘要一致(): void
    {
        $digest = new PayloadDigest;

        $this->assertSame(
            $digest->hash(['code' => 'LAC', 'value' => 1.36]),
            $digest->hash(['value' => 1.36, 'code' => 'LAC'])
        );
    }

    public function test_内容不同摘要不同(): void
    {
        $digest = new PayloadDigest;

        $this->assertNotSame(
            $digest->hash(['code' => 'LAC', 'value' => 1.36]),
            $digest->hash(['code' => 'LAC', 'value' => 9.99])
        );
    }

    public function test_列表顺序变化会改变摘要(): void
    {
        $digest = new PayloadDigest;

        $this->assertNotSame(
            $digest->hash([['code' => 'LAC'], ['code' => 'PH']]),
            $digest->hash([['code' => 'PH'], ['code' => 'LAC']])
        );
    }
}
