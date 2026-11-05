<?php

namespace Tests\Feature\Bed;

use App\Models\Bed;
use App\Models\BedAdmission;
use App\Models\OrgDepartment;
use App\Models\OrgOrganization;
use App\Models\PatPatient;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * 床位列表（接口文档 4.3.4）的语义测试。
 *
 * 重点：默认只显示 AVAILABLE / OCCUPIED（预留/清洁/维护归入"其他"不显示）；
 * 患者摘要来自在院记录（ACTIVE）联查；cameraOnline 只给布尔不给流地址。
 */
class BedListTest extends TestCase
{
    use DatabaseTransactions;

    private const ENDPOINT = '/api/v1/beds';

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

    private function createOrg(string $name = '华西医院'): OrgOrganization
    {
        return OrgOrganization::create([
            'org_code' => uniqid('O'),
            'name' => $name,
            'type' => 'HOSPITAL',
            'level' => 'CITY',
        ]);
    }

    private function createDept(OrgOrganization $org, string $name = '急诊科'): OrgDepartment
    {
        return OrgDepartment::create(['org_id' => $org->id, 'name' => $name, 'code' => uniqid('D')]);
    }

    private function createBed(array $attributes = []): Bed
    {
        static $sequence = 0;
        $org = $this->createOrg();
        $dept = $this->createDept($org);

        return Bed::create(array_merge([
            'org_id' => $org->id,
            'dept_id' => $dept->id,
            'bed_no' => 'B'.(++$sequence),
            'is_effective' => 1,
            'bed_status' => Bed::STATUS_AVAILABLE,
        ], $attributes));
    }

    private function admitWithPatient(Bed $bed, array $patientAttributes = [], array $admissionAttributes = []): void
    {
        $patient = PatPatient::create(array_merge([
            'patient_no' => uniqid('P'),
            'name' => '张三',
            'gender' => PatPatient::GENDER_MALE,
            'age' => 67,
        ], $patientAttributes));

        BedAdmission::create(array_merge([
            'admission_no' => uniqid('A'),
            'patient_id' => $patient->id,
            'bed_id' => $bed->id,
            'org_id' => $bed->org_id,
            'dept_id' => $bed->dept_id,
            'admitted_at' => now(),
            'status' => BedAdmission::STATUS_ACTIVE,
            'diagnosis' => '急性心力衰竭',
            'severity' => BedAdmission::SEVERITY_CRITICAL,
        ], $admissionAttributes));
    }

    public function test_未登录_返回401(): void
    {
        $this->refreshApplication();

        $this->getJson(self::ENDPOINT)->assertStatus(401);
    }

    public function test_默认不显示预留清洁维护床位(): void
    {
        $this->createBed(['bed_status' => Bed::STATUS_AVAILABLE]);
        $this->createBed(['bed_status' => Bed::STATUS_OCCUPIED]);
        $this->createBed(['bed_status' => Bed::STATUS_RESERVED]);
        $this->createBed(['bed_status' => Bed::STATUS_CLEANING]);
        $this->createBed(['bed_status' => Bed::STATUS_MAINTENANCE]);

        $response = $this->getJson(self::ENDPOINT);

        $response->assertOk()
            ->assertJsonPath('data.total', 2)
            ->assertJsonCount(2, 'data.list');
    }

    public function test_患者摘要来自在院记录联查(): void
    {
        $bed = $this->createBed(['bed_status' => Bed::STATUS_OCCUPIED]);
        $this->admitWithPatient($bed);

        $response = $this->getJson(self::ENDPOINT);

        $response->assertOk()
            ->assertJsonPath('data.list.0.bedStatus', Bed::STATUS_OCCUPIED)
            ->assertJsonPath('data.list.0.patientName', '张三')
            ->assertJsonPath('data.list.0.gender', PatPatient::GENDER_MALE)
            ->assertJsonPath('data.list.0.age', 67)
            ->assertJsonPath('data.list.0.diagnosis', '急性心力衰竭')
            ->assertJsonPath('data.list.0.severity', BedAdmission::SEVERITY_CRITICAL);
    }

    public function test_出床后的患者不出现(): void
    {
        $bed = $this->createBed();
        $this->admitWithPatient($bed, [], ['status' => BedAdmission::STATUS_DISCHARGED]);

        $response = $this->getJson(self::ENDPOINT);

        $response->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.list.0.patientName', null);
    }

