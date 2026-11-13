<?php

namespace Tests\Feature\Consultation;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Tests\Support\ConsultationFixtures;
use Tests\TestCase;

/**
 * 4.3.18 会诊队列统计。
 *
 * 重点：会诊状态计数与承接计数并列、MINE 按承接人过滤、
 * 超时未接单口径、近 7 天接单耗时均值、取消（软删）仍计入。
 */
class ConsultationStatsTest extends TestCase
{
    use ConsultationFixtures;
    use DatabaseTransactions;

    private const URL = '/api/v1/consultations/stats';

    public function test_未登录获取统计返回401(): void
    {
        $this->getJson(self::URL)
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_默认按全部口径返回状态与承接计数(): void
    {
        $operator = $this->makeUser();

        $this->makeConsultation(['status' => 'WAITING', 'assignment_status' => 'PENDING']);
        $this->makeConsultation(['status' => 'ACCEPTED', 'assignment_status' => 'ACCEPTED']);
        $this->makeConsultation(['status' => 'IN_PROGRESS', 'assignment_status' => 'ACCEPTED']);
        $this->makeConsultation(['status' => 'FINISHED', 'assignment_status' => 'ACCEPTED']);
        $cancelled = $this->makeConsultation(['status' => 'CANCELLED', 'assignment_status' => 'PENDING']);
        $cancelled->delete();

        $this->actingAs($operator, 'api')
            ->getJson(self::URL)
            ->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.total', 5)
            ->assertJsonPath('data.waitingCount', 1)
            ->assertJsonPath('data.acceptedCount', 1)
            ->assertJsonPath('data.inProgressCount', 1)
            ->assertJsonPath('data.finishedCount', 1)
            ->assertJsonPath('data.cancelledCount', 1)
            ->assertJsonPath('data.assignment.pendingCount', 1)
            ->assertJsonPath('data.assignment.acceptedCount', 3)
            ->assertJsonPath('data.assignment.transferringCount', 0)
            ->assertJsonPath('data.assignment.overdueCount', 0)
            ->assertJsonPath('data.assignment.avgAcceptSeconds', null)
            ->assertJsonStructure(['data' => ['total', 'waitingCount', 'acceptedCount', 'inProgressCount', 'finishedCount', 'cancelledCount', 'assignment', 'cachedAt']]);
    }

    public function test_mine口径只统计当前用户承接的会诊(): void
    {
        $operator = $this->makeUser();

        $mine = $this->makeConsultation([
            'status' => 'ACCEPTED',
            'assignment_status' => 'ACCEPTED',
            'assignee_id' => $operator->id,
        ]);
        $this->makeConsultation([
            'status' => 'IN_PROGRESS',
            'assignment_status' => 'ACCEPTED',
            'assignee_id' => $this->makeUser()->id,
        ]);

        $this->actingAs($operator, 'api')
            ->getJson(self::URL.'?scope=MINE')
            ->assertStatus(200)
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.acceptedCount', 1)
            ->assertJsonPath('data.inProgressCount', 0)
            ->assertJsonPath('data.assignment.acceptedCount', 1)
            ->assertJsonPath('data.assignment.pendingCount', 0)
            ->assertJsonPath('data.cancelledCount', 0);
    }

    public function test_超时未接单单独计数(): void
    {
        $operator = $this->makeUser();

        $this->makeConsultation([
            'status' => 'WAITING',
            'assignment_status' => 'PENDING',
            'sla_status' => 'OVERDUE',
        ]);
        $this->makeConsultation([
            'status' => 'WAITING',
            'assignment_status' => 'PENDING',
            'sla_status' => 'NORMAL',
        ]);

        $this->actingAs($operator, 'api')
            ->getJson(self::URL)
            ->assertStatus(200)
            ->assertJsonPath('data.waitingCount', 2)
            ->assertJsonPath('data.assignment.pendingCount', 2)
            ->assertJsonPath('data.assignment.overdueCount', 1);
    }

    public function test_近七天接单耗时均值(): void
    {
        $operator = $this->makeUser();

        // 10 分钟前建单、5 分钟前接单：耗时 300 秒
        // 两个时间戳都从同一个基准推算，避免两次写库之间的耗时被算进均值
        $acceptedAt = Carbon::now()->subMinutes(5);
        $recent = $this->makeConsultation([
            'status' => 'ACCEPTED',
            'assignment_status' => 'ACCEPTED',
            'assignee_id' => $operator->id,
            'accepted_at' => $acceptedAt,
        ]);
        $recent->forceFill(['created_at' => $acceptedAt->copy()->subMinutes(5)])->saveQuietly();

        // 8 天前接单：超出 7 天窗口，不计入均值
        $old = $this->makeConsultation([
            'status' => 'ACCEPTED',
            'assignment_status' => 'ACCEPTED',
            'accepted_at' => Carbon::now()->subDays(8),
        ]);
        $this->ageConsultation($old, 9 * 24 * 60);

        $this->actingAs($operator, 'api')
            ->getJson(self::URL)
            ->assertStatus(200)
            ->assertJsonPath('data.assignment.avgAcceptSeconds', 300);
    }

    public function test_无接单样本时均值为null(): void
    {
        $operator = $this->makeUser();

        $this->makeConsultation(['status' => 'WAITING', 'assignment_status' => 'PENDING']);

        $this->actingAs($operator, 'api')
            ->getJson(self::URL)
            ->assertStatus(200)
            ->assertJsonPath('data.assignment.avgAcceptSeconds', null);
    }

    public function test_远程监护单不计入会诊统计(): void
    {
        $operator = $this->makeUser();

        $this->makeConsultation(['status' => 'WAITING', 'assignment_status' => 'PENDING']);
        $this->makeConsultation([
            'status' => 'WAITING',
            'assignment_status' => 'PENDING',
            'biz_category' => 'MONITOR',
        ]);

        $this->actingAs($operator, 'api')
            ->getJson(self::URL)
            ->assertStatus(200)
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.waitingCount', 1);
    }

    public function test_非法scope返回422(): void
    {
        $operator = $this->makeUser();

        $this->actingAs($operator, 'api')
            ->getJson(self::URL.'?scope=OTHER')
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }
}
