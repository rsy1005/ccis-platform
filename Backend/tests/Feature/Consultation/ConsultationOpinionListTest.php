<?php

namespace Tests\Feature\Consultation;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Tests\Support\ConsultationFixtures;
use Tests\TestCase;

/**
 * 4.3.12 过程意见列表。
 *
 * 重点：分页结构、按记录时间正序、语音地址与记录人快照回显。
 */
class ConsultationOpinionListTest extends TestCase
{
    use ConsultationFixtures;
    use DatabaseTransactions;

    private const URL = '/api/v1/consultations';

    public function test_未登录查询过程意见返回401(): void
    {
        $this->getJson(self::URL.'/1/opinions')
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_会诊单不存在返回404(): void
    {
        $operator = $this->makeUser();

        $this->actingAs($operator, 'api')
            ->getJson(self::URL.'/999999999/opinions')
            ->assertStatus(404)
            ->assertJsonPath('code', 30001)
            ->assertJsonPath('msg', '会诊单不存在');
    }

    public function test_默认分页并返回意见字段(): void
    {
        $operator = $this->makeUser(['name' => '李四']);
        $consultation = $this->makeConsultation();

        $opinion = $this->makeOpinion($consultation, [
            'content' => '建议立即复查心电图并抽血查肌钙蛋白',
            'voice_url' => 'https://oss.example.com/consult/voice/202610/8c2d.mp3',
            'recorder_id' => $operator->id,
            'recorder_name' => '李四',
            'recorded_at' => Carbon::parse('2026-10-27 09:47:00'),
        ]);

        $this->actingAs($operator, 'api')
            ->getJson(self::URL.'/'.$consultation->id.'/opinions')
            ->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.pageNum', 1)
            ->assertJsonPath('data.pageSize', 20)
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.list.0.id', (string) $opinion->id)
            ->assertJsonPath('data.list.0.content', '建议立即复查心电图并抽血查肌钙蛋白')
            ->assertJsonPath('data.list.0.voiceUrl', 'https://oss.example.com/consult/voice/202610/8c2d.mp3')
            ->assertJsonPath('data.list.0.recorderId', (string) $operator->id)
            ->assertJsonPath('data.list.0.recorderName', '李四')
            ->assertJsonPath('data.list.0.recordedAt', '2026-10-27 09:47:00');
    }

    public function test_按记录时间正序返回(): void
    {
        $operator = $this->makeUser();
        $consultation = $this->makeConsultation();

        $late = $this->makeOpinion($consultation, [
            'content' => '后记录',
            'recorded_at' => Carbon::parse('2026-10-27 10:00:00'),
        ]);
        $early = $this->makeOpinion($consultation, [
            'content' => '先记录',
            'recorded_at' => Carbon::parse('2026-10-27 09:40:00'),
        ]);
        $middle = $this->makeOpinion($consultation, [
            'content' => '中间记录',
            'recorded_at' => Carbon::parse('2026-10-27 09:50:00'),
        ]);

        $response = $this->actingAs($operator, 'api')
            ->getJson(self::URL.'/'.$consultation->id.'/opinions')
            ->assertStatus(200);

        $this->assertSame(
            [(string) $early->id, (string) $middle->id, (string) $late->id],
            array_column($response->json('data.list'), 'id')
        );
    }

    public function test_只返回目标会诊的意见(): void
    {
        $operator = $this->makeUser();
        $consultation = $this->makeConsultation();
        $other = $this->makeConsultation();

        $own = $this->makeOpinion($consultation, ['content' => '本单意见']);
        $this->makeOpinion($other, ['content' => '他单意见']);

        $response = $this->actingAs($operator, 'api')
            ->getJson(self::URL.'/'.$consultation->id.'/opinions')
            ->assertStatus(200)
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.list.0.id', (string) $own->id);
    }

    public function test_指定页码与每页条数(): void
    {
        $operator = $this->makeUser();
        $consultation = $this->makeConsultation();

        $this->makeOpinion($consultation, ['recorded_at' => Carbon::parse('2026-10-27 09:40:00')]);
        $second = $this->makeOpinion($consultation, ['recorded_at' => Carbon::parse('2026-10-27 09:50:00')]);
        $this->makeOpinion($consultation, ['recorded_at' => Carbon::parse('2026-10-27 10:00:00')]);

        $this->actingAs($operator, 'api')
            ->getJson(self::URL.'/'.$consultation->id.'/opinions?pageNum=2&pageSize=1')
            ->assertStatus(200)
            ->assertJsonPath('data.pageNum', 2)
            ->assertJsonPath('data.pageSize', 1)
            ->assertJsonPath('data.total', 3)
            ->assertJsonPath('data.list.0.id', (string) $second->id);
    }

    public function test_pageSize超过上限返回422(): void
    {
        $operator = $this->makeUser();
        $consultation = $this->makeConsultation();

        $this->actingAs($operator, 'api')
            ->getJson(self::URL.'/'.$consultation->id.'/opinions?pageSize=101')
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }
}
