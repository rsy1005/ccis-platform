<?php

namespace Tests\Unit\Support;

use App\Support\Storage\StorageKey;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class StorageKeyTest extends TestCase
{
    public function test_按业务类型与月份生成且不带原始文件名(): void
    {
        $key = StorageKey::make('ID_CARD', '.JPG', new DateTimeImmutable('2026-10-30'));

        $this->assertMatchesRegularExpression(
            '#^ID_CARD/202610/[0-9a-f-]{36}\.jpg$#',
            $key
        );
    }

    public function test_业务类型中的路径字符被剔除(): void
    {
        $key = StorageKey::make('../../etc', 'png', new DateTimeImmutable('2026-10-30'));

        $this->assertStringStartsWith('ETC/202610/', $key);
        $this->assertStringNotContainsString('..', $key);
    }

    public function test_从原始文件名取扩展名(): void
    {
        $this->assertSame('png', StorageKey::extensionOf('患者身份证.PNG'));
    }

    public function test_缺少扩展名时拒绝生成(): void
    {
        $this->expectException(InvalidArgumentException::class);

        StorageKey::make('ID_CARD', '');
    }
}
