<?php

namespace Tests\Feature\Ingest;

use App\Enums\ResponseCode;
use App\Jobs\ApplyIngestJob;
use App\Models\InboxMessage;
use App\Models\SourceObservation;
use App\Models\SourceRegistry;
use App\Services\Ingest\AckCode;
use App\Services\Ingest\IngestApplier;
use Database\Seeders\SourceRegistrySeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/**
 * 外部来源统一接入端点（R-026）的语义测试。
 *
 * 覆盖五类最容易出问题的地方：
 *   1. 鉴权与来源身份 —— 不靠报文自报身份，不能跨契约越权
 *   2. 信封与结构     —— 未知版本不得猜测解析
 *   3. 接收与应用两阶段 —— ACCEPTED 不等于 APPLIED
 *   4. 幂等与冲突     —— 重复不产生副作用，同信封异内容必须停下来
 *   5. 缺失语义与归属 —— 不得用 0 代替未知；县域以注册为准
 *
 * 响应结构统一为 Result：code / msg / data / success / trace_id，
 * ACK 语义与错误分类保留在 data.ack / data.error 中。
 */
class IngestEndpointTest extends TestCase
{
    /*
     * 测试隔离用 RefreshDatabase：在 .env.testing 的 sqlite :memory: 上随迁移建表。
     * 禁止把 .env.testing 指向共享 PG 测试库跑本类——RefreshDatabase 的 migrate:fresh
     * 会整库 DROP 后按仓库迁移重建（迁移仅覆盖部分表，会摧毁外部建好的 77 张表）。
     */
    use RefreshDatabase;
    /**
     * 迁移已被项目硬封锁，测试不再自动建表：使用测试库中已由用户建好的结构，
     * 每个用例结束后回滚事务，避免污染数据。
     */
    use DatabaseTransactions;

    private const ENDPOINT = '/api/ingest';

    private const LIS_TOKEN = 'sim-lis-cred-001';

    protected function setUp(): void
    {
        parent::setUp();
        (new SourceRegistrySeeder)->run();
    }

    /** 一个合法的检验事件信封 */
    private function validEnvelope(array $overrides = []): array
    {
        return array_replace_recursive([
            'envelopeId' => 'ENV-0001',
            'envelopeVersion' => '1.0',
            'eventType' => 'LABORATORY_OBSERVATION',
            'payloadSchemaVersion' => '1.0',
            'source' => [
                'sourceSystemId' => 'sim-lis',
                'sourceMessageId' => 'MSG-0001',
                'sourceContractId' => 'CP-LIS-OBS',
                'sourceSchemaVersion' => '1.0',
            ],
            'traceId' => 'TRACE-0001',
            'payload' => [[
                'objectType' => 'LaboratoryObservation',
                'code' => 'LAC',
                'name' => '乳酸',
                'value' => 1.36,
                'unit' => 'mmol/L',
                'refRange' => '0.5-2.2',
                'patientRef' => 'P000001',
            ]],
        ], $overrides);
    }

    /** 发一条接入请求（避开 TestCase 自带的 post 方法名） */
    private function ingest(array $body, ?string $token = self::LIS_TOKEN)
    {
        $headers = [];
        if ($token !== null) {
            $headers['Authorization'] = 'Bearer '.$token;
        }

        return $this->postJson(self::ENDPOINT, $body, $headers);
    }

    // ---------------- 鉴权 ----------------

    public function test_无凭据被拒绝(): void
    {
        $response = $this->ingest($this->validEnvelope(), null);

        $response->assertStatus(401)
            ->assertJsonPath('code', ResponseCode::UNAUTHORIZED->value)
            ->assertJsonPath('success', false)
            ->assertJsonPath('data.ack', AckCode::REJECTED)
            ->assertJsonPath('data.error', AckCode::KIND_AUTH);

        $this->assertNotEmpty($response->json('trace_id'));
        $this->assertDatabaseCount('inbox_message', 0);
    }

    public function test_错误凭据被拒绝(): void
    {
        $this->ingest($this->validEnvelope(), 'wrong-token')
            ->assertStatus(401)
            ->assertJsonPath('code', ResponseCode::UNAUTHORIZED->value)
            ->assertJsonPath('data.error', AckCode::KIND_AUTH);

        $this->assertDatabaseCount('inbox_message', 0);
    }

