<?php

namespace Tests\Unit\Simhub;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/**
 * 通用 HTTP 层：鉴权、解包、错误映射、重试（接口文档 §2.1 / §2.4 / §7.1 / §9）。
 */
class SimhubHttpClientTest extends SimhubTestCase
{
    public function test_hospital_request_uses_app_credentials_and_unwraps_data(): void
    {
        Http::fake([
            self::HOSPITAL_URL.'/patient/profile*' => Http::response($this->envelope(['patientId' => 'P000001'])),
        ]);

        $data = $this->hospitalClient()->patientProfile(['patientId' => 'P000001']);

        $this->assertSame('P000001', $data['patientId']);
        Http::assertSent(function (Request $request): bool {
            return $request->url() === self::HOSPITAL_URL.'/patient/profile?patientId=P000001'
                && $request->hasHeader('X-App-Id', 'sim-hospital-app')
                && $request->hasHeader('X-App-Secret', 'sim-hospital-secret')
                && $request->hasHeader('X-Request-Id');
        });
    }

    public function test_terminal_request_uses_bearer_token(): void
    {
        Http::fake($this->withTerminalToken([
            self::TERMINAL_URL.'/terminal/staff/verify' => Http::response($this->envelope(['exists' => true])),
        ], 'terminal-token'));

        $this->terminalClient()->verifyStaff('DEV001', 'D0001');

        Http::assertSent(function (Request $request): bool {
            return $request->url() === self::TERMINAL_URL.'/terminal/staff/verify'
                && $request->hasHeader('Authorization', 'Bearer terminal-token');
        });
    }

    public function test_patient_profile_returns_null_when_404(): void
    {
        Http::fake([
            self::HOSPITAL_URL.'/patient/profile*' => Http::response($this->errorEnvelope(404, '患者不存在'), 404),
        ]);

        $this->assertNull($this->hospitalClient()->patientProfile(['patientId' => 'P999999']));
    }

    public function test_not_found_throws_data_not_found_when_not_nullable(): void
    {
        Http::fake([
            self::HOSPITAL_URL.'/idcard/read*' => Http::response($this->errorEnvelope(404, '证件号不存在'), 404),
        ]);

        try {
            $this->hospitalClient()->readIdCard('517733199309070510');
            $this->fail('应抛出 BusinessException');
        } catch (BusinessException $exception) {
            $this->assertSame(ResponseCode::DATA_NOT_FOUND, $exception->codeEnum);
            $this->assertSame(404, $exception->httpStatus);
            $this->assertSame('证件号不存在', $exception->getMessage());
        }
    }

    public function test_code_601_maps_to_param_error_without_retry(): void
    {
        Http::fake([
            self::HOSPITAL_URL.'/patient/profile*' => Http::response($this->errorEnvelope(601, '患者标识不能为空'), 400),
        ]);

        try {
            $this->hospitalClient()->patientProfile(['patientId' => 'P000001']);
            $this->fail('应抛出 BusinessException');
        } catch (BusinessException $exception) {
            $this->assertSame(ResponseCode::PARAM_ERROR, $exception->codeEnum);
            $this->assertSame(422, $exception->httpStatus);
        }

        // 601 属调用方 Bug，绝不能重试把流量放大
        Http::assertSentCount(1);
    }

    public function test_code_602_maps_to_param_error(): void
    {
        Http::fake([
            self::HOSPITAL_URL.'/staff/list*' => Http::response($this->errorEnvelope(602, 'status 取值非法'), 400),
        ]);

        try {
            $this->hospitalClient()->staffList(['status' => 1]);
            $this->fail('应抛出 BusinessException');
        } catch (BusinessException $exception) {
            $this->assertSame(ResponseCode::PARAM_ERROR, $exception->codeEnum);
            $this->assertSame(422, $exception->httpStatus);
        }
    }

    public function test_code_415_maps_to_business_error(): void
    {
        Http::fake([
            self::HOSPITAL_URL.'/encounter/list*' => Http::response($this->errorEnvelope(415, '结构版本不支持'), 400),
        ]);

        try {
            $this->hospitalClient()->encounters([]);
            $this->fail('应抛出 BusinessException');
        } catch (BusinessException $exception) {
            $this->assertSame(ResponseCode::BUSINESS_ERROR, $exception->codeEnum);
            $this->assertSame(400, $exception->httpStatus);
        }
    }

    public function test_code_500_retries_three_times_then_maps_to_timeout(): void
    {
        Http::fake([
            self::HOSPITAL_URL.'/staff/list*' => Http::response($this->errorEnvelope(500, '服务内部错误'), 500),
        ]);

        try {
            $this->hospitalClient()->staffList([]);
            $this->fail('应抛出 BusinessException');
        } catch (BusinessException $exception) {
            $this->assertSame(ResponseCode::THIRD_PARTY_TIMEOUT, $exception->codeEnum);
            $this->assertSame(503, $exception->httpStatus);
        }

        Http::assertSentCount(3);
    }

    public function test_connection_exception_maps_to_third_party_timeout(): void
    {
        Http::fake(static function (): void {
            throw new ConnectionException('connection timed out');
        });

        try {
            $this->hospitalClient()->staffList([]);
            $this->fail('应抛出 BusinessException');
        } catch (BusinessException $exception) {
            $this->assertSame(ResponseCode::THIRD_PARTY_TIMEOUT, $exception->codeEnum);
            $this->assertSame(503, $exception->httpStatus);
        }
    }

    public function test_invalid_response_structure_maps_to_timeout(): void
    {
        Http::fake([
            self::HOSPITAL_URL.'/staff/list*' => Http::response(['foo' => 'bar'], 200),
        ]);

        try {
            $this->hospitalClient()->staffList([]);
            $this->fail('应抛出 BusinessException');
        } catch (BusinessException $exception) {
            $this->assertSame(ResponseCode::THIRD_PARTY_TIMEOUT, $exception->codeEnum);
            $this->assertSame(503, $exception->httpStatus);
        }
    }

    public function test_terminal_request_without_device_code_is_rejected(): void
    {
        Http::fake();

        try {
            $this->terminalClient()->verifyStaff('', 'D0001');
            $this->fail('应抛出 BusinessException');
        } catch (BusinessException $exception) {
            $this->assertSame(ResponseCode::PARAM_ERROR, $exception->codeEnum);
            $this->assertSame(422, $exception->httpStatus);
        }

        Http::assertNothingSent();
    }

    public function test_terminal_401_refreshes_token_once_and_retries(): void
    {
        Http::fake([
            self::TERMINAL_URL.'/terminal/token' => Http::sequence()
                ->push($this->tokenEnvelope('token-old'))
                ->push($this->tokenEnvelope('token-new')),
            self::TERMINAL_URL.'/terminal/staff/verify' => Http::sequence()
                ->push($this->errorEnvelope(401, 'token 已过期'), 401)
                ->push($this->envelope(['exists' => true])),
        ]);

        $result = $this->terminalClient()->verifyStaff('DEV001', 'D0001');

        $this->assertTrue($result['exists']);
        Http::assertSentCount(4);

        Http::assertSent(function (Request $request): bool {
            return $request->url() === self::TERMINAL_URL.'/terminal/staff/verify'
                && $request->hasHeader('Authorization', 'Bearer token-new');
        });
    }
}
