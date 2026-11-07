<?php

namespace Tests\Feature\Consultation;

use App\Models\CstConsultationCoordination;
use App\Models\MsgMessage;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Tests\Support\ConsultationFixtures;
use Tests\TestCase;

/**
 * 4.3.25 请求协调。
 *
 * 重点：只留痕不改承接状态与���诊状态、通知对象按科室归属推导角色、
 * 10 分钟内重复请求合并、未配置协调人时 notifiedCount=0 且 msg 提示。
 *
 * 依赖 cst_consultation_coordination 表，需先执行
 * docs/开发手册/数据库变更记录/cst_consultation_coordination_20261104.sql。
 */
class ConsultationCoordinationTest extends TestCase
{
    use ConsultationFixtures;
    use DatabaseTransactions;

    private const URL = '/api/v1/consultations';

    public function test_未登录请求协调返回401(): void
    {
        $this->postJson(self::URL.'/1/coordination', [])
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_会诊单不存在返回404(): void
    {
        $operator = $this->makeUser();

        $this->actingAs($operator, 'api')
            ->postJson(self::URL.'/999999999/coordination', [])
            ->assertStatus(404)
            ->assertJsonPath('code', 30001)
            ->assertJsonPath('msg', '会诊单不存在');
    }

    public function test_请求协调成功并留痕(): void
    {
        $fixture = $this->seedCoordinationFixture();

        $this->actingAs($fixture['operator'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/coordination', [
                'reason' => '已等待 30 分钟无人接单',
            ])
            ->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.consultationId', (string) $fixture['consultation']->id)
            ->assertJsonPath('data.status', 'SENT')
            ->assertJsonPath('data.notifiedCount', 2)
            ->assertJsonPath('data.notifiedRoles', ['DEPT_ADMIN', 'DUTY_MANAGER']);

        $this->assertDatabaseHas('cst_consultation_coordination', [
            'consultation_id' => $fixture['consultation']->id,
            'reason' => '已等待 30 分钟无人接单',
            'channel' => 'SITE',
            'notified_count' => 2,
            'status' => 'SENT',
        ]);
    }

    public function test_请求协调不改变承接状态与会诊状态(): void
    {
        $fixture = $this->seedCoordinationFixture();

        $this->actingAs($fixture['operator'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/coordination', [])
            ->assertStatus(200);

        $fresh = $fixture['consultation']->refresh();

        $this->assertSame('WAITING', $fresh->status);
        $this->assertSame('PENDING', $fresh->assignment_status);
        $this->assertNull($fresh->assignee_id);
    }

    public function test_站内通知按人投递到被通知人的消息箱(): void
    {
        $fixture = $this->seedCoordinationFixture();

        $this->actingAs($fixture['operator'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/coordination', [])
            ->assertStatus(200);

        $this->assertDatabaseHas('msg_message', [
            'receiver_id' => $fixture['deptAdmin']->id,
            'category' => 'CONSULTATION',
            'biz_type' => 'CONSULTATION',
            'biz_id' => $fixture['consultation']->id,
        ]);

        $this->assertDatabaseHas('msg_message', [
            'receiver_id' => $fixture['dutyManager']->id,
            'category' => 'CONSULTATION',
        ]);
    }

    public function test_未配置协调人时返回0且提示(): void
    {
        $fixture = $this->seedCoordinationFixture();
        // 清空管理员名单
        $fixture['queue']->forceFill(['admin_user_ids' => []])->save();

        $this->actingAs($fixture['operator'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/coordination', [])
            ->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('msg', '未配置协调人')
            ->assertJsonPath('data.notifiedCount', 0)
            ->assertJsonPath('data.notifiedRoles', [])
            ->assertJsonPath('data.status', 'FAILED');
    }

    public function test_停用账号不计入通知人数(): void
    {
        $fixture = $this->seedCoordinationFixture();
        $fixture['deptAdmin']->forceFill(['status' => 'DISABLED'])->save();

        $this->actingAs($fixture['operator'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/coordination', [])
            ->assertStatus(200)
            ->assertJsonPath('data.notifiedCount', 1)
            ->assertJsonPath('data.notifiedRoles', ['DUTY_MANAGER']);
    }

    public function test_离职账号不计入通知人数(): void
    {
        $fixture = $this->seedCoordinationFixture();
        $fixture['deptAdmin']->forceFill(['employment_status' => 'RESIGNED'])->save();

        $this->actingAs($fixture['operator'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/coordination', [])
            ->assertStatus(200)
            ->assertJsonPath('data.notifiedCount', 1);
    }

    public function test_十分钟内重复请求合并不重复通知(): void
    {
        $fixture = $this->seedCoordinationFixture();

        $this->actingAs($fixture['operator'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/coordination', [])
            ->assertStatus(200)
            ->assertJsonPath('data.notifiedCount', 2);

        $this->actingAs($fixture['operator'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/coordination', [])
            ->assertStatus(200)
            ->assertJsonPath('msg', '已请求协调，10 分钟内不重复通知')
            ->assertJsonPath('data.notifiedCount', 2)
            // 合并分支必须还原真实角色，不能全部兜底成总值班
            ->assertJsonPath('data.notifiedRoles', ['DEPT_ADMIN', 'DUTY_MANAGER']);

        // 只留一条协调记录、只投一次站内消息
        $this->assertSame(1, CstConsultationCoordination::query()
            ->where('consultation_id', $fixture['consultation']->id)
            ->count());

        $this->assertSame(2, MsgMessage::query()
            ->where('biz_type', 'CONSULTATION')
            ->where('biz_id', $fixture['consultation']->id)
            ->count());
    }

    public function test_十分钟后再次请求产生新记录(): void
    {
        $fixture = $this->seedCoordinationFixture();

        // 先请求一次产生协调记录（fixture 本身不预置记录）
        $this->actingAs($fixture['operator'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/coordination', [])
            ->assertStatus(200)
            ->assertJsonPath('msg', '已发送协调提醒');

        // 把已有记录的创建时间挪到 11 分钟前，越过 10 分钟合并窗口
        CstConsultationCoordination::query()
            ->where('consultation_id', $fixture['consultation']->id)
            ->update(['created_at' => Carbon::now()->subMinutes(11)]);

        $this->actingAs($fixture['operator'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/coordination', [])
            ->assertStatus(200)
            ->assertJsonPath('msg', '已发送协调提醒');

        $this->assertSame(2, CstConsultationCoordination::query()
            ->where('consultation_id', $fixture['consultation']->id)
            ->count());
    }

    public function test_channel支持多值(): void
    {
        $fixture = $this->seedCoordinationFixture();

        $this->actingAs($fixture['operator'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/coordination', [
                'channel' => 'SITE,SMS',
            ])
            ->assertStatus(200);

        $this->assertDatabaseHas('cst_consultation_coordination', [
            'consultation_id' => $fixture['consultation']->id,
            'channel' => 'SITE,SMS',
        ]);
    }

    public function test_非法channel归一为站内(): void
    {
        $fixture = $this->seedCoordinationFixture();

        $this->actingAs($fixture['operator'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/coordination', [
                'channel' => 'EMAIL',
            ])
            ->assertStatus(200);

        $this->assertDatabaseHas('cst_consultation_coordination', [
            'consultation_id' => $fixture['consultation']->id,
            'channel' => 'SITE',
        ]);
    }

    public function test_请求协调写入服务时间线(): void
    {
        $fixture = $this->seedCoordinationFixture();

        $this->actingAs($fixture['operator'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/coordination', [
                'reason' => '已等待 30 分钟无人接单',
            ])
            ->assertStatus(200);

        $this->assertDatabaseHas('biz_timeline', [
            'owner_type' => 'CONSULTATION',
            'owner_id' => $fixture['consultation']->id,
            'action' => 'NOTE',
        ]);
    }

    /**
     * 待接诊会诊 + 队列管理员（含科室管理员与机构级总值班）。
     *
     * @return array<string, mixed>
     */
    private function seedCoordinationFixture(): array
    {
        $targetOrg = $this->makeOrg('华西医院');
        $targetDept = $this->makeDept($targetOrg, '急诊科');

        $operator = $this->makeUser([
            'name' => '发起医生',
            'org_id' => $targetOrg->id,
            'dept_id' => $targetDept->id,
        ]);

        // 科室管理员：属于目标科室 → DEPT_ADMIN
        $deptAdmin = $this->makeUser([
            'name' => '科室管理员',
            'org_id' => $targetOrg->id,
            'dept_id' => $targetDept->id,
        ]);

        // 机构级总值班：不属于该科室 → DUTY_MANAGER
        $dutyManager = $this->makeUser([
            'name' => '总值班',
            'org_id' => $targetOrg->id,
            'dept_id' => null,
        ]);

        $queue = $this->makeQueue($targetOrg, $targetDept, [
            'admin_user_ids' => [$deptAdmin->id, $dutyManager->id],
        ]);

        $consultation = $this->makeConsultation([
            'status' => 'WAITING',
            'target_org_id' => $targetOrg->id,
            'target_dept_id' => $targetDept->id,
            'queue_id' => $queue->id,
            'assignment_status' => 'PENDING',
        ]);

        return [
            'operator' => $operator,
            'deptAdmin' => $deptAdmin,
            'dutyManager' => $dutyManager,
            'queue' => $queue,
            'consultation' => $consultation,
        ];
    }
}
