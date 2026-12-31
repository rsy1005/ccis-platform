<?php

namespace Tests\Feature\FiveCenters;

use App\Models\CtrCenter;
use App\Models\CtrPatient;
use App\Models\CtrReceiveConsultation;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * 五大中心（接口文档 02 §4.5）：
 * 4.5.1 概览 / 4.5.2 在管患者 / 4.5.3 接收会诊列表 /
 * 4.5.4 接单 / 4.5.5 完成处理（状态机 + version 乐观锁 + 幂等）。
 */
class FiveCentersTest extends TestCase
{
    use DatabaseTransactions;

    private CtrCenter $center;

    protected function setUp(): void
    {
        parent::setUp();

        $this->center = CtrCenter::create([
            'center_code' => 'CHEST',
            'name' => '胸痛中心',
            'dept_id' => null,
            'report_configured' => false,
            'duty_doctor_id' => null,
            'enabled' => true,
            'sort_no' => 1,
        ]);
    }

    private function createConsultation(array $overrides = []): CtrReceiveConsultation
    {
        return CtrReceiveConsultation::create(array_merge([
            'consult_no' => 'RCT-TEST-001',
            'center_id' => $this->center->id,
            'source' => CtrReceiveConsultation::SOURCE_AMBULANCE,
            'source_name' => '川A·12001',
            'patient_name' => '测试患者',
            'gender' => 'MALE',
            'age' => 60,
            'chief_complaint' => '胸痛 2 小时',
            'initiator_name' => '随车医生',
            'status' => CtrReceiveConsultation::STATUS_PENDING,
            'version' => 0,
        ], $overrides));
    }

