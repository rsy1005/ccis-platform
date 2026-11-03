<?php

namespace Tests\Feature\Bed;

use App\Models\Bed;
use App\Models\BedAlert;
use App\Models\OrgDepartment;
use App\Models\OrgOrganization;
use App\Models\PatPatient;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * 危重事件告警接口（接口文档 4.3.6）的语义测试。
 *
 * 重点覆盖查询口径：
 *   - 过滤条件 level / status / deptId / orgId / 日期范围真实生效；
 *   - patientName / bedNo 经关联补齐，患者软删后告警仍返回（patientName 为 null）；
 *   - 分页 total 与列表条数正确；
 *   - status 只放开业务口径四值，历史遗留急救流程值（ACCEPTED 等）拒绝。
 */
class BedAlertTest extends TestCase
{
    use DatabaseTransactions;

    private const ENDPOINT = '/api/v1/beds/alerts';

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::query()->create([
            'login_name' => 'tester',
            'password_hash' => 'not-used-in-tests',
            'name' => '测试用户',
            'status' => 'ENABLED',
        ]), 'api');
    }

    /** 创建一名患者 */
    private function createPatient(array $attributes = []): PatPatient
    {
        static $sequence = 0;

        return PatPatient::create(array_merge([
            'patient_no' => 'PAT-'.(++$sequence),
            'name' => '患者'.$sequence,
        ], $attributes));
    }

    /** 创建一张床位（挂在独立机构/科室下） */
    private function createBed(array $attributes = []): Bed
    {
        static $sequence = 0;
        $org = OrgOrganization::create([
            'org_code' => 'ORG-'.uniqid(),
            'name' => '华西医院',
            'type' => 'HOSPITAL',
            'level' => 'CITY',
        ]);
        $dept = OrgDepartment::create(['org_id' => $org->id, 'name' => '急诊科']);

        return Bed::create(array_merge([
            'org_id' => $org->id,
            'dept_id' => $dept->id,
            'bed_no' => 'BED-'.(++$sequence),
            'bed_status' => Bed::STATUS_AVAILABLE,
        ], $attributes));
    }

    /** 创建一条危重事件告警 */
    private function createAlert(array $attributes = []): BedAlert
    {
        static $sequence = 0;

        return BedAlert::create(array_merge([
            'org_id' => 1,
            'dept_id' => 10,
            'alert_type' => 'VITAL_NEWS',
            'level' => BedAlert::LEVEL_CRITICAL,
            'status' => BedAlert::STATUS_PENDING,
            'triggered_at' => '2026-10-01 10:00:00',
        ], $attributes));
    }

    public function test_未登录_返回401(): void
    {
        // 覆盖 setUp 的登录态：重建应用后以匿名身份请求
        $this->refreshApplication();

        $response = $this->getJson(self::ENDPOINT);

        $response->assertStatus(401);
    }

    public function test_无告警_返回空列表(): void
    {
        $response = $this->getJson(self::ENDPOINT);

        $response->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.total', 0)
            ->assertJsonCount(0, 'data.list');
    }

    public function test_按level过滤(): void
    {
        $this->createAlert(['level' => BedAlert::LEVEL_CRITICAL]);
        $this->createAlert(['level' => BedAlert::LEVEL_MAJOR]);

        $response = $this->getJson(self::ENDPOINT.'?level=MAJOR');

        $response->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.list.0.level', 'MAJOR');
    }

    public function test_按status过滤(): void
    {
        $this->createAlert(['status' => BedAlert::STATUS_PENDING]);
        $this->createAlert(['status' => BedAlert::STATUS_HANDLED]);

        $response = $this->getJson(self::ENDPOINT.'?status=HANDLED');

        $response->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.list.0.status', 'HANDLED');
    }

    public function test_按dept_id过滤(): void
    {
        $this->createAlert(['dept_id' => 10]);
        $this->createAlert(['dept_id' => 20]);

        $response = $this->getJson(self::ENDPOINT.'?deptId=20');

        $response->assertOk()
            ->assertJsonPath('data.total', 1);
    }

    public function test_按org_id过滤(): void
    {
        $this->createAlert(['org_id' => 1]);
        $this->createAlert(['org_id' => 2]);

        $response = $this->getJson(self::ENDPOINT.'?orgId=2');

        $response->assertOk()
            ->assertJsonPath('data.total', 1);
    }

    public function test_日期范围过滤(): void
    {
        $this->createAlert(['triggered_at' => '2026-09-30 23:59:59']);
        $this->createAlert(['triggered_at' => '2026-10-01 00:00:01']);
        $this->createAlert(['triggered_at' => '2026-10-01 10:00:00']);
        $this->createAlert(['triggered_at' => '2026-10-02 08:00:00']);

        $response = $this->getJson(self::ENDPOINT.'?startDate=2026-10-01&endDate=2026-10-01');

        $response->assertOk()
            ->assertJsonPath('data.total', 2);
    }

    public function test_日期范围边界_当天触发的告警包含在内(): void
    {
        $this->createAlert(['triggered_at' => Carbon::today()->format('Y-m-d H:i:s')]);

        $today = Carbon::today()->format('Y-m-d');

        $response = $this->getJson(self::ENDPOINT.'?startDate='.$today.'&endDate='.$today);

        $response->assertOk()
            ->assertJsonPath('data.total', 1);
    }

    public function test_患者与床位都存在时关联字段正确(): void
    {
        $patient = $this->createPatient();
        $bed = $this->createBed();
        $this->createAlert([
            'patient_id' => $patient->id,
            'bed_id' => $bed->id,
        ]);

        $response = $this->getJson(self::ENDPOINT);

        $response->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.list.0.patientName', $patient->name)
            ->assertJsonPath('data.list.0.bedNo', $bed->bed_no)
            // 接口返回 ID 一律字符串
            ->assertJsonPath('data.list.0.patientId', fn (string $value) => is_string($value) && ctype_digit($value))
            ->assertJsonPath('data.list.0.id', fn (string $value) => is_string($value) && ctype_digit($value));
    }

    public function test_患者被软删_告警仍返回且patient_name为null(): void
    {
        $patient = $this->createPatient();
        $bed = $this->createBed();
        $this->createAlert([
            'patient_id' => $patient->id,
            'bed_id' => $bed->id,
        ]);
        $patient->delete();

        $response = $this->getJson(self::ENDPOINT);

        $response->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.list.0.patientName', null)
            ->assertJsonPath('data.list.0.bedNo', $bed->bed_no);
    }

    public function test_分页total与列表条数正确(): void
    {
        $this->createAlert();
        $this->createAlert();
        $this->createAlert();

        $response = $this->getJson(self::ENDPOINT.'?pageSize=2&pageNum=1');

        $response->assertOk()
            ->assertJsonPath('data.total', 3)
            ->assertJsonPath('data.pageNum', 1)
            ->assertJsonPath('data.pageSize', 2)
            ->assertJsonCount(2, 'data.list');
    }

    public function test_排序按触发时间倒序(): void
    {
        $earlier = $this->createAlert(['triggered_at' => '2026-10-01 08:00:00']);
        $later = $this->createAlert(['triggered_at' => '2026-10-02 08:00:00']);

        $response = $this->getJson(self::ENDPOINT);

        $response->assertOk()
            ->assertJsonPath('data.list.0.id', (string) $later->id)
            ->assertJsonPath('data.list.1.id', (string) $earlier->id);
    }

    public function test_响应字段与接口文档完全一致(): void
    {
        $patient = $this->createPatient();
        $bed = $this->createBed();
        $this->createAlert([
            'patient_id' => $patient->id,
            'bed_id' => $bed->id,
            'trigger_value' => 'HR 45',
            'description' => '心率过低',
        ]);

        $response = $this->getJson(self::ENDPOINT);

        $response->assertOk()
            ->assertJsonCount(11, 'data.list.0')
            ->assertJsonStructure(['data' => ['list' => [[
                'id',
                'alertType',
                'level',
                'patientId',
                'patientName',
                'bedNo',
                'triggerValue',
                'status',
                'triggeredAt',
                'handledAt',
                'description',
            ]]]])
            ->assertJsonPath('data.list.0.triggeredAt', fn (string $value) => preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $value) === 1);
    }

    public function test_参数非法_status传历史遗留值_返回参数错误(): void
    {
        $response = $this->getJson(self::ENDPOINT.'?status=ACCEPTED');

        $response->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_参数非法_日期格式错误_返回参数错误(): void
    {
        $response = $this->getJson(self::ENDPOINT.'?startDate=2026/10/01');

        $response->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_参数非法_end_date早于start_date_返回参数错误(): void
    {
        $response = $this->getJson(self::ENDPOINT.'?startDate=2026-10-02&endDate=2026-10-01');

        $response->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }
}
