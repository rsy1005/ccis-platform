<?php

namespace Tests\Feature\Consultation;

use App\Models\CstOpinion;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\ConsultationFixtures;
use Tests\TestCase;

/**
 * 4.3.13 提交过程意见。
 *
 * 重点：纯文本 / 纯语音均可提交、至少一项校验、只追加不修改、
 * 记录人固定取登录用户（不接受前端伪造）。
 */
class ConsultationOpinionCreateTest extends TestCase
{
    use ConsultationFixtures;
    use DatabaseTransactions;

    private const URL = '/api/v1/consultations';

    public function test_未登录提交过程意见返回401(): void
    {
        $this->postJson(self::URL.'/1/opinions', ['content' => '意见'])
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_会诊单不存在返回404(): void
    {
        $operator = $this->makeUser();

        $this->actingAs($operator, 'api')
            ->postJson(self::URL.'/999999999/opinions', ['content' => '意见'])
            ->assertStatus(404)
            ->assertJsonPath('code', 30001)
            ->assertJsonPath('msg', '会诊单不存在');
    }

    public function test_内容与语音都不传返回422(): void
    {
        $fixture = $this->seedConsultation();

        $this->actingAs($fixture['operator'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/opinions', [])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_内容为空串且无语音返回422(): void
    {
        $fixture = $this->seedConsultation();

        $this->actingAs($fixture['operator'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/opinions', [
                'content' => '   ',
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_语音地址格式非法返回422(): void
    {
        $fixture = $this->seedConsultation();

        $this->actingAs($fixture['operator'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/opinions', [
                'voiceUrl' => 'not-a-url',
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_意见内容超长返回422(): void
    {
        $fixture = $this->seedConsultation();

        $this->actingAs($fixture['operator'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/opinions', [
                'content' => str_repeat('意', 2001),
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_只提交纯文本成功并落库(): void
    {
        $fixture = $this->seedConsultation();
        $operator = $fixture['operator'];

        $response = $this->actingAs($operator, 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/opinions', [
                'content' => '已通知导管室做好准备',
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('msg', '提交成功')
            ->assertJsonPath('data.consultationId', (string) $fixture['consultation']->id)
            ->assertJsonPath('data.content', '已通知导管室做好准备')
            ->assertJsonPath('data.voiceUrl', null)
            ->assertJsonPath('data.recorderId', (string) $operator->id)
            ->assertJsonPath('data.recorderName', $operator->name);

        $this->assertNotNull($response->json('data.recordedAt'));

        $this->assertDatabaseHas('cst_opinion', [
            'consultation_id' => $fixture['consultation']->id,
            'content' => '已通知导管室做好准备',
            'voice_url' => null,
            'recorder_id' => $operator->id,
            'recorder_name' => $operator->name,
        ]);
    }

    public function test_只提交语音成功(): void
    {
        $fixture = $this->seedConsultation();
        $voiceUrl = 'https://oss.example.com/consult/voice/202610/8c2d.mp3';

        $this->actingAs($fixture['operator'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/opinions', [
                'voiceUrl' => $voiceUrl,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.content', null)
            ->assertJsonPath('data.voiceUrl', $voiceUrl);

        $this->assertDatabaseHas('cst_opinion', [
            'consultation_id' => $fixture['consultation']->id,
            'content' => null,
            'voice_url' => $voiceUrl,
        ]);
    }

    public function test_文本与语音同时提交成功(): void
    {
        $fixture = $this->seedConsultation();
        $voiceUrl = 'https://oss.example.com/consult/voice/202610/8c2d.mp3';

        $this->actingAs($fixture['operator'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/opinions', [
                'content' => '已通知导管室做好准备',
                'voiceUrl' => $voiceUrl,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.content', '已通知导管室做好准备')
            ->assertJsonPath('data.voiceUrl', $voiceUrl);
    }

    public function test_只追加每次提交都新增一条(): void
    {
        $fixture = $this->seedConsultation();

        $this->actingAs($fixture['operator'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/opinions', ['content' => '第一条'])
            ->assertStatus(200);

        $this->actingAs($fixture['operator'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/opinions', ['content' => '第二条'])
            ->assertStatus(200);

        $this->assertSame(2, CstOpinion::query()
            ->where('consultation_id', $fixture['consultation']->id)
            ->count());
    }

    public function test_记录人取登录用户不接受前端伪造(): void
    {
        $fixture = $this->seedConsultation();
        $other = $this->makeUser(['name' => '他人']);

        $this->actingAs($fixture['operator'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/opinions', [
                'content' => '意见',
                'recorderId' => (string) $other->id,
                'recorderName' => '他人',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.recorderId', (string) $fixture['operator']->id)
            ->assertJsonPath('data.recorderName', $fixture['operator']->name);

        $this->assertDatabaseHas('cst_opinion', [
            'consultation_id' => $fixture['consultation']->id,
            'recorder_id' => $fixture['operator']->id,
            'recorder_name' => $fixture['operator']->name,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function seedConsultation(): array
    {
        $operator = $this->makeUser();

        return [
            'operator' => $operator,
            'consultation' => $this->makeConsultation([
                'applicant_id' => $operator->id,
            ]),
        ];
    }
}
