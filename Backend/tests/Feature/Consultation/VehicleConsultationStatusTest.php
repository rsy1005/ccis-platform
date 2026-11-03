<?php

namespace Tests\Feature\Consultation;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\ConsultationFixtures;
use Tests\TestCase;

/**
 * 4.3.20 车辆会诊状态查询。
 *
 * 重点：车辆不存在 404、无进行中会诊返回未连接默认态、
 * 最近一次未结束会诊、参与人只含接诊/参与方、软删参与人过滤。
 */
class VehicleConsultationStatusTest extends TestCase
{
    use ConsultationFixtures;
    use DatabaseTransactions;

    private const URL = '/api/v1/vehicles';

    public function test_未登录查询车辆会诊状态返回401(): void
    {
        $this->getJson(self::URL.'/1/consultation-status')
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_车辆不存在返回404(): void
    {
        $operator = $this->makeUser();

        $this->actingAs($operator, 'api')
            ->getJson(self::URL.'/999999999/consultation-status')
            ->assertStatus(404)
            ->assertJsonPath('code', 30001)
            ->assertJsonPath('msg', '车辆不存在');
    }

    public function test_无进行中会诊返回未连接默认态(): void
    {
        $operator = $this->makeUser();
        $vehicle = $this->makeAmbulance();

        $this->actingAs($operator, 'api')
            ->getJson(self::URL.'/'.$vehicle->id.'/consultation-status')
            ->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.vehicleId', (string) $vehicle->id)
            ->assertJsonPath('data.vehicleCode', $vehicle->vehicle_code)
            ->assertJsonPath('data.consultationId', null)
            ->assertJsonPath('data.consultNo', null)
            ->assertJsonPath('data.mediaMode', null)
            ->assertJsonPath('data.rtcStatus', 'NOT_CONNECTED')
            ->assertJsonPath('data.participants', null);
    }

    public function test_返回最近一次未结束会诊与参与人(): void
    {
        $operator = $this->makeUser();
        $vehicle = $this->makeAmbulance();

        $old = $this->makeConsultation([
            'vehicle_id' => $vehicle->id,
            'status' => 'ACCEPTED',
            'media_mode' => 'RTC',
        ]);
        $old->forceFill(['rtc_status' => 'WAITING'])->saveQuietly();
        $this->ageConsultation($old, 30);

        $latest = $this->makeConsultation([
            'vehicle_id' => $vehicle->id,
            'status' => 'IN_PROGRESS',
            'media_mode' => 'RTC',
        ]);
        // 房间字段唯一写入方是会诊室，夹具用 forceFill 模拟
        $latest->forceFill(['rtc_status' => 'CONNECTED'])->saveQuietly();

        $this->makeParticipant($latest, [
            'user_id' => $operator->id,
            'role' => 1,
            'role_name' => '申请人',
            'name' => '申请人',
        ]);
        $doctor = $this->makeParticipant($latest, [
            'user_id' => $this->makeUser()->id,
            'role' => 2,
            'role_name' => '接诊',
            'name' => '李四',
            'online' => true,
        ]);
        $guest = $this->makeParticipant($latest, [
            'user_id' => $this->makeUser()->id,
            'role' => 3,
            'role_name' => '参与方',
            'name' => '王五',
            'online' => true,
        ]);
        $removed = $this->makeParticipant($latest, [
            'user_id' => $this->makeUser()->id,
            'role' => 3,
            'role_name' => '参与方',
            'name' => '已移除',
        ]);
        $removed->delete();

        $response = $this->actingAs($operator, 'api')
            ->getJson(self::URL.'/'.$vehicle->id.'/consultation-status');

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.vehicleId', (string) $vehicle->id)
            ->assertJsonPath('data.vehicleCode', $vehicle->vehicle_code)
            ->assertJsonPath('data.consultationId', (string) $latest->id)
            ->assertJsonPath('data.consultNo', $latest->consult_no)
            ->assertJsonPath('data.mediaMode', 'RTC')
            ->assertJsonPath('data.rtcStatus', 'CONNECTED')
            ->assertJsonPath('data.participants.0.role', 2)
            ->assertJsonPath('data.participants.0.roleName', '接诊')
            ->assertJsonPath('data.participants.0.online', true)
            ->assertJsonPath('data.participants.1.role', 3)
            ->assertJsonPath('data.participants.1.name', '王五');

        $this->assertSame((string) $doctor->user_id, $response->json('data.participants.0.userId'));
        $this->assertSame((string) $guest->user_id, $response->json('data.participants.1.userId'));

        // 申请人（role=1）与已软删参与人不出现在本接口
        $this->assertCount(2, $response->json('data.participants'));
    }

    public function test_已结束与已取消会诊不参与状态返回(): void
    {
        $operator = $this->makeUser();
        $vehicle = $this->makeAmbulance();

        $active = $this->makeConsultation([
            'vehicle_id' => $vehicle->id,
            'status' => 'ACCEPTED',
        ]);
        $this->ageConsultation($active, 30);

        $this->makeConsultation([
            'vehicle_id' => $vehicle->id,
            'status' => 'FINISHED',
        ]);

        $cancelled = $this->makeConsultation([
            'vehicle_id' => $vehicle->id,
            'status' => 'CANCELLED',
        ]);
        $cancelled->delete();

        $this->actingAs($operator, 'api')
            ->getJson(self::URL.'/'.$vehicle->id.'/consultation-status')
            ->assertStatus(200)
            ->assertJsonPath('data.consultationId', (string) $active->id)
            ->assertJsonPath('data.consultNo', $active->consult_no);
    }
}
