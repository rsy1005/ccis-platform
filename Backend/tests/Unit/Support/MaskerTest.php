<?php

namespace Tests\Unit\Support;

use App\Support\Security\Masker;
use PHPUnit\Framework\TestCase;

/**
 * 脱敏只用于展示层：长度不能变、不能把空值变成一串星号。
 */
class MaskerTest extends TestCase
{
    public function test_手机号保留前三后四(): void
    {
        $this->assertSame('138****8000', Masker::phone('13800138000'));
    }

    public function test_空手机号原样返回(): void
    {
        $this->assertSame('', Masker::phone(''));
    }

    public function test_身份证保留前六后四且长度不变(): void
    {
        $masked = Masker::idCard('110101199003071234');

        $this->assertSame('110101********1234', $masked);
        $this->assertSame(18, strlen($masked));
    }

    public function test_姓名只保留首字(): void
    {
        $this->assertSame('张*', Masker::name('张三'));
        $this->assertSame('欧**', Masker::name('欧阳修'));
    }

    public function test_邮箱保留前两位与域名(): void
    {
        $this->assertSame('zh***@x.com', Masker::email('zhangsan@x.com'));
    }

    public function test_按字段映射递归脱敏(): void
    {
        $masked = Masker::array([
            'patient' => ['name' => '张三', 'phone' => '13800138000'],
            'idCard' => '110101199003071234',
        ], [
            'name' => 'name',
            'phone' => 'phone',
            'idCard' => 'idCard',
        ]);

        $this->assertSame('张*', $masked['patient']['name']);
        $this->assertSame('138****8000', $masked['patient']['phone']);
        $this->assertSame('110101********1234', $masked['idCard']);
    }
}
