<?php

namespace Tests\Feature\Consultation;

use App\Services\Consultation\Room\RoomClientInterface;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\ConsultationFixtures;
use Tests\Support\FakeRoomClient;
use Tests\TestCase;

/**
 * 4.3.9 获取入会链接。
 *
 * 重点：逐人现签、房主/受邀人角色判定、探活 404 按同一 consultNo 重建、
 * 非房主不得为他人签链接、链接不落库。
 */
class ConsultationJoinLinkTest extends TestCase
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

    public function test_未登录获取入会链接返回401(): void
    {
        $this->getJson(self::URL.'/1/join-link')
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_会诊单不存在返回404(): void
    {
        $operator = $this->makeUser();

        $this->actingAs($operator, 'api')
            ->getJson(self::URL.'/999999999/join-link')
            ->assertStatus(404)
            ->assertJsonPath('code', 30001)
            ->assertJsonPath('msg', '会诊单不存在');
    }

    public function test_申请人默认获取房主链接并探活房间(): void
    {
        $fixture = $this->seedRoomConsultation();

        $response = $this->actingAs($fixture['applicant'], 'api')
            ->getJson(self::URL.'/'.$fixture['consultation']->id.'/join-link');

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.consultationId', (string) $fixture['consultation']->id)
            ->assertJsonPath('data.role', 'OWNER')
            ->assertJsonPath('data.expireAt', '2026-10-27 10:15:00')
            ->assertJsonPath('data.rtcStatus', 'WAITING')
            ->assertJsonPath('data.joinUrl', $this->room->joinUrl);

        $this->assertSame(['sess-jl-'.$fixture['consultation']->id], $this->room->probed);
        $this->assertSame('OWNER', $this->room->links[0]['role']);
        $this->assertSame((string) $fixture['applicant']->id, $this->room->links[0]['userId']);
    }

    /**
     * 接诊医生拿受邀专家链接，不认领房主。
     *
     * 会诊室一个房间只有一个房主，房主会被标注成「申请人」；接诊医生若也拿
     * ownerTicket，会诊室里会出现两个「申请人」，发起人身份串位。
     */
    public function test_接诊医生获取受邀专家链接(): void
    {
        $fixture = $this->seedRoomConsultation();
        $doctor = $fixture['doctor'];

        $this->actingAs($doctor, 'api')
            ->getJson(self::URL.'/'.$fixture['consultation']->id.'/join-link')
            ->assertStatus(200)
            ->assertJsonPath('data.role', 'GUEST');

        $this->assertSame((string) $doctor->id, $this->room->links[0]['userId']);
        $this->assertSame('GUEST', $this->room->links[0]['role']);
    }

    public function test_房主可为受邀专家获取受邀人链接(): void
    {
        $fixture = $this->seedRoomConsultation();
        $guest = $this->makeUser(['name' => '受邀专家']);

        $this->actingAs($fixture['applicant'], 'api')
            ->getJson(self::URL.'/'.$fixture['consultation']->id.'/join-link?userId='.$guest->id)
            ->assertStatus(200)
            ->assertJsonPath('data.role', 'GUEST');

        $this->assertSame((string) $guest->id, $this->room->links[0]['userId']);
        $this->assertSame('受邀专家', $this->room->links[0]['name']);
    }

    public function test_入会链接有效期按本地时区输出(): void
    {
        $fixture = $this->seedRoomConsultation();
        // 会诊室真实返回 UTC（带 Z），不能原样输出成比本地早 8 小时
        $this->room->expireAt = '2026-10-27T02:15:00.726699045Z';

        $this->actingAs($fixture['applicant'], 'api')
            ->getJson(self::URL.'/'.$fixture['consultation']->id.'/join-link')
            ->assertStatus(200)
            ->assertJsonPath('data.expireAt', '2026-10-27 10:15:00');
    }

    public function test_非参与人为自己获取链接返回403(): void
    {
        $fixture = $this->seedRoomConsultation();
        $stranger = $this->makeUser(['occupation' => 'DOCTOR']);

        $this->actingAs($stranger, 'api')
            ->getJson(self::URL.'/'.$fixture['consultation']->id.'/join-link')
            ->assertStatus(403)
            ->assertJsonPath('code', 20005)
            ->assertJsonPath('msg', '您不是该会诊的参与人，无权获取入会链接');

        $this->assertSame([], $this->room->links);
    }

    public function test_管理员以受邀人身份获取入会链接(): void
    {
        $fixture = $this->seedRoomConsultation();
        $admin = $this->makeUser(['name' => '系统管理员', 'occupation' => 'ADMIN']);

        $this->actingAs($admin, 'api')
            ->getJson(self::URL.'/'.$fixture['consultation']->id.'/join-link')
            ->assertStatus(200)
            ->assertJsonPath('data.role', 'GUEST')
            ->assertJsonPath('data.joinUrl', $this->room->joinUrl);

        $this->assertSame((string) $admin->id, $this->room->links[0]['userId']);
    }

    public function test_非房主为他人获取链接返回403(): void
    {
        $fixture = $this->seedRoomConsultation();
        $stranger = $this->makeUser();
        $guest = $this->makeUser();

        $this->actingAs($stranger, 'api')
            ->getJson(self::URL.'/'.$fixture['consultation']->id.'/join-link?userId='.$guest->id)
            ->assertStatus(403)
            ->assertJsonPath('code', 20005);

        $this->assertSame([], $this->room->links);
    }

    public function test_指定人员不存在返回404(): void
    {
        $fixture = $this->seedRoomConsultation();

        $this->actingAs($fixture['applicant'], 'api')
            ->getJson(self::URL.'/'.$fixture['consultation']->id.'/join-link?userId=999999999')
            ->assertStatus(404)
            ->assertJsonPath('code', 30001)
            ->assertJsonPath('msg', '目标人员不存在');
    }

    public function test_userId格式非法返回422(): void
    {
        $fixture = $this->seedRoomConsultation();

        $this->actingAs($fixture['applicant'], 'api')
            ->getJson(self::URL.'/'.$fixture['consultation']->id.'/join-link?userId=abc')
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_探活404时按同一会诊编号重建房间再签发(): void
    {
        $fixture = $this->seedRoomConsultation();
        $this->room->probeNotFound = true;

        $this->actingAs($fixture['applicant'], 'api')
            ->getJson(self::URL.'/'.$fixture['consultation']->id.'/join-link')
            ->assertStatus(200)
            ->assertJsonPath('data.role', 'OWNER');

        $this->assertSame(1, count($this->room->calls));
        $this->assertSame($fixture['consultation']->consult_no, $this->room->calls[0]['consultNo']);
        // 重建返回的新 sessionId 被本次签发使用，而不是旧的 sessionId
        $this->assertSame('sess-'.$fixture['consultation']->consult_no, $this->room->links[0]['sessionId']);
    }

    public function test_本地无房间号时直接建房(): void
    {
        $fixture = $this->seedRoomConsultation(false);

        $this->actingAs($fixture['applicant'], 'api')
            ->getJson(self::URL.'/'.$fixture['consultation']->id.'/join-link')
            ->assertStatus(200)
            ->assertJsonPath('data.role', 'OWNER');

        $this->assertSame([], $this->room->probed);
        $this->assertSame(1, count($this->room->calls));
    }

    public function test_探活失败不是404时返回503(): void
    {
        $fixture = $this->seedRoomConsultation();
        $this->room->ok = false;

        $this->actingAs($fixture['applicant'], 'api')
            ->getJson(self::URL.'/'.$fixture['consultation']->id.'/join-link')
            ->assertStatus(503)
            ->assertJsonPath('code', 50008);
    }

    public function test_签发链接失败返回503(): void
    {
        $fixture = $this->seedRoomConsultation();
        $this->room->joinLinkOk = false;

        $this->actingAs($fixture['applicant'], 'api')
            ->getJson(self::URL.'/'.$fixture['consultation']->id.'/join-link')
            ->assertStatus(503)
            ->assertJsonPath('code', 50008);
    }

    public function test_入会链接不落库(): void
    {
        $fixture = $this->seedRoomConsultation();

        $this->actingAs($fixture['applicant'], 'api')
            ->getJson(self::URL.'/'.$fixture['consultation']->id.'/join-link')
            ->assertStatus(200);

        $fresh = $fixture['consultation']->refresh();

        $this->assertNull($fresh->join_token);
        $this->assertNull($fresh->owner_token);
    }

    /**
     * @return array<string, mixed>
     */
    private function seedRoomConsultation(bool $withRoom = true): array
    {
        $applicant = $this->makeUser(['name' => '申请人']);
        $doctor = $this->makeUser(['name' => '接诊医生']);

        $consultation = $this->makeConsultation([
            'applicant_id' => $applicant->id,
            'accepted_doctor_id' => $doctor->id,
            'assignee_id' => $doctor->id,
            'status' => 'ACCEPTED',
        ]);

        if ($withRoom) {
            $consultation->forceFill([
                'rtc_session_id' => 'sess-jl-'.$consultation->id,
                'rtc_status' => 'WAITING',
                'room_status' => 'ACTIVE',
                'media_mode' => 'RTC',
            ])->saveQuietly();
        }

        return [
            'applicant' => $applicant,
            'doctor' => $doctor,
            'consultation' => $consultation->refresh(),
        ];
    }
}
