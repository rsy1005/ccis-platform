<?php

namespace Tests\Feature\Consultation;

use App\Models\CstConsultationHandover;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Tests\Support\ConsultationFixtures;
use Tests\TestCase;

/**
 * 4.3.3 会诊单详情查询。
 *
 * 重点：承接块冻结口径（接单后 waitingSeconds 不再增长）、
 * handover 空/非空两种形态、患者身份状态，以及不返回参与人/意见/素材。
 */
class ConsultationDetailTest extends TestCase
{
    use ConsultationFixtures;
    use DatabaseTransactions;

    public function test_未登录访问返回401(): void
    {
        $this->getJson('/api/v1/consultations/1')
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_会诊单不存在返回404(): void
    {
        $viewer = $this->makeUser();

        $this->actingAs($viewer, 'api')
            ->getJson('/api/v1/consultations/999999999')
            ->assertStatus(404)
            ->assertJsonPath('code', 30001)
            ->assertJsonPath('msg', '会诊单不存在');
    }

    public function test_返回会诊单完整信息(): void
    {
        $fixture = $this->seedDetailFixture();

        $response = $this->actingAs($fixture['viewer'], 'api')
            ->getJson('/api/v1/consultations/'.$fixture['consultation']->id);

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.consultNo', $fixture['consultation']->consult_no)
            ->assertJsonPath('data.title', '急性胸痛远程会诊')
            ->assertJsonPath('data.status', 'ACCEPTED')
            ->assertJsonPath('data.source', 'AMBULANCE')
            ->assertJsonPath('data.patient.patientNo', $fixture['patient']->patient_no)
            ->assertJsonPath('data.patient.name', '张三')
            ->assertJsonPath('data.patient.gender', 'MALE')
            ->assertJsonPath('data.patient.age', 56)
            ->assertJsonPath('data.patient.patientType', 'FORMAL')
            ->assertJsonPath('data.patient.identityStatus', 'FORMAL')
            ->assertJsonPath('data.applicantOrgName', '成都市急救中心')
            ->assertJsonPath('data.applicantDeptName', '急诊科')
            ->assertJsonPath('data.applicantName', '申请医生')
            ->assertJsonPath('data.targetOrgName', '华西医院')
            ->assertJsonPath('data.targetDeptName', '急诊科')
            ->assertJsonPath('data.targetDoctorName', '李四')
            ->assertJsonPath('data.rtcUrl', 'http://localhost:5173')
            ->assertJsonPath('data.rtcSessionId', 'sess-cns-60001')
            ->assertJsonPath('data.roomId', 'room-cns-60001')
            ->assertJsonPath('data.roomStatus', 'ACTIVE')
            ->assertJsonPath('data.assignment.status', 'ACCEPTED')
            ->assertJsonPath('data.assignment.assigneeName', '李四')
            ->assertJsonPath('data.assignment.fallbackDoctorName', '李主任')
            ->assertJsonPath('data.assignment.waitingSeconds', 1260)
            // 接单后时限状态固定 NORMAL，不再随等待时长升级
            ->assertJsonPath('data.assignment.slaStatus', 'NORMAL')
            ->assertJsonPath('data.handover', null)
            ->assertJsonPath('data.version', 1);

        // 详情不返回明细列表
        $this->assertArrayNotHasKey('participants', $response->json('data'));
        $this->assertArrayNotHasKey('opinions', $response->json('data'));
        $this->assertArrayNotHasKey('materials', $response->json('data'));
    }

    public function test_存在待确认转交时返回handover块(): void
    {
        $fixture = $this->seedDetailFixture();
        $from = $fixture['doctor'];
        $to = $this->makeUser(['name' => '王五']);
        $operator = $fixture['viewer'];

        CstConsultationHandover::query()->create([
            'consultation_id' => $fixture['consultation']->id,
            'from_doctor_id' => $from->id,
            'to_doctor_id' => $to->id,
            'reason' => '需心内科专科评估',
            'status' => 'PENDING',
            'created_by' => $operator->id,
            'expires_at' => Carbon::now()->addMinutes(10),
        ]);

        $this->actingAs($operator, 'api')
            ->getJson('/api/v1/consultations/'.$fixture['consultation']->id)
            ->assertStatus(200)
            ->assertJsonPath('data.handover.status', 'PENDING')
            ->assertJsonPath('data.handover.fromDoctorName', '李四')
            ->assertJsonPath('data.handover.toDoctorName', '王五')
            ->assertJsonPath('data.handover.reason', '需心内科专科评估')
            ->assertJsonPath('data.handover.rejectReason', null)
            ->assertJsonPath('data.handover.createdByName', '申请医生');
    }

    public function test_无患者时不返回患者块(): void
    {
        $viewer = $this->makeUser();
        $consultation = $this->makeConsultation(['applicant_id' => $viewer->id]);

        $this->actingAs($viewer, 'api')
            ->getJson('/api/v1/consultations/'.$consultation->id)
            ->assertStatus(200)
            ->assertJsonPath('data.patient', null)
            ->assertJsonPath('data.assignment.assigneeId', null);
    }

    public function test_非参与人查看详情返回403(): void
    {
        $consultation = $this->makeConsultation(['applicant_id' => $this->makeUser()->id]);

        $this->actingAs($this->makeUser(), 'api')
            ->getJson('/api/v1/consultations/'.$consultation->id)
            ->assertStatus(403)
            ->assertJsonPath('code', 20005)
            ->assertJsonPath('msg', '您不是该会诊的参与人，无权查看该会诊');
    }

    public function test_管理员可查看非本人发起的会诊详情(): void
    {
        $consultation = $this->makeConsultation(['applicant_id' => $this->makeUser()->id]);
        $admin = $this->makeUser(['name' => '系统管理员', 'occupation' => 'ADMIN']);

        $this->actingAs($admin, 'api')
            ->getJson('/api/v1/consultations/'.$consultation->id)
            ->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.id', (string) $consultation->id);
    }

    public function test_详情返回备注结论与时间字段(): void
    {
        $fixture = $this->seedDetailFixture();

        $fixture['consultation']->forceFill([
            'remark' => '患者胸痛 30 分钟',
            'conclusion' => '考虑急性冠脉综合征',
            'started_at' => Carbon::parse('2026-10-27 09:44:00'),
            'finished_at' => Carbon::parse('2026-10-27 10:12:00'),
        ])->saveQuietly();

        $this->actingAs($fixture['viewer'], 'api')
            ->getJson('/api/v1/consultations/'.$fixture['consultation']->id)
            ->assertStatus(200)
            ->assertJsonPath('data.remark', '患者胸痛 30 分钟')
            ->assertJsonPath('data.conclusion', '考虑急性冠脉综合征')
            ->assertJsonPath('data.startedAt', '2026-10-27 09:44:00')
            ->assertJsonPath('data.finishedAt', '2026-10-27 10:12:00')
            ->assertJsonPath('data.cancelledAt', null);
    }

    public function test_已取消会诊详情仍可查看并返回取消时间(): void
    {
        $fixture = $this->seedDetailFixture();
        $fixture['consultation']->forceFill(['status' => 'CANCELLED'])->saveQuietly();
        $fixture['consultation']->delete();
        $cancelledAt = $fixture['consultation']->deleted_at->format('Y-m-d H:i:s');

        $this->actingAs($fixture['viewer'], 'api')
            ->getJson('/api/v1/consultations/'.$fixture['consultation']->id)
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'CANCELLED')
            ->assertJsonPath('data.cancelledAt', $cancelledAt);
    }

