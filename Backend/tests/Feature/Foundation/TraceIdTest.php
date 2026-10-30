<?php

namespace Tests\Feature\Foundation;

use App\Support\Result;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * 链路号：没有就生成、合法就透传、非法就换掉，并且一定回写在响应头。
 */
class TraceIdTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware('api')->get('/api/_test/trace', function () {
            return Result::success('ok', [
                'traceId' => request()->attributes->get('trace_id'),
            ]);
        });
    }

    public function test_未带请求号时生成并与响应头一致(): void
    {
        $response = $this->getJson('/api/_test/trace');

        $response->assertOk();

        $traceId = $response->headers->get('X-Request-Id');

        $this->assertNotEmpty($traceId);
        $response->assertJsonPath('data.traceId', $traceId);
    }

    public function test_合法请求号原样透传(): void
    {
        $incoming = '7d3f8a1c-9b2e-4f6a-8c1d-3e5b7a9f0c21';

        $response = $this->getJson('/api/_test/trace', ['X-Request-Id' => $incoming]);

        $response->assertOk();
        $this->assertSame($incoming, $response->headers->get('X-Request-Id'));
        $response->assertJsonPath('data.traceId', $incoming);
    }

    public function test_非法请求号被替换(): void
    {
        $response = $this->getJson('/api/_test/trace', ['X-Request-Id' => 'abc']);

        $response->assertOk();

        $traceId = $response->headers->get('X-Request-Id');

        $this->assertNotSame('abc', $traceId);
        $this->assertNotEmpty($traceId);
        $response->assertJsonPath('data.traceId', $traceId);
    }
}
