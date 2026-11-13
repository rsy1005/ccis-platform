<?php

namespace Tests\Feature\Consultation;

use App\Services\Consultation\Room\RoomClientInterface;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Tests\Support\ConsultationFixtures;
use Tests\Support\FakeRoomClient;
use Tests\TestCase;

/**
 * 4.3.28 会诊统一工作区。
 *
 * 重点：一次返回详情/承接/参与人/意见/房间/入会链接/可用动作、
 * 非参与人 403、已结束与已取消仅可查看、joinUrl 现签失败降级 null、
 * 参与人与意见最多 20 条且意见倒序。
 */
class ConsultationWorkspaceTest extends TestCase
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

    public function test_未登录访问返回401(): void
    {
        $this->getJson(self::URL.'/1/workspace')
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_会诊单不存在返回404(): void
    {
        $this->actingAs($this->makeUser(), 'api')
            ->getJson(self::URL.'/999999999/workspace')
            ->assertStatus(404)
            ->assertJsonPath('code', 30001)
            ->assertJsonPath('msg', '会诊单不存在');
    }

    public function test_申请人可进入并拿到工作区全部数据(): void
    {
        $applicant = $this->makeUser(['name' => '申请人']);
        $assignee = $this->makeUser(['name' => '李四']);

        $consultation = $this->makeConsultation([
            'applicant_id' => $applicant->id,
            'status' => 'IN_PROGRESS',
            'assignment_status' => 'ACCEPTED',
            'assignee_id' => $assignee->id,
        ]);
        // 房间字段由会诊室直写，model 未开放批量赋值，测试里用 forceFill
        $consultation->forceFill([
            'media_mode' => 'RTC',
            'rtc_status' => 'CONNECTED',
            'room_status' => 'ACTIVE',
            'rtc_session_id' => 'sess-ws-1',
        ])->save();
        $this->makeParticipant($consultation, ['user_id' => $assignee->id, 'role' => 2]);

        $response = $this->actingAs($applicant, 'api')
            ->getJson(self::URL.'/'.$consultation->id.'/workspace');

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('msg', '获取成功')
            ->assertJsonPath('data.consultation.id', (string) $consultation->id)
            ->assertJsonPath('data.consultation.status', 'IN_PROGRESS')
            ->assertJsonPath('data.assignment.status', 'ACCEPTED')
            ->assertJsonPath('data.assignment.assigneeName', '李四')
            ->assertJsonPath('data.room.mediaMode', 'RTC')
            ->assertJsonPath('data.room.rtcStatus', 'CONNECTED')
            ->assertJsonPath('data.room.roomStatus', 'ACTIVE')
            ->assertJsonPath('data.materials', [])
            ->assertJsonPath('data.permissions.canAccept', false)
            ->assertJsonPath('data.permissions.canStart', false)
            ->assertJsonPath('data.permissions.canFinish', true);

        $this->assertSame($this->room->joinUrl, $response->json('data.joinUrl'));
    }

    public function test_参与人表内的受邀人可以进入工作区(): void
    {
        $applicant = $this->makeUser();
        $guest = $this->makeUser(['name' => '受邀专家']);

        $consultation = $this->makeConsultation(['applicant_id' => $applicant->id]);
        $this->makeParticipant($consultation, ['user_id' => $guest->id, 'role' => 3]);

        $this->actingAs($guest, 'api')
            ->getJson(self::URL.'/'.$consultation->id.'/workspace')
            ->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.permissions.canAccept', true);
    }

    public function test_接诊医生可进入工作区(): void
    {
        $applicant = $this->makeUser(['name' => '申请人']);
        $accepted = $this->makeUser(['name' => '接诊医生']);

        // 负责人已不是接诊医生（如转交后原负责人退出），接诊医生本人仍要能进工作区
        $consultation = $this->makeConsultation([
            'applicant_id' => $applicant->id,
            'status' => 'IN_PROGRESS',
            'assignment_status' => 'ACCEPTED',
            'accepted_doctor_id' => $accepted->id,
        ]);

        $this->actingAs($accepted, 'api')
            ->getJson(self::URL.'/'.$consultation->id.'/workspace')
            ->assertStatus(200)
            ->assertJsonPath('code', 0);
    }

    public function test_非参与人访问返回403(): void
    {
        $consultation = $this->makeConsultation(['applicant_id' => $this->makeUser()->id]);

        $this->actingAs($this->makeUser(['occupation' => 'DOCTOR']), 'api')
            ->getJson(self::URL.'/'.$consultation->id.'/workspace')
            ->assertStatus(403)
            ->assertJsonPath('code', 20005);
    }

    public function test_管理员可进入非本人发起的会诊工作区且只读(): void
    {
        $applicant = $this->makeUser(['name' => '申请人']);
        $admin = $this->makeUser(['name' => '系统管理员', 'occupation' => 'ADMIN']);

        $consultation = $this->makeConsultation([
            'applicant_id' => $applicant->id,
            'status' => 'IN_PROGRESS',
            'assignment_status' => 'ACCEPTED',
            'assignee_id' => $applicant->id,
        ]);
        $consultation->forceFill(['rtc_session_id' => 'sess-ws-admin'])->save();

        $response = $this->actingAs($admin, 'api')
            ->getJson(self::URL.'/'.$consultation->id.'/workspace');

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.consultation.id', (string) $consultation->id)
            // 管理员旁路只放行查看，不产生任何动作权限
            ->assertJsonPath('data.permissions.canAccept', false)
            ->assertJsonPath('data.permissions.canHandover', false)
            ->assertJsonPath('data.permissions.canStart', false)
            ->assertJsonPath('data.permissions.canFinish', false);

        // 巡查旁听：仍按受邀人身份签发本人入会链接
        $this->assertSame($this->room->joinUrl, $response->json('data.joinUrl'));
        $this->assertSame('GUEST', $this->room->links[0]['role']);
        $this->assertSame((string) $admin->id, $this->room->links[0]['userId']);
    }

    public function test_管理员进入已结束会诊不签发入会链接(): void
    {
        $consultation = $this->makeConsultation([
            'applicant_id' => $this->makeUser()->id,
            'status' => 'FINISHED',
            'assignment_status' => 'ACCEPTED',
        ]);
        $admin = $this->makeUser(['occupation' => 'ADMIN']);

        $this->actingAs($admin, 'api')
            ->getJson(self::URL.'/'.$consultation->id.'/workspace')
            ->assertStatus(200)
            ->assertJsonPath('msg', '会诊已结束，仅可查看')
            ->assertJsonPath('data.joinUrl', null);
    }

    public function test_已结束会诊仅可查看(): void
    {
        $applicant = $this->makeUser();

        $consultation = $this->makeConsultation([
            'applicant_id' => $applicant->id,
            'status' => 'FINISHED',
            'assignment_status' => 'ACCEPTED',
            'assignee_id' => $applicant->id,
        ]);

        $this->actingAs($applicant, 'api')
            ->getJson(self::URL.'/'.$consultation->id.'/workspace')
            ->assertStatus(200)
            ->assertJsonPath('msg', '会诊已结束，仅可查看')
            ->assertJsonPath('data.joinUrl', null)
            ->assertJsonPath('data.permissions.canAccept', false)
            ->assertJsonPath('data.permissions.canHandover', false)
            ->assertJsonPath('data.permissions.canStart', false)
            ->assertJsonPath('data.permissions.canFinish', false);
    }

    public function test_已取消会诊仅可查看(): void
    {
        $applicant = $this->makeUser();

        $consultation = $this->makeConsultation([
            'applicant_id' => $applicant->id,
            'status' => 'CANCELLED',
        ]);

        $this->actingAs($applicant, 'api')
            ->getJson(self::URL.'/'.$consultation->id.'/workspace')
            ->assertStatus(200)
            ->assertJsonPath('msg', '会诊已取消，仅可查看')
            ->assertJsonPath('data.joinUrl', null)
            ->assertJsonPath('data.permissions.canAccept', false);
    }

    public function test_已取消并软删的会诊仍可进入查看(): void
    {
        $applicant = $this->makeUser();

        $consultation = $this->makeConsultation([
            'applicant_id' => $applicant->id,
            'status' => 'CANCELLED',
        ]);
        $consultation->delete();
        $cancelledAt = $consultation->deleted_at->format('Y-m-d H:i:s');

        $this->actingAs($applicant, 'api')
            ->getJson(self::URL.'/'.$consultation->id.'/workspace')
            ->assertStatus(200)
            ->assertJsonPath('msg', '会诊已取消，仅可查看')
            ->assertJsonPath('data.consultation.cancelledAt', $cancelledAt)
            ->assertJsonPath('data.joinUrl', null)
            ->assertJsonPath('data.permissions.canAccept', false);
    }

    public function test_入会链接现签失败时降级为null(): void
    {
        $applicant = $this->makeUser();
        $consultation = $this->makeConsultation([
            'applicant_id' => $applicant->id,
            'status' => 'ACCEPTED',
            'assignment_status' => 'ACCEPTED',
            'assignee_id' => $applicant->id,
        ]);
        $consultation->forceFill(['rtc_session_id' => 'sess-ws-fail'])->save();

        $this->room->joinLinkOk = false;

        $this->actingAs($applicant, 'api')
            ->getJson(self::URL.'/'.$consultation->id.'/workspace')
            ->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.joinUrl', null);
    }

    public function test_最近意见倒序且最多20条(): void
    {
        $applicant = $this->makeUser();
        $consultation = $this->makeConsultation(['applicant_id' => $applicant->id]);

        for ($i = 1; $i <= 22; $i++) {
            $this->makeOpinion($consultation, [
                'content' => '意见'.$i,
                'recorded_at' => Carbon::now()->subMinutes(30 - $i),
            ]);
        }

        $response = $this->actingAs($applicant, 'api')
            ->getJson(self::URL.'/'.$consultation->id.'/workspace');

        $response->assertStatus(200)
            ->assertJsonCount(20, 'data.recentOpinions')
            ->assertJsonPath('data.recentOpinions.0.content', '意见22');
    }

    public function test_参与人最多返回20条(): void
    {
        $applicant = $this->makeUser();
        $consultation = $this->makeConsultation(['applicant_id' => $applicant->id]);

        for ($i = 1; $i <= 25; $i++) {
            $this->makeParticipant($consultation, ['user_id' => $this->makeUser()->id]);
        }

        $this->actingAs($applicant, 'api')
            ->getJson(self::URL.'/'.$consultation->id.'/workspace')
            ->assertStatus(200)
            ->assertJsonCount(20, 'data.participants');
    }

    public function test_待接单会诊可接单且负责人为空(): void
    {
        $applicant = $this->makeUser();
        $consultation = $this->makeConsultation(['applicant_id' => $applicant->id]);

        $this->actingAs($applicant, 'api')
            ->getJson(self::URL.'/'.$consultation->id.'/workspace')
            ->assertStatus(200)
            ->assertJsonPath('data.assignment.assigneeId', null)
            ->assertJsonPath('data.permissions.canAccept', true)
            ->assertJsonPath('data.permissions.canHandover', false)
            ->assertJsonPath('data.permissions.canStart', false)
            ->assertJsonPath('data.permissions.canFinish', false);
    }
}
