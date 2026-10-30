<?php

namespace Tests\Unit\Support;

use App\Support\Query\LikePattern;
use PHPUnit\Framework\TestCase;

class LikePatternTest extends TestCase
{
    public function test_包含匹配自动去空格(): void
    {
        $this->assertSame('%张三%', LikePattern::contains('  张三 '));
    }

    public function test_空关键字返回空表示不参与查询(): void
    {
        $this->assertNull(LikePattern::contains(''));
        $this->assertNull(LikePattern::contains('   '));
        $this->assertNull(LikePattern::contains(null));
    }

    public function test_通配符被转义避免匹配全部(): void
    {
        $this->assertSame('%50\\%%', LikePattern::contains('50%'));
        $this->assertSame('%a\\_b%', LikePattern::contains('a_b'));
        $this->assertSame('%a\\\\b%', LikePattern::contains('a\\b'));
    }

    public function test_前缀匹配不生成前置通配符(): void
    {
        $this->assertSame('张%', LikePattern::startsWith('张'));
    }
}