    public function test_患者已软删时详情仍返回患者块(): void
    {
        $fixture = $this->seedDetailFixture();
        $fixture['patient']->delete();

        $this->actingAs($fixture['viewer'], 'api')
            ->getJson('/api/v1/consultations/'.$fixture['consultation']->id)
            ->assertStatus(200)
            ->assertJsonPath('data.patient.name', '张三')
            ->assertJsonPath('data.patient.patientNo', $fixture['patient']->patient_no);
    }

    /**
     * 详情场景：申请机构与接收机构分开、指定医生、已有接单人、房间字段齐备。
     *
     * @return array<string, mixed>
     */
    private function seedDetailFixture(): array
    {
        $applicantOrg = $this->makeOrg('成都市急救中心');
        $applicantDept = $this->makeDept($applicantOrg, '急诊科');
        $targetOrg = $this->makeOrg('华西医院');
        $targetDept = $this->makeDept($targetOrg, '急诊科');

        $viewer = $this->makeUser([
            'name' => '申请医生',
            'org_id' => $applicantOrg->id,
            'dept_id' => $applicantDept->id,
        ]);
        $doctor = $this->makeUser([
            'name' => '李四',
            'org_id' => $targetOrg->id,
            'dept_id' => $targetDept->id,
        ]);
        $fallback = $this->makeUser(['name' => '李主任', 'phone' => '13800000000']);
        $patient = $this->makePatient();

        $queue = $this->makeQueue($targetOrg, $targetDept, ['fallback_doctor_id' => $fallback->id]);

        $consultation = $this->makeConsultation([
            'title' => '急性胸痛远程会诊',
            'status' => 'ACCEPTED',
            'patient_id' => $patient->id,
            'applicant_id' => $viewer->id,
            'applicant_org_id' => $applicantOrg->id,
            'applicant_dept_id' => $applicantDept->id,
            'target_org_id' => $targetOrg->id,
            'target_dept_id' => $targetDept->id,
            'target_doctor_id' => $doctor->id,
            'queue_id' => $queue->id,
            'assignment_status' => 'ACCEPTED',
            'assignee_id' => $doctor->id,
            'assigned_at' => Carbon::parse('2026-10-27 09:41:00'),
            'sla_deadline' => Carbon::parse('2026-10-27 09:50:00'),
            'media_mode' => 'RTC',
            'rtc_sync_status' => 1,
            'version' => 1,
        ]);

        // 房间字段唯一写入方是会诊室（不在模型 fillable 内），夹具用 forceFill 模拟其写入结果
        $consultation->forceFill([
            'rtc_status' => 'WAITING',
            'room_status' => 'ACTIVE',
            'rtc_session_id' => 'sess-cns-60001',
            'room_id' => 'room-cns-60001',
            'rtc_url' => 'http://localhost:5173',
            'created_at' => Carbon::parse('2026-10-27 09:20:00'),
        ])->saveQuietly();

        $consultation->refresh();

        return [
            'viewer' => $viewer,
            'doctor' => $doctor,
            'patient' => $patient,
            'consultation' => $consultation,
        ];
    }
}
