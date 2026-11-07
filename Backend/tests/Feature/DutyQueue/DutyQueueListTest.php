<?php

namespace Tests\Feature\DutyQueue;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Tests\Support\ConsultationFixtures;
use Tests\TestCase;

/**
 * 4.3.26 值班队列查询。
 *
 * 重点：机构/科室过滤、at 解析当班人员（跨零点归属）、兜底医生实时取 sys_user 且脱敏、
 * enabledOnly 默认只返回启用队列、orgId 不传取当前登录用户所属机构。
 */
class DutyQueueListTest extends TestCase
{
    use ConsultationFixtures;
    use DatabaseTransactions;

    private const URL = '/api/v1/duty-queues';

    public function test_未登录查询返回401(): void
    {
        $this->getJson(self::URL)
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_按机构与科室查询返回队列与当班人员(): void
    {
        $fixture = $this->seedQueueFixture();

        $this->actingAs($fixture['doctor'], 'api')
            ->getJson(self::URL.'?orgId='.$fixture['org']->id.'&deptId='.$fixture['dept']->id)
            ->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.list.0.id', (string) $fixture['queue']->id)
            ->assertJsonPath('data.list.0.name', '急诊科值班')
            ->assertJsonPath('data.list.0.orgId', (string) $fixture['org']->id)
            ->assertJsonPath('data.list.0.orgName', '华西医院')
            ->assertJsonPath('data.list.0.deptId', (string) $fixture['dept']->id)
            ->assertJsonPath('data.list.0.deptName', '急诊科')
            ->assertJsonPath('data.list.0.source', 'ALL')
            ->assertJsonPath('data.list.0.confirmLimitMinutes', 30)
            ->assertJsonPath('data.list.0.enabled', true)
            ->assertJsonPath('data.list.0.onDuty.0.userId', (string) $fixture['doctor']->id)
            ->assertJsonPath('data.list.0.onDuty.0.name', '李四')
            ->assertJsonPath('data.list.0.onDuty.0.shiftType', 'DAY');
    }

    public function test_重叠班次同一人只出现一次(): void
    {
        $fixture = $this->seedQueueFixture();
        $fixture['queue']->shifts()->delete();

        // 两条重叠班次包含同一人：DAY 在前，FULL 在后
        $this->makeShift(
            $fixture['queue'],
            [$fixture['doctor']->id],
            Carbon::now()->subHour(),
            Carbon::now()->addHour(),
            ['shift_type' => 'DAY']
        );
        $this->makeShift(
            $fixture['queue'],
            [$fixture['doctor']->id],
            Carbon::now()->subMinutes(30),
            Carbon::now()->addHours(2),
            ['shift_type' => 'FULL']
        );

        $this->actingAs($fixture['doctor'], 'api')
            ->getJson(self::URL.'?orgId='.$fixture['org']->id)
            ->assertStatus(200)
            ->assertJsonCount(1, 'data.list.0.onDuty')
            ->assertJsonPath('data.list.0.onDuty.0.shiftType', 'DAY');
    }

    public function test_当班人员电话脱敏(): void
    {
        $fixture = $this->seedQueueFixture();

        $doctor = $fixture['doctor'];
        $doctor->forceFill(['phone' => '13812341111'])->save();

        $this->actingAs($doctor, 'api')
            ->getJson(self::URL.'?orgId='.$fixture['org']->id)
            ->assertStatus(200)
            ->assertJsonPath('data.list.0.onDuty.0.phone', '138****1111');
    }

    public function test_不在班次时间返回空当班数组(): void
    {
        $fixture = $this->seedQueueFixture();

        // 班次是昨天，at 取今天
        $at = Carbon::now()->addDay()->format('Y-m-d H:i:s');

        $this->actingAs($fixture['doctor'], 'api')
            ->getJson(self::URL.'?orgId='.$fixture['org']->id.'&at='.urlencode($at))
            ->assertStatus(200)
            ->assertJsonPath('data.list.0.onDuty', []);
    }

    public function test_at参数解析指定时刻的当班人员(): void
    {
        $fixture = $this->seedQueueFixture();

        // 造一条历史班次：昨天 20:00 ~ 今天 04:00，取昨天 23:00 应在班
        $fixture['queue']->shifts()->delete();
        $this->makeShift(
            $fixture['queue'],
            [$fixture['doctor']->id],
            Carbon::now()->subDay()->setTime(20, 0),
            Carbon::now()->setTime(4, 0)
        );

        $at = Carbon::now()->subDay()->setTime(23, 0)->format('Y-m-d H:i:s');

        $this->actingAs($fixture['doctor'], 'api')
            ->getJson(self::URL.'?orgId='.$fixture['org']->id.'&at='.urlencode($at))
            ->assertStatus(200)
            ->assertJsonPath('data.list.0.onDuty.0.userId', (string) $fixture['doctor']->id);
    }

    public function test_跨零点班次在次日零点仍算当班(): void
    {
        $fixture = $this->seedQueueFixture();

        // 造一条跨零点班次：昨天 20:00 ~ 今天 04:00
        $fixture['queue']->shifts()->delete();
        $this->makeShift(
            $fixture['queue'],
            [$fixture['doctor']->id],
            Carbon::now()->subDay()->setTime(20, 0),
            Carbon::now()->setTime(4, 0)
        );

        // at 落在次日 01:00，仍属于前一晚的班次
        $at = Carbon::now()->subDay()->setTime(20, 0)->addHours(5)->format('Y-m-d H:i:s');

        $this->actingAs($fixture['doctor'], 'api')
            ->getJson(self::URL.'?orgId='.$fixture['org']->id.'&at='.urlencode($at))
            ->assertStatus(200)
            ->assertJsonPath('data.list.0.onDuty.0.userId', (string) $fixture['doctor']->id);
    }

    public function test_兜底医生优先取配置值(): void
    {
        $fixture = $this->seedQueueFixture();
        $fallback = $this->makeUser([
            'name' => '李主任',
            'org_id' => $fixture['org']->id,
            'dept_id' => $fixture['dept']->id,
            'phone' => '13800000000',
        ]);

        $fixture['queue']->forceFill(['fallback_doctor_id' => $fallback->id])->save();

        $this->actingAs($fixture['doctor'], 'api')
            ->getJson(self::URL.'?orgId='.$fixture['org']->id)
            ->assertStatus(200)
            ->assertJsonPath('data.list.0.fallbackDoctor.doctorId', (string) $fallback->id)
            ->assertJsonPath('data.list.0.fallbackDoctor.name', '李主任')
            ->assertJsonPath('data.list.0.fallbackDoctor.phone', '138****0000');
    }

    public function test_兜底医生未配置时取当班第一人(): void
    {
        $fixture = $this->seedQueueFixture();

        $this->actingAs($fixture['doctor'], 'api')
            ->getJson(self::URL.'?orgId='.$fixture['org']->id)
            ->assertStatus(200)
            ->assertJsonPath('data.list.0.fallbackDoctor.doctorId', (string) $fixture['doctor']->id)
            ->assertJsonPath('data.list.0.fallbackDoctor.name', '李四');
    }

    public function test_兜底医生与当班人都没有时为null(): void
    {
        $fixture = $this->seedQueueFixture();
        $fixture['queue']->forceFill(['fallback_doctor_id' => null])->save();
        // 清掉班次
        $fixture['queue']->shifts()->delete();

        $this->actingAs($fixture['doctor'], 'api')
            ->getJson(self::URL.'?orgId='.$fixture['org']->id)
            ->assertStatus(200)
            ->assertJsonPath('data.list.0.fallbackDoctor', null)
            ->assertJsonPath('data.list.0.onDuty', []);
    }

    public function test_默认只返回启用队列(): void
    {
        $fixture = $this->seedQueueFixture();
        $fixture['queue']->forceFill(['enabled' => false])->save();

        $this->actingAs($fixture['doctor'], 'api')
            ->getJson(self::URL.'?orgId='.$fixture['org']->id)
            ->assertStatus(200)
            ->assertJsonPath('data.total', 0)
            ->assertJsonPath('data.list', []);
    }

    public function test_enabledOnly为false时返回停用队列(): void
    {
        $fixture = $this->seedQueueFixture();
        $fixture['queue']->forceFill(['enabled' => false])->save();

        $this->actingAs($fixture['doctor'], 'api')
            ->getJson(self::URL.'?orgId='.$fixture['org']->id.'&enabledOnly=false')
            ->assertStatus(200)
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.list.0.enabled', false);
    }

    public function test_管理员用户ID列表正确返回(): void
    {
        $fixture = $this->seedQueueFixture();
        $admin = $this->makeUser(['name' => '管理员']);

        $fixture['queue']->forceFill(['admin_user_ids' => [$admin->id]])->save();

        $this->actingAs($fixture['doctor'], 'api')
            ->getJson(self::URL.'?orgId='.$fixture['org']->id)
            ->assertStatus(200)
            ->assertJsonPath('data.list.0.adminUserIds.0', (string) $admin->id);
    }

    public function test_orgId不传时取当前登录用户所属机构(): void
    {
        $fixture = $this->seedQueueFixture();

        // 医生属于该机构，不传 orgId 也应能查到
        $this->actingAs($fixture['doctor'], 'api')
            ->getJson(self::URL)
            ->assertStatus(200)
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.list.0.id', (string) $fixture['queue']->id);
    }

    public function test_at格式非法返回422(): void
    {
        $operator = $this->makeUser();

        $this->actingAs($operator, 'api')
            ->getJson(self::URL.'?at=2026-10-27')
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    /**
     * 机构 + 科室 + 一条覆盖「此刻」的班次。
     *
     * @return array<string, mixed>
     */
    private function seedQueueFixture(): array
    {
        $org = $this->makeOrg('华西医院');
        $dept = $this->makeDept($org, '急诊科');

        $doctor = $this->makeUser([
            'name' => '李四',
            'org_id' => $org->id,
            'dept_id' => $dept->id,
        ]);

        $queue = $this->makeQueue($org, $dept, ['name' => '急诊科值班']);

        // 班次覆盖此刻（前后各 4 小时），保证「当前时刻当班」成立
        $this->makeShift(
            $queue,
            [$doctor->id],
            Carbon::now()->subHours(4),
            Carbon::now()->addHours(4),
            ['shift_type' => 'DAY']
        );

        return [
            'org' => $org,
            'dept' => $dept,
            'doctor' => $doctor,
            'queue' => $queue,
        ];
    }
}