    public function test_已停用的来源被拒绝(): void
    {
        SourceRegistry::where('source_system_id', 'sim-lis')->update(['enabled' => false]);

        $this->ingest($this->validEnvelope())
            ->assertStatus(401)
            ->assertJsonPath('data.error', AckCode::KIND_AUTH);
    }

    // ---------------- 信封校验 ----------------

    public function test_空报文被拒绝(): void
    {
        $this->ingest([])
            ->assertStatus(422)
            ->assertJsonPath('code', ResponseCode::PARAM_ERROR->value)
            ->assertJsonPath('success', false)
            ->assertJsonPath('data.ack', AckCode::REJECTED)
            ->assertJsonPath('data.error', AckCode::KIND_VALIDATION);
    }

    public function test_缺少必填字段被拒绝(): void
    {
        $env = $this->validEnvelope();
        unset($env['envelopeId']);

        $this->ingest($env)
            ->assertStatus(422)
            ->assertJsonPath('code', ResponseCode::PARAM_ERROR->value)
            ->assertJsonPath('data.error', AckCode::KIND_VALIDATION);
    }

    public function test_缺少_payload_被拒绝(): void
    {
        $env = $this->validEnvelope();
        unset($env['payload']);

        $this->ingest($env)
            ->assertStatus(422)
            ->assertJsonPath('data.error', AckCode::KIND_VALIDATION);
    }

    public function test_source_不是对象被拒绝(): void
    {
        $env = $this->validEnvelope();
        $env['source'] = 'sim-lis';

        $this->ingest($env)
            ->assertStatus(422)
            ->assertJsonPath('data.error', AckCode::KIND_VALIDATION);
    }

    public function test_信封结构版本不支持时被拒绝(): void
    {
        $this->ingest($this->validEnvelope(['envelopeVersion' => '9.9']))
            ->assertStatus(422)
            ->assertJsonPath('code', ResponseCode::PARAM_ERROR->value)
            ->assertJsonPath('data.error', AckCode::KIND_SCHEMA);
    }

    public function test_载荷结构版本与契约不符时被拒绝(): void
    {
        $this->ingest($this->validEnvelope(['payloadSchemaVersion' => '2.0']))
            ->assertStatus(422)
            ->assertJsonPath('data.error', AckCode::KIND_SCHEMA);
    }

    public function test_契约标识与来源注册不符时被拒绝(): void
    {
        $env = $this->validEnvelope();
        $env['source']['sourceContractId'] = 'CP-BEDSIDE-TEL';

        $this->ingest($env)
            ->assertStatus(422)
            ->assertJsonPath('data.error', AckCode::KIND_SCHEMA);
    }

    public function test_来源自报身份与凭据不符时被拒绝(): void
    {
        $env = $this->validEnvelope();
        $env['source']['sourceSystemId'] = 'sim-his';

        $this->ingest($env)
            ->assertStatus(401)
            ->assertJsonPath('code', ResponseCode::UNAUTHORIZED->value)
            ->assertJsonPath('data.error', AckCode::KIND_AUTH);
    }

    // ---------------- 接收与应用两阶段 ----------------

    public function test_合法信封返回已接受并落主账(): void
    {
        $response = $this->ingest($this->validEnvelope());

        $response->assertStatus(200)
            ->assertJsonPath('code', ResponseCode::SUCCESS->value)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.ack', AckCode::ACCEPTED)
            ->assertJsonPath('data.contractId', 'CP-LIS-OBS')
            ->assertJsonPath('data.sourceSystemId', 'sim-lis')
            ->assertJsonPath('data.traceId', 'TRACE-0001');

        $this->assertNotEmpty($response->json('trace_id'));
        $this->assertDatabaseCount('inbox_message', 1);
    }

    public function test_队列未消费时主账停留在已接收(): void
    {
        Queue::fake();

        $this->ingest($this->validEnvelope())
            ->assertStatus(200)
            ->assertJsonPath('data.ack', AckCode::ACCEPTED);

        Queue::assertPushed(ApplyIngestJob::class);

        // 这正是 ACCEPTED 的准确含义：已可靠接收，但尚未应用
        $this->assertDatabaseHas('inbox_message', ['stage' => InboxMessage::STAGE_RECEIVED]);
        $this->assertDatabaseCount('source_observation', 0);
    }

