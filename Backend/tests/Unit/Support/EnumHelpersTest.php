<?php

namespace Tests\Unit\Support;

use App\Enums\Concerns\EnumHelpers;
use PHPUnit\Framework\TestCase;

/**
 * 枚举字典口径：前端下拉只认 { label, value }，值永远是英文码。
 */
class EnumHelpersTest extends TestCase
{
    public function test_取值与名称列表(): void
    {
        $this->assertSame(['ENABLED', 'DISABLED'], DemoStatus::values());
        $this->assertSame(['ENABLED', 'DISABLED'], DemoStatus::names());
    }

    public function test_展示文案可覆写(): void
    {
        $this->assertSame([
            'ENABLED' => '启用',
            'DISABLED' => '停用',
        ], DemoStatus::labels());
    }

    public function test_下拉选项格式统一(): void
    {
        $this->assertSame([
            ['label' => '启用', 'value' => 'ENABLED'],
            ['label' => '停用', 'value' => 'DISABLED'],
        ], DemoStatus::options());
    }

    public function test_枚举比较使用实例(): void
    {
        $this->assertTrue(DemoStatus::ENABLED->is(DemoStatus::ENABLED));
        $this->assertFalse(DemoStatus::ENABLED->is(DemoStatus::DISABLED));
    }

    public function test_未覆写文案时回落到case名(): void
    {
        $this->assertSame('ONE', PlainDemo::ONE->label());
    }
}

enum DemoStatus: string
{
    use EnumHelpers;

    case ENABLED = 'ENABLED';
    case DISABLED = 'DISABLED';

    public function label(): string
    {
        return match ($this) {
            self::ENABLED => '启用',
            self::DISABLED => '停用',
        };
    }
}

enum PlainDemo: string
{
    use EnumHelpers;

    case ONE = 'ONE';
}
