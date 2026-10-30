<?php

namespace Tests\Unit\Support;

use App\Support\Query\SortWhitelist;
use PHPUnit\Framework\TestCase;

class SortWhitelistTest extends TestCase
{
    public function test_别名映射到真实列名(): void
    {
        $sort = SortWhitelist::make(['createdAt' => 'created_at', 'id'], 'id')
            ->resolve('createdAt', 'asc');

        $this->assertSame(['column' => 'created_at', 'direction' => 'asc'], $sort);
    }

    public function test_未声明字段回落到默认排序(): void
    {
        $sort = SortWhitelist::make(['createdAt' => 'created_at', 'id'], 'id')
            ->resolve('id; drop table sys_user', 'asc');

        $this->assertSame(['column' => 'id', 'direction' => 'asc'], $sort);
    }

    public function test_非法方向回落到默认方向(): void
    {
        $sort = SortWhitelist::make(['created_at', 'id'], 'created_at', 'asc')
            ->resolve('created_at', 'sideways');

        $this->assertSame(['column' => 'created_at', 'direction' => 'asc'], $sort);
    }

    public function test_未传排序参数时使用默认值(): void
    {
        $sort = SortWhitelist::make(['created_at', 'id'], 'created_at')
            ->resolve(null, null);

        $this->assertSame(['column' => 'created_at', 'direction' => 'desc'], $sort);
    }
}