    public function test_队列消费后置为已应用并写入事实(): void
    {
        $this->ingest($this->validEnvelope())->assertStatus(200);

        $this->assertDatabaseHas('inbox_message', ['stage' => InboxMessage::STAGE_APPLIED]);
        $this->assertDatabaseCount('source_observation', 1);
        $this->assertDatabaseHas('source_observation', [
            'code' => 'LAC',
            'unit' => 'mmol/L',
        ]);
    }

    // ---------------- 幂等与冲突 ----------------

    public function test_重复信封返回重复结果且不产生副作用(): void
    {
        $this->ingest($this->validEnvelope())->assertStatus(200);
        $this->assertDatabaseCount('source_observation', 1);

        $this->ingest($this->validEnvelope())
            ->assertStatus(200)
            ->assertJsonPath('code', ResponseCode::SUCCESS->value)
            ->assertJsonPath('data.ack', AckCode::DUPLICATE)
            ->assertJsonPath('data.observations', 0);

        $this->assertDatabaseCount('inbox_message', 1);
        $this->assertDatabaseCount('source_observation', 1);
    }

    public function test_同一信封不同内容返回待人工复核(): void
    {
        $this->ingest($this->validEnvelope())->assertStatus(200);

        $tampered = $this->validEnvelope();
        $tampered['payload'][0]['value'] = 9.99;

        $this->ingest($tampered)
            ->assertStatus(409)
            ->assertJsonPath('code', ResponseCode::BUSINESS_ERROR->value)
            ->assertJsonPath('success', false)
            ->assertJsonPath('data.ack', AckCode::REVIEW_REQUIRED)
            ->assertJsonPath('data.error', AckCode::KIND_CONFLICT);

        $this->assertDatabaseCount('inbox_message', 1);
        $this->assertDatabaseCount('source_observation', 1);
    }

    public function test_队列重复投递同一条任务不会重复写事实(): void
    {
        $this->ingest($this->validEnvelope())->assertStatus(200);
        $inbox = InboxMessage::firstOrFail();

        // 模拟队列重试：同一条任务再跑一遍
        (new ApplyIngestJob($inbox->id))->handle(app(IngestApplier::class));

        $this->assertDatabaseCount('source_observation', 1);
    }

    // ---------------- 缺失语义与县域归属 ----------------

    public function test_缺失原因被原样保留而不是补零(): void
    {
        $env = $this->validEnvelope();
        $env['payload'][0] = [
            'objectType' => 'LaboratoryObservation',
            'code' => 'LAC',
            'name' => '乳酸',
            'missingReason' => 'NOT_MEASURED',
            'patientRef' => 'P000001',
        ];

        $this->ingest($env)->assertStatus(200);

        $obs = SourceObservation::firstOrFail();
        $this->assertSame('NOT_MEASURED', $obs->missing_reason);
        $this->assertNull($obs->value, '未知值不得用 0 或默认正常值代替');
        $this->assertTrue($obs->isMissing());
    }

    public function test_县域归属取自注册表而非报文(): void
    {
        $env = $this->validEnvelope();
        $env['countyId'] = '999999'; // 报文试图指定县域

        $this->ingest($env)
            ->assertStatus(200)
            ->assertJsonPath('data.countyId', '510100'); // 仍以注册表为准

        $this->assertDatabaseHas('inbox_message', ['county_id' => '510100']);
    }

    public function test_批量载荷逐条落事实(): void
    {
        $env = $this->validEnvelope();
        $env['payload'] = [
            ['objectType' => 'LaboratoryObservation', 'code' => 'LAC', 'value' => 1.2, 'patientRef' => 'P000001'],
            ['objectType' => 'LaboratoryObservation', 'code' => 'PH', 'value' => 7.38, 'patientRef' => 'P000001'],
            ['objectType' => 'LaboratoryObservation', 'code' => 'WBC', 'value' => 8.1, 'patientRef' => 'P000001'],
        ];

        $this->ingest($env)->assertStatus(200);

        $this->assertDatabaseCount('source_observation', 3);
    }
}