    public function test_科室与医院名称关联正确(): void
    {
        $org = $this->createOrg('省人民医院');
        $dept = $this->createDept($org, 'ICU');
        $this->createBed(['org_id' => $org->id, 'dept_id' => $dept->id]);

        $response = $this->getJson(self::ENDPOINT);

        $response->assertOk()
            ->assertJsonPath('data.list.0.deptId', (string) $dept->id)
            ->assertJsonPath('data.list.0.deptName', 'ICU')
            ->assertJsonPath('data.list.0.hospitalId', (string) $org->id)
            ->assertJsonPath('data.list.0.hospitalName', '省人民医院');
    }

    public function test_按bed_status筛选(): void
    {
        $this->createBed(['bed_status' => Bed::STATUS_AVAILABLE]);
        $this->createBed(['bed_status' => Bed::STATUS_OCCUPIED]);

        $response = $this->getJson(self::ENDPOINT.'?bedStatus=OCCUPIED');

        $response->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.list.0.bedStatus', Bed::STATUS_OCCUPIED);
    }

    public function test_bed_status传非文档值_返回参数错误(): void
    {
        $this->getJson(self::ENDPOINT.'?bedStatus=RESERVED')
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_按bed_type筛选(): void
    {
        $this->createBed(['bed_type' => Bed::TYPE_GENERAL]);
        $this->createBed(['bed_type' => Bed::TYPE_ICU]);

        $this->getJson(self::ENDPOINT.'?bedType=ICU')
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.list.0.bedType', Bed::TYPE_ICU);
    }

    public function test_按bed_no筛选(): void
    {
        $this->createBed(['bed_no' => '03']);
        $this->createBed(['bed_no' => '04']);

        $this->getJson(self::ENDPOINT.'?bedNo=03')
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.list.0.bedNo', '03');
    }

    public function test_关键字可匹配患者姓名与诊断(): void
    {
        $hit = $this->createBed();
        $this->admitWithPatient($hit, ['name' => '李四']);
        $this->createBed();

        $this->getJson(self::ENDPOINT.'?keyword='.urlencode('李四'))
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.list.0.id', (string) $hit->id);
    }

    public function test_绑定摄像头的床位camera_online为真(): void
    {
        $withCamera = $this->createBed();
        \App\Models\DevDevice::create([
            'device_code' => 'CAM-03',
            'name' => '03 床摄像头',
            'device_type' => 'CAMERA',
            'bed_id' => $withCamera->id,
            'status' => 'BOUND',
        ]);
        $this->createBed();

        $response = $this->getJson(self::ENDPOINT);

        $response->assertOk()
            ->assertJsonPath('data.list.0.cameraOnline', true)
            ->assertJsonPath('data.list.1.cameraOnline', false);
    }

    public function test_分页正确(): void
    {
        foreach (range(1, 3) as $i) {
            $this->createBed();
        }

        $this->getJson(self::ENDPOINT.'?pageNum=1&pageSize=2')
            ->assertOk()
            ->assertJsonPath('data.total', 3)
            ->assertJsonPath('data.pageNum', 1)
            ->assertJsonCount(2, 'data.list');

        $this->getJson(self::ENDPOINT.'?pageNum=2&pageSize=2')
            ->assertOk()
            ->assertJsonCount(1, 'data.list');
    }

    public function test_响应字段与接口文档完全一致(): void
    {
        $bed = $this->createBed(['bed_status' => Bed::STATUS_OCCUPIED]);
        $this->admitWithPatient($bed);

        $response = $this->getJson(self::ENDPOINT);

        $response->assertOk()
            ->assertJsonCount(16, 'data.list.0')
            ->assertJsonStructure(['data' => ['pageNum', 'pageSize', 'total', 'list' => [[
                'id',
                'bedNo',
                'bedStatus',
                'bedType',
                'patientId',
                'patientName',
                'gender',
                'age',
                'diagnosis',
                'severity',
                'cameraOnline',
                'deptId',
                'deptName',
                'hospitalId',
                'hospitalName',
                'updatedAt',
            ]]]]);
    }

    public function test_无床位_返回空分页(): void
    {
        $this->getJson(self::ENDPOINT)
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.total', 0)
            ->assertJsonCount(0, 'data.list');
    }
}
