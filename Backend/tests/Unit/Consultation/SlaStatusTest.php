<?php

namespace Tests\Unit\Consultation;

use App\Enums\Consultation\SlaStatus;
use PHPUnit\Framework\TestCase;

/**
 * 应接单时限判定口径（99-枚举与状态码）：
 * 已等待 ≥ 80% 时限 → WARNING，≥ 100% → OVERDUE；接单后固定 NORMAL。
 */
class SlaStatusTest extends TestCase
{
    public function test_未达八成时限为正常(): void
    {
        $this->assertSame(SlaStatus::NORMAL, SlaStatus::fromWaiting(1439, 30, false));
    }

    public function test_达到八成时限为接近超时(): void
    {
        $this->assertSame(SlaStatus::WARNING, SlaStatus::fromWaiting(1440, 30, false));
    }

    public function test_达到时限为已超时(): void
    {
        $this->assertSame(SlaStatus::OVERDUE, SlaStatus::fromWaiting(1800, 30, false));
        $this->assertSame(SlaStatus::OVERDUE, SlaStatus::fromWaiting(1801, 30, false));
    }

    public function test_接单后固定为正常(): void
    {
        $this->assertSame(SlaStatus::NORMAL, SlaStatus::fromWaiting(99999, 30, true));
    }

    public function test_队列未配置时限时视为正常(): void
    {
        $this->assertSame(SlaStatus::NORMAL, SlaStatus::fromWaiting(99999, null, false));
        $this->assertSame(SlaStatus::NORMAL, SlaStatus::fromWaiting(99999, 0, false));
    }
}
