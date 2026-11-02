<?php

namespace Tests\Feature\Device;

use App\Models\BedBed;
use App\Models\DevDevice;
use App\Models\OrgDepartment;
use App\Models\OrgOrganization;
use App\Models\PatPatient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * GET /api/v1/devices（接口文档 02 §4.4.1）。
 *
 * 隔离方式与既有测试一致：RefreshDatabase + sqlite :memory:（.env.testing），
 * 表结构来自仓库迁移文件（dev_device 等 6 张本次补录，与现网逐项核对一致）。
 */
class DeviceListTest extends TestCase
{
    use RefreshDatabase;

    private const URI = '/api/v1/devices';

    public function test_unauthenticated_request_is_rejected(): void
    {
        $response = $this->getJson(self::URI);

        $response->assertStatus(401);
        $response->assertJsonPath('code', 20001);
        $response->assertJsonPath('success', false);
    }

    public function test_disabled_account_is_forbidden(): void
    {
        $response = $this->getJson(self::URI, $this->authHeaders(['status' => 'DISABLED']));

        $response->assertStatus(403);
        $response->assertJsonPath('code', 20006);
    }

    public function test_page_size_over_max_fails_validation(): void
    {
        $response = $this->getJson(self::URI.'?pageSize=101', $this->authHeaders());

        $response->assertStatus(422);
        $response->assertJsonPath('code', 10001);
    }

    public function test_invalid_type_fails_validation(): void
    {
        $response = $this->getJson(self::URI.'?type=NOT_A_TYPE', $this->authHeaders());

        $response->assertStatus(422);
        $response->assertJsonPath('code', 10001);
    }

    public function test_list_returns_paginated_items_with_contract_keys(): void
    {
        $org = OrgOrganization::factory()->create();
        $dept = OrgDepartment::factory()->create(['org_id' => $org->id]);
        $bed = BedBed::factory()->create(['org_id' => $org->id, 'dept_id' => $dept->id]);
        $patient = PatPatient::factory()->create();
        $device = DevDevice::factory()->create([
            'device_type' => 'MONITOR',
            'org_id' => $org->id,
            'dept_id' => $dept->id,
            'bed_id' => $bed->id,
            'patient_id' => $patient->id,
            'status' => 'IN_USE',
            'collection_status' => 'COLLECTING',
            'ext_source' => 'HIS',
            'sync_status' => 'OK',
        ]);

        $response = $this->getJson(self::URI.'?type=MONITOR&status=IN_USE', $this->authHeaders());

        $response->assertStatus(200);
        $response->assertJsonPath('code', 0);
        $response->assertJsonPath('success', true);
        $response->assertJsonStructure(['data' => ['pageNum', 'pageSize', 'total', 'list']]);

        $list = $response->json('data.list');
        $this->assertCount(1, $list);
        $row = collect($list)->firstWhere('id', (string) $device->id);
        $this->assertSame($device->device_code, $row['code']);
        $this->assertSame('MONITOR', $row['type']);
        $this->assertSame((string) $org->id, $row['orgId']);
        $this->assertSame($org->name, $row['orgName']);
        $this->assertSame($dept->name, $row['deptName']);
        $this->assertSame($bed->bed_no, $row['bedNo']);
        $this->assertSame($patient->name, $row['patientName']);
        $this->assertSame('COLLECTING', $row['collectionStatus']);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $row['updatedAt']);
    }

    public function test_filter_by_org_dept_bed(): void
    {
        $orgA = OrgOrganization::factory()->create();
        $orgB = OrgOrganization::factory()->create();
        $dept = OrgDepartment::factory()->create(['org_id' => $orgA->id]);
        $bed = BedBed::factory()->create(['org_id' => $orgA->id, 'dept_id' => $dept->id]);
        $hit = DevDevice::factory()->create(['org_id' => $orgA->id, 'dept_id' => $dept->id, 'bed_id' => $bed->id]);
        DevDevice::factory()->create(['org_id' => $orgB->id]);

        $response = $this->getJson(
            self::URI."?orgId={$orgA->id}&deptId={$dept->id}&bedId={$bed->id}",
            $this->authHeaders()
        );

        $response->assertStatus(200);
        $list = $response->json('data.list');
        $this->assertCount(1, $list);
        $this->assertSame((string) $hit->id, $list[0]['id']);
    }

    public function test_keyword_matches_code_name_and_model(): void
    {
        DevDevice::factory()->create(['device_code' => 'KEYCODE-001', 'name' => '普通设备甲', 'model' => 'X1']);
        DevDevice::factory()->create(['device_code' => 'DEV-002', 'name' => '关键字设备乙', 'model' => 'X2']);
        DevDevice::factory()->create(['device_code' => 'DEV-003', 'name' => '普通设备丙', 'model' => 'KEYMODEL-9']);

        foreach (['KEYCODE', '关键字', 'KEYMODEL'] as $keyword) {
            $response = $this->getJson(self::URI.'?keyword='.$keyword, $this->authHeaders());
            $response->assertStatus(200);
            $this->assertCount(1, $response->json('data.list'), "keyword={$keyword} 应命中 1 条");
        }
    }

    public function test_sort_by_code_ascending_and_invalid_sort_fallback(): void
    {
        DevDevice::factory()->create(['device_code' => 'SORT-B']);
        DevDevice::factory()->create(['device_code' => 'SORT-A']);

        $asc = $this->getJson(self::URI.'?keyword=SORT-&sortBy=code&sortOrder=asc', $this->authHeaders());
        $asc->assertStatus(200);
        $codes = array_column($asc->json('data.list'), 'code');
        $this->assertSame(['SORT-A', 'SORT-B'], $codes);

        // 未声明的排序字段回落默认排序，不报错
        $fallback = $this->getJson(self::URI.'?keyword=SORT-&sortBy=password_hash', $this->authHeaders());
        $fallback->assertStatus(200);
        $this->assertCount(2, $fallback->json('data.list'));
    }

    public function test_soft_deleted_devices_are_excluded(): void
    {
        $device = DevDevice::factory()->create(['device_code' => 'DELETED-001']);
        $device->delete();

        $response = $this->getJson(self::URI.'?keyword=DELETED-', $this->authHeaders());

        $response->assertStatus(200);
        $this->assertSame(0, $response->json('data.total'));
        $this->assertCount(0, $response->json('data.list'));
    }

    public function test_empty_result_returns_zero_total(): void
    {
        $response = $this->getJson(self::URI.'?keyword=不存在的关键字xyz', $this->authHeaders());

        $response->assertStatus(200);
        $this->assertSame(0, $response->json('data.total'));
        $this->assertSame([], $response->json('data.list'));
    }
}
