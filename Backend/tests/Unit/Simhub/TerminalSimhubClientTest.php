<?php

namespace Tests\Unit\Simhub;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/**
 * 车载侧患者 / 医生相关 3 个接口（接口文档 §5.1 / §5.3 / §5.4）。
 */
class TerminalSimhubClientTest extends SimhubTestCase
{
    public function test_issue_token_posts_device_code_and_derived_secret(): void
    {
        Http::fake([
            self::TERMINAL_URL.'/terminal/token' => Http::response($this->tokenEnvelope('token-1')),
        ]);

        $result = $this->terminalClient()->issueToken('DEV001');

        $this->assertSame('token-1', $result['token']);
        $this->assertSame(7200, $result['expiresIn']);

        Http::assertSent(function (Request $request): bool {
            $expectedSecret = 'sim-'.substr(md5('simhub-terminal|DEV001'), 0, 16);

            return $request->url() === self::TERMINAL_URL.'/terminal/token'
                && $request->data() === ['deviceCode' => 'DEV001', 'secret' => $expectedSecret];
        });
    }

    public function test_match_patients_requires_name_or_id_card(): void
    {
        Http::fake();

        try {
            $this->terminalClient()->matchPatients('DEV001', ['phone' => '13800001111']);
            $this->fail('应抛出 BusinessException');
        } catch (BusinessException $exception) {
            $this->assertSame(ResponseCode::PARAM_ERROR, $exception->codeEnum);
            $this->assertSame(422, $exception->httpStatus);
        }

        Http::assertNothingSent();
    }

    public function test_match_patients_posts_normalized_body(): void
    {
        Http::fake($this->withTerminalToken([
            self::TERMINAL_URL.'/terminal/patients/match' => Http::response($this->envelope([
                'matchType' => 'EXACT',
                'candidates' => [],
            ])),
        ]));

        $data = $this->terminalClient()->matchPatients('DEV001', [
            'name' => '张三',
            'idCardNo' => '517733199309070510',
            'birthDate' => '1993-09-07',
            'phone' => '',
            'orgId' => 1,
        ]);

        $this->assertSame('EXACT', $data['matchType']);

        Http::assertSent(function (Request $request): bool {
            return $request->url() === self::TERMINAL_URL.'/terminal/patients/match'
                && $request->data() == [
                    'name' => '张三',
                    'birthDate' => '1993-09-07',
                    'idCardNo' => '517733199309070510',
                ];
        });
    }

    public function test_verify_staff_requires_job_number(): void
    {
        Http::fake();

        try {
            $this->terminalClient()->verifyStaff('DEV001', '  ');
            $this->fail('应抛出 BusinessException');
        } catch (BusinessException $exception) {
            $this->assertSame(ResponseCode::PARAM_ERROR, $exception->codeEnum);
        }

        Http::assertNothingSent();
    }

    public function test_verify_staff_posts_job_number(): void
    {
        Http::fake($this->withTerminalToken([
            self::TERMINAL_URL.'/terminal/staff/verify' => Http::response($this->envelope(['exists' => true])),
        ]));

        $this->assertTrue($this->terminalClient()->verifyStaff('DEV001', 'D0001')['exists']);

        Http::assertSent(fn (Request $request): bool => $request->url() === self::TERMINAL_URL.'/terminal/staff/verify'
            && $request->data() === ['jobNumber' => 'D0001']);
    }
}
