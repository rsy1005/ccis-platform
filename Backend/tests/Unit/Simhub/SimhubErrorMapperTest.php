<?php

namespace Tests\Unit\Simhub;

use App\Enums\ResponseCode;
use App\Services\Simhub\Http\SimhubErrorMapper;

/**
 * 错误码映射表（接口文档 §7.1）。
 */
class SimhubErrorMapperTest extends SimhubTestCase
{
    public function test_error_code_mapping_table(): void
    {
        $cases = [
            401 => [ResponseCode::THIRD_PARTY_TIMEOUT, 503],
            404 => [ResponseCode::DATA_NOT_FOUND, 404],
            601 => [ResponseCode::PARAM_ERROR, 422],
            602 => [ResponseCode::PARAM_ERROR, 422],
            415 => [ResponseCode::BUSINESS_ERROR, 400],
            500 => [ResponseCode::THIRD_PARTY_TIMEOUT, 503],
            999 => [ResponseCode::THIRD_PARTY_TIMEOUT, 503],
        ];

        foreach ($cases as $simhubCode => [$expectedCode, $expectedHttpStatus]) {
            $exception = SimhubErrorMapper::exception($simhubCode, '上游错误', 'API-04');

            $this->assertSame($expectedCode, $exception->codeEnum);
            $this->assertSame($expectedHttpStatus, $exception->httpStatus);
            $this->assertSame('上游错误', $exception->getMessage());
        }
    }

    public function test_empty_message_falls_back_with_api_number(): void
    {
        $exception = SimhubErrorMapper::exception(500, '  ', 'API-05');

        $this->assertSame('API-05 第三方接口超时', $exception->getMessage());
    }

    public function test_empty_message_without_api_number_uses_code_text(): void
    {
        $exception = SimhubErrorMapper::exception(404, '');

        $this->assertSame('记录不存在', $exception->getMessage());
    }
}
