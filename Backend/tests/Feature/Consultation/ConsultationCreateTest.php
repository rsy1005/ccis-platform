<?php

namespace Tests\Feature\Consultation;

use App\Models\CstConsultation;
use App\Models\OrgOrganization;
use App\Services\Consultation\Room\RoomClientInterface;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\Support\ConsultationFixtures;
use Tests\Support\FakeRoomClient;
use Tests\TestCase;

/**
 * 4.3.2 发起远程会诊。
 *
 * 覆盖四条主路径：正常建单、同车同事件幂等复用、队列未配置 422、
 * 建房失败落 PLACEHOLDER 待重试；另加参数校验与「申请人取登录用户」防伪造。
 */
class ConsultationCreateTest extends TestCase
{
    use ConsultationFixtures;
    use DatabaseTransactions;

    private const URL = '/api/v1/consultations';

    private FakeRoomClient $room;

    protected function setUp(): void
    {
        parent::setUp();

        $this->room = new FakeRoomClient;
        $this->app->instance(RoomClientInterface::class, $this->room);
    }

    public function test_未登录发起返回401(): void
    {
        $this->postJson(self::URL, ['source' => 'AMBULANCE'])
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_来源缺失返回422(): void
    {
        $viewer = $this->makeUser();

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL, [])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001)
            ->assertJsonPath('msg', '会诊来源不能为空');
    }

    public function test_来源非法枚举返回422(): void
    {
        $viewer = $this->makeUser();

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL, ['source' => 'PLANE'])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_指定医生发起成功并写入承接初始值(): void
    {
        $org = $this->makeOrg();
        $dept = $this->makeDept($org);
        $viewer = $this->makeUser(['org_id' => $org->id, 'dept_id' => $dept->id, 'name' => '申请医生']);
        $doctor = $this->makeUser(['org_id' => $org->id, 'dept_id' => $dept->id, 'name' => '李四']);
        $queue = $this->makeQueue($org, $dept);
        $patient = $this->makePatient();

        $response = $this->actingAs($viewer, 'api')->postJson(self::URL, [
            'source' => 'AMBULANCE',
            'patientId' => (string) $patient->id,
            'targetOrgId' => (string) $org->id,
            'targetDeptId' => (string) $dept->id,
            'targetDoctorId' => (string) $doctor->id,
            'title' => '急性胸痛远程会诊',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('success', true)
            ->assertJsonPath('msg', '发起成功')
            ->assertJsonPath('data.status', 'WAITING')
            ->assertJsonPath('data.reused', false)
            ->assertJsonPath('data.assignment.status', 'PENDING')
            ->assertJsonPath('data.assignment.assigneeId', null)
            ->assertJsonPath('data.assignment.queueId', (string) $queue->id)
            ->assertJsonPath('data.ownerJoinUrl', $this->room->ownerJoinUrl);

        $this->assertMatchesRegularExpression('/^CNS\d{8}\d{3}$/', $response->json('data.consultNo'));

        $this->assertDatabaseHas('cst_consultation', [
            'id' => $response->json('data.id'),
            'applicant_id' => $viewer->id,
            'applicant_org_id' => $org->id,
            'applicant_dept_id' => $dept->id,
            'target_doctor_id' => $doctor->id,
            'queue_id' => $queue->id,
            'assignment_status' => 'PENDING',
            'media_mode' => 'PLACEHOLDER',
            'rtc_sync_status' => 0,
        ]);

        $this->assertCount(1, $this->room->calls);
        $this->assertSame($response->json('data.consultNo'), $this->room->calls[0]['consultNo']);
        $this->assertSame((string) $viewer->id, $this->room->calls[0]['ownerUserId']);
    }

    public function test_未指定医生时按队列解析并计算应接单时限(): void
    {
        $org = $this->makeOrg();
        $dept = $this->makeDept($org);
        $viewer = $this->makeUser(['org_id' => $org->id, 'dept_id' => $dept->id]);
        $queue = $this->makeUsableQueue($org, $dept, ['confirm_limit_minutes' => 45]);

        $response = $this->actingAs($viewer, 'api')->postJson(self::URL, [
            'source' => 'GRASSROOTS',
            'targetOrgId' => (string) $org->id,
            'targetDeptId' => (string) $dept->id,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.assignment.queueId', (string) $queue->id)
            ->assertJsonPath('data.assignment.slaStatus', 'NORMAL');

        // 刚建单，等待时长只允许 0~2 秒（不能跨秒断言为 0）
        $this->assertLessThanOrEqual(2, $response->json('data.assignment.waitingSeconds'));

        // 应接单截止时间 = 建单时间 + 队列时限（落库值比对，避免秒级取整误差）
        $row = DB::table('cst_consultation')
            ->where('id', $response->json('data.id'))
            ->first(['created_at', 'sla_deadline']);

        $this->assertNotNull($row?->sla_deadline);
        $this->assertSame(45, (int) round(
            Carbon::parse($row->created_at)->diffInMinutes(Carbon::parse($row->sla_deadline))
        ));
    }

    public function test_队列未配置返回422与专用错误码(): void
    {
        $org = $this->makeOrg();
        $viewer = $this->makeUser(['org_id' => $org->id]);

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL, [
                'source' => 'AMBULANCE',
                'targetOrgId' => (string) $org->id,
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 40020)
            ->assertJsonPath('msg', '该科室未配置值班队列');

        $this->assertSame(0, $this->countFor($org));
    }

    public function test_队列无可接单人员返回422(): void
    {
        // 队列存在，但既无兜底值班医生也无当班人员 → 队列不可用，不能建单
        $org = $this->makeOrg();
        $viewer = $this->makeUser(['org_id' => $org->id]);
        $this->makeQueue($org, null);

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL, [
                'source' => 'AMBULANCE',
                'targetOrgId' => (string) $org->id,
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 40020)
            ->assertJsonPath('msg', '该科室值班队列当前无可接单人员，请稍后重试或指定接诊医生');

        $this->assertSame(0, $this->countFor($org));
    }

    public function test_指定医生时不受队列可用性限制(): void
    {
        $org = $this->makeOrg();
        $dept = $this->makeDept($org);
        $viewer = $this->makeUser(['org_id' => $org->id, 'dept_id' => $dept->id]);
        $doctor = $this->makeUser(['org_id' => $org->id, 'dept_id' => $dept->id]);
        $this->makeQueue($org, $dept);

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL, [
                'source' => 'AMBULANCE',
                'targetOrgId' => (string) $org->id,
                'targetDeptId' => (string) $dept->id,
                'targetDoctorId' => (string) $doctor->id,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.targetDoctorId', (string) $doctor->id);
    }

    public function test_同车同事件重复发起返回原会诊单(): void
    {
        $org = $this->makeOrg();
        $viewer = $this->makeUser(['org_id' => $org->id]);
        $this->makeUsableQueue($org, null);

        $body = [
            'source' => 'AMBULANCE',
            'vehicleId' => (string) $this->makeVehicleId(),
            'eventId' => (string) $this->makeEventId(),
            'targetOrgId' => (string) $org->id,
        ];

        $first = $this->actingAs($viewer, 'api')->postJson(self::URL, $body);
        $second = $this->actingAs($viewer, 'api')->postJson(self::URL, $body);

        $first->assertStatus(200)->assertJsonPath('data.reused', false);
        $second->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.reused', true)
            ->assertJsonPath('data.id', $first->json('data.id'))
            // 复用分支同样要建房：上次建房失败的会诊要能靠重试恢复
            ->assertJsonPath('data.ownerJoinUrl', $this->room->ownerJoinUrl);

        $this->assertSame(1, $this->countFor($org));
        $this->assertCount(2, $this->room->calls);
        $this->assertSame($first->json('data.consultNo'), $this->room->calls[1]['consultNo']);
    }

    public function test_只传事件不做幂等校验(): void
    {
        $org = $this->makeOrg();
        $viewer = $this->makeUser(['org_id' => $org->id]);
        $this->makeUsableQueue($org, null);

        $body = [
            'source' => 'AMBULANCE',
            'eventId' => (string) $this->makeEventId(),
            'targetOrgId' => (string) $org->id,
        ];

        $this->actingAs($viewer, 'api')->postJson(self::URL, $body)->assertJsonPath('data.reused', false);
        $this->actingAs($viewer, 'api')->postJson(self::URL, $body)->assertJsonPath('data.reused', false);

        $this->assertSame(2, $this->countFor($org));
    }

    public function test_会诊室建房失败时保留本地单并标记待重试(): void
    {
        $this->room->ok = false;

        $org = $this->makeOrg();
        $viewer = $this->makeUser(['org_id' => $org->id]);
        $this->makeUsableQueue($org, null);

        $response = $this->actingAs($viewer, 'api')->postJson(self::URL, [
            'source' => 'AMBULANCE',
            'targetOrgId' => (string) $org->id,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.mediaMode', 'PLACEHOLDER')
            ->assertJsonPath('data.rtcSyncStatus', 2)
            ->assertJsonPath('data.ownerJoinUrl', null);

        $this->assertStringContainsString('音视频未就绪', (string) $response->json('msg'));
        $this->assertDatabaseHas('cst_consultation', [
            'id' => $response->json('data.id'),
            'media_mode' => 'PLACEHOLDER',
            'rtc_sync_status' => 2,
        ]);
    }

    public function test_标题按来源与患者姓名自动生成(): void
    {
        $org = $this->makeOrg();
        $viewer = $this->makeUser(['org_id' => $org->id]);
        $this->makeUsableQueue($org, null);
        $patient = $this->makePatient(['name' => '张三']);

        $response = $this->actingAs($viewer, 'api')->postJson(self::URL, [
            'source' => 'AMBULANCE',
            'patientId' => (string) $patient->id,
            'targetOrgId' => (string) $org->id,
        ]);

        $response->assertStatus(200)->assertJsonPath('data.title', '救护车-张三');
    }

    public function test_申请人字段取登录用户不接受前端伪造(): void
    {
        $org = $this->makeOrg();
        $dept = $this->makeDept($org);
        $viewer = $this->makeUser(['org_id' => $org->id, 'dept_id' => $dept->id]);
        $someoneElse = $this->makeUser();
        $this->makeUsableQueue($org, null);

        $response = $this->actingAs($viewer, 'api')->postJson(self::URL, [
            'source' => 'AMBULANCE',
            'targetOrgId' => (string) $org->id,
            'applicantId' => (string) $someoneElse->id,
            'applicantOrgId' => '999999',
        ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('cst_consultation', [
            'id' => $response->json('data.id'),
            'applicant_id' => $viewer->id,
            'applicant_org_id' => $org->id,
            'applicant_dept_id' => $dept->id,
        ]);
    }

    public function test_患者不存在返回404(): void
    {
        $org = $this->makeOrg();
        $viewer = $this->makeUser(['org_id' => $org->id]);
        $this->makeUsableQueue($org, null);

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL, [
                'source' => 'AMBULANCE',
                'patientId' => '999999999',
                'targetOrgId' => (string) $org->id,
            ])
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    public function test_指定医生不存在返回404(): void
    {
        $org = $this->makeOrg();
        $viewer = $this->makeUser(['org_id' => $org->id]);

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL, [
                'source' => 'AMBULANCE',
                'targetOrgId' => (string) $org->id,
                'targetDoctorId' => '999999999',
            ])
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    /**
     * 统计目标机构为指定机构的会诊单。
     *
     * 不能用全表 count：测试库会残留联调/演示数据，
     * 全表计数会把这些数据算进用例断言里。
     */
    private function countFor(OrgOrganization $org): int
    {
        return CstConsultation::query()->where('target_org_id', $org->id)->count();
    }
}
