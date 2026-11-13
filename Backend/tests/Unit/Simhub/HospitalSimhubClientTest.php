<?php

namespace Tests\Unit\Simhub;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/**
 * 医院侧 6 个接口的入参与分页归一（接口文档 §3 / §4）。
 */
class HospitalSimhubClientTest extends SimhubTestCase
{
    public function test_patient_profile_requires_one_identifier(): void
    {
        Http::fake();

        foreach ([[], ['patientId' => ''], ['idCardNo' => '  ']] as $query) {
            try {
                $this->hospitalClient()->patientProfile($query);
                $this->fail('应抛出 BusinessException');
            } catch (BusinessException $exception) {
                $this->assertSame(ResponseCode::PARAM_ERROR, $exception->codeEnum);
                $this->assertSame(422, $exception->httpStatus);
            }
        }

        Http::assertNothingSent();
    }

    public function test_patient_profile_accepts_each_identifier(): void
    {
        Http::fake([
            self::HOSPITAL_URL.'/patient/profile*' => Http::response($this->envelope(['patientId' => 'P000001'])),
        ]);

        foreach (['patientId', 'medicalRecordNo', 'idCardNo', 'residentCardNo'] as $key) {
            $this->assertSame('P000001', $this->hospitalClient()->patientProfile([$key => 'V001'])['patientId']);
        }

        Http::assertSentCount(4);
    }

    public function test_encounters_normalize_page_and_cap_page_size(): void
    {
        Http::fake([
            self::HOSPITAL_URL.'/encounter/list*' => Http::response($this->envelope([
                'list' => [['healthcareRecordNo' => 'ZY0001']],
                'total' => 52,
                'page' => 1,
                'pageSize' => 200,
            ])),
        ]);

        $page = $this->hospitalClient()->encounters([
            'patientId' => 100001,
            'pageSize' => 500,
            'orgId' => 1,
            'unknown' => 'x',
        ]);

        $this->assertSame(1, $page['pageNum']);
        $this->assertSame(200, $page['pageSize']);
        $this->assertSame(52, $page['total']);
        $this->assertCount(1, $page['list']);

        Http::assertSent(function (Request $request): bool {
            $query = $this->queryOf($request);

            return $request->url() === self::HOSPITAL_URL.'/encounter/list?patientId=100001&page=1&pageSize=200'
                && ! array_key_exists('orgId', $query)
                && ! array_key_exists('unknown', $query);
        });
    }

    public function test_encounters_keep_total_when_page_is_empty(): void
    {
        Http::fake([
            self::HOSPITAL_URL.'/encounter/list*' => Http::response($this->envelope([
                'list' => [],
                'total' => 52,
                'page' => 3,
                'pageSize' => 20,
            ])),
        ]);

        $page = $this->hospitalClient()->encounters(['page' => 3]);

        // 翻页超出时 list 为空但 total 仍是真实值，同步任务据此判断是否拉完
        $this->assertSame(52, $page['total']);
        $this->assertSame([], $page['list']);
    }

    public function test_read_id_card_requires_number(): void
    {
        Http::fake();

        try {
            $this->hospitalClient()->readIdCard('  ');
            $this->fail('应抛出 BusinessException');
        } catch (BusinessException $exception) {
            $this->assertSame(ResponseCode::PARAM_ERROR, $exception->codeEnum);
        }

        Http::assertNothingSent();
    }

    public function test_read_id_card_returns_raw_card_data(): void
    {
        Http::fake([
            self::HOSPITAL_URL.'/idcard/read*' => Http::response($this->envelope([
                'name' => '张三',
                'idCardNo' => '517733199309070510',
            ])),
        ]);

        $data = $this->hospitalClient()->readIdCard('517733199309070510');

        $this->assertSame('张三', $data['name']);
        Http::assertSent(fn (Request $request): bool => $request->url()
            === self::HOSPITAL_URL.'/idcard/read?idCardNo=517733199309070510');
    }

    public function test_prehospital_records_normalize_page(): void
    {
        Http::fake([
            self::HOSPITAL_URL.'/prehospital/record/list*' => Http::response($this->envelope([
                'list' => [],
                'total' => 0,
                'page' => 1,
                'pageSize' => 20,
            ])),
        ]);

        $page = $this->hospitalClient()->prehospitalRecords(['eventNo' => 'EV20261106001']);

        $this->assertSame(0, $page['total']);
        $this->assertSame([], $page['list']);
        Http::assertSent(function (Request $request): bool {
            $query = $this->queryOf($request);

            return $query['eventNo'] === 'EV20261106001'
                && $query['page'] === '1'
                && $query['pageSize'] === '20';
        });
    }

    public function test_staff_list_rejects_invalid_status(): void
    {
        Http::fake();

        try {
            $this->hospitalClient()->staffList(['status' => 2]);
            $this->fail('应抛出 BusinessException');
        } catch (BusinessException $exception) {
            $this->assertSame(ResponseCode::PARAM_ERROR, $exception->codeEnum);
        }

        Http::assertNothingSent();
    }

    public function test_staff_list_keeps_zero_status_and_default_page(): void
    {
        Http::fake([
            self::HOSPITAL_URL.'/staff/list*' => Http::response($this->envelope([
                'list' => [['jobNumber' => 'D0001']],
                'total' => 1,
                'page' => 1,
                'pageSize' => 20,
            ])),
        ]);

        $page = $this->hospitalClient()->staffList(['status' => 0]);

        $this->assertSame(1, $page['total']);
        Http::assertSent(function (Request $request): bool {
            $query = $this->queryOf($request);

            return (string) $query['status'] === '0' && $query['page'] === '1' && $query['pageSize'] === '20';
        });
    }
}
