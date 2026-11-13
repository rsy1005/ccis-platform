<?php

namespace App\Services\Simhub\Client;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Services\Simhub\Http\SimhubHttpClient;
use App\Services\Simhub\Http\TerminalTokenService;
use App\Services\Simhub\Support\SimhubValue;

/**
 * 车载侧客户端（Authorization: Bearer token）。
 *
 * 仅保留患者与医生相关的 3 个接口：
 *   T-01 换 token（患者/医生车载接口的前置鉴权）、T-03 患者查重、T-14 人员核验。
 *
 * 车辆、轨迹、监护、报警、视频、派车等接口不在本次范围内。
 */
final class TerminalSimhubClient
{
    private const SIDE = SimhubHttpClient::SIDE_TERMINAL;

    public function __construct(
        private readonly SimhubHttpClient $http,
        private readonly TerminalTokenService $tokens,
    ) {}

    /**
     * T-01 车载侧换 token（启动 + 过期前，缓存 2 小时）。
     *
     * @return array{token: string, expiresIn: int, raw: array<string, mixed>}
     */
    public function issueToken(string $deviceCode): array
    {
        return $this->tokens->issue($deviceCode);
    }

    /**
     * T-03 患者查重：有 idCardNo 按证件号精确匹配，否则姓名 + 电话。
     *
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    public function matchPatients(string $deviceCode, array $body): array
    {
        $body = SimhubValue::query($body, ['name', 'birthDate', 'phone', 'idCardNo']);

        if (! isset($body['idCardNo']) && ! isset($body['name'])) {
            throw new BusinessException('患者查重至少需要 idCardNo 或 name', ResponseCode::PARAM_ERROR, null, 422);
        }

        return $this->http->post(self::SIDE, '/terminal/patients/match', $body, $deviceCode, 'T-03') ?? [];
    }

    /**
     * T-14 人员核验：只判断工号是否在目录，不作为登录鉴权。
     *
     * @return array<string, mixed>
     */
    public function verifyStaff(string $deviceCode, string $jobNumber): array
    {
        $jobNumber = trim($jobNumber);

        if ($jobNumber === '') {
            throw new BusinessException('职工工号 jobNumber 不能为空', ResponseCode::PARAM_ERROR, null, 422);
        }

        return $this->http->post(
            self::SIDE,
            '/terminal/staff/verify',
            ['jobNumber' => $jobNumber],
            $deviceCode,
            'T-14',
        ) ?? [];
    }
}