    public function test_overview_returns_stats_contract(): void
    {
        $this->createConsultation(['status' => CtrReceiveConsultation::STATUS_PENDING]);
        $this->createConsultation(['status' => CtrReceiveConsultation::STATUS_PROCESSING]);
        $this->createConsultation(['source' => CtrReceiveConsultation::SOURCE_GRASSROOTS, 'status' => CtrReceiveConsultation::STATUS_PROCESSED]);

        $response = $this->getJson('/api/v1/five-centers/CHEST/overview', $this->adminHeaders());

        $response->assertStatus(200);
        $this->assertSame('CHEST', $response->json('data.centerCode'));
        $this->assertSame('胸痛中心', $response->json('data.centerName'));
        // 120 车来源 2 条（第 3 条为 GRASSROOTS）
        $this->assertSame(2, $response->json('data.stats.call120Count'));
        $this->assertSame(1, $response->json('data.stats.pendingCount'));
        // 已响应 = PROCESSING + PROCESSED
        $this->assertSame(2, $response->json('data.stats.respondedCount'));
        $this->assertFalse($response->json('data.stats.reportConfigured'));
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $response->json('data.updatedAt'));
    }

    public function test_overview_unknown_center_returns_404(): void
    {
        $this->getJson('/api/v1/five-centers/NOT_A_CENTER/overview', $this->adminHeaders())
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    public function test_patient_list_returns_contract_and_filters(): void
    {
        $patientId = \App\Models\PatPatient::factory()->create(['name' => '在管患者甲'])->id;
        CtrPatient::create([
            'center_id' => $this->center->id,
            'patient_id' => $patientId,
            'stage' => 'PROCESSING',
            'bed_no' => 'CCU-03',
            'status' => CtrPatient::STATUS_ACTIVE,
            'joined_at' => now(),
        ]);
        CtrPatient::create([
            'center_id' => $this->center->id,
            'patient_id' => \App\Models\PatPatient::factory()->create()->id,
            'stage' => 'PENDING',
            'bed_no' => null,
            'status' => CtrPatient::STATUS_ACTIVE,
            'joined_at' => now(),
        ]);

        $response = $this->getJson('/api/v1/five-centers/CHEST/patients?stage=PROCESSING', $this->adminHeaders());

        $response->assertStatus(200);
        $this->assertSame(1, $response->json('data.total'));

        $row = $response->json('data.list.0');
        $this->assertSame('在管患者甲', $row['name']);
        $this->assertSame('CCU-03', $row['bedNo']);
        $this->assertSame('PROCESSING', $row['stage']);
        $this->assertArrayHasKey('dutyDoctorName', $row);
        $this->assertArrayHasKey('joinedAt', $row);
    }

    public function test_receive_consultation_list_returns_contract(): void
    {
        $this->createConsultation();
        $this->createConsultation([
            'consult_no' => 'RCT-TEST-002',
            'source' => CtrReceiveConsultation::SOURCE_GRASSROOTS,
            'status' => CtrReceiveConsultation::STATUS_PROCESSED,
            'handler_name' => '值班医生',
            'handled_at' => now(),
            'note' => '已处理',
            'version' => 2,
        ]);

        $response = $this->getJson('/api/v1/five-centers/CHEST/receive-consultations?status=PENDING', $this->adminHeaders());

        $response->assertStatus(200);
        $this->assertSame(1, $response->json('data.total'));

        $row = $response->json('data.list.0');
        $this->assertSame('RCT-TEST-001', $row['consultNo']);
        $this->assertSame('AMBULANCE', $row['source']);
        $this->assertSame('PENDING', $row['status']);
        // version 字段供接单/完成动作回传乐观锁
        $this->assertSame(0, $row['version']);
    }

    public function test_accept_transitions_pending_to_processing(): void
    {
        $row = $this->createConsultation();

        $response = $this->postJson(
            "/api/v1/five-centers/CHEST/receive-consultations/{$row->id}/accept",
            ['version' => 0],
            $this->adminHeaders()
        );

        $response->assertStatus(200);
        $this->assertSame('PROCESSING', $response->json('data.status'));
        $this->assertSame(1, $response->json('data.version'));
        $this->assertNotNull($response->json('data.handlerName'));

        $row->refresh();
        $this->assertSame(CtrReceiveConsultation::STATUS_PROCESSING, $row->status);
        $this->assertSame(1, $row->version);
    }

    public function test_accept_is_idempotent_for_non_pending(): void
    {
        $row = $this->createConsultation(['status' => CtrReceiveConsultation::STATUS_PROCESSING, 'version' => 1]);

        // 重复接单幂等：返回当前数据、版本号不变
        $this->postJson(
            "/api/v1/five-centers/CHEST/receive-consultations/{$row->id}/accept",
            ['version' => 1],
            $this->adminHeaders()
        )
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'PROCESSING')
            ->assertJsonPath('data.version', 1);

        $row->refresh();
        $this->assertSame(1, $row->version);
    }

    public function test_accept_rejects_version_conflict(): void
    {
        $row = $this->createConsultation();

        $this->postJson(
            "/api/v1/five-centers/CHEST/receive-consultations/{$row->id}/accept",
            ['version' => 9],
            $this->adminHeaders()
        )
            ->assertStatus(409)
            ->assertJsonPath('code', 30008);
    }

    public function test_complete_requires_processing_and_note(): void
    {
        // 待处理直接完成 → 409 状态不允许
        $pending = $this->createConsultation();
        $this->postJson(
            "/api/v1/five-centers/CHEST/receive-consultations/{$pending->id}/complete",
            ['note' => '意见', 'version' => 0],
            $this->adminHeaders()
        )
            ->assertStatus(409)
            ->assertJsonPath('code', 40002);

        // 处理中 → 已处理
        $processing = $this->createConsultation(['status' => CtrReceiveConsultation::STATUS_PROCESSING, 'version' => 1]);
        $this->postJson(
            "/api/v1/five-centers/CHEST/receive-consultations/{$processing->id}/complete",
            ['note' => '已启动导管室备用', 'version' => 1],
            $this->adminHeaders()
        )
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'PROCESSED')
            ->assertJsonPath('data.version', 2)
            ->assertJsonPath('data.note', '已启动导管室备用');

        $processing->refresh();
        $this->assertSame(CtrReceiveConsultation::STATUS_PROCESSED, $processing->status);
        $this->assertNotNull($processing->handled_at);
    }

    public function test_complete_is_idempotent_and_validates_params(): void
    {
        $row = $this->createConsultation(['status' => CtrReceiveConsultation::STATUS_PROCESSED, 'version' => 2, 'note' => '已完成']);

        // 重复完成幂等
        $this->postJson(
            "/api/v1/five-centers/CHEST/receive-consultations/{$row->id}/complete",
            ['note' => '重复意见', 'version' => 2],
            $this->adminHeaders()
        )
            ->assertStatus(200)
            ->assertJsonPath('data.note', '已完成')
            ->assertJsonPath('data.version', 2);

        // note 缺失 → 422
        $this->postJson(
            "/api/v1/five-centers/CHEST/receive-consultations/{$row->id}/complete",
            ['version' => 2],
            $this->adminHeaders()
        )
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_actions_require_authentication(): void
    {
        $this->postJson('/api/v1/five-centers/CHEST/receive-consultations/1/accept', ['version' => 0])
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }
}
