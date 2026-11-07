<?php

namespace App\Services\Integration\Simhub;

use App\Enums\ResponseCode;
use RuntimeException;
use Throwable;

/**
 * SimHub 调用异常（模拟器业务码 → 主系统码映射，主系统调用模拟器接口文档 §7.1）。
 *
 * 映射与重试纪律：
 *   401 → 50008（token 过期由 Client 重换一次后重试；凭据错不重试）
 *   404 → 30001（业务正常结果，如车辆未绑定患者，不当故障告警）
 *   601/602 → 10001（调用方问题，绝对不能重试，否则把 Bug 放大成流量）
 *   415 → 40001（结构版本不支持，故障注入 schema_unsupported 时出现）
 *   500/超时 → 50008（可重试：退避 1s/2s/4s，最多 3 次）
 */
final class SimhubException extends RuntimeException
{
    public function __construct(
        public readonly int $simhubCode,
        public readonly int $simhubHttpStatus,
        string $message,
        public readonly bool $retryable = false,
    ) {
        parent::__construct($message);
    }

    /**
     * 由模拟器响应外壳构造（{ code, message, data, serverTime }）。
     */
    public static function fromResponse(int $simhubCode, int $httpStatus, string $message): self
    {
        // 仅 500/超时可重试（文档 §7.1）；401 的重换逻辑由 Client 单独处理
        return new self($simhubCode, $httpStatus, $message, $simhubCode === 500);
    }

    /**
     * 连接/读取超时。
     */
    public static function timeout(string $method, string $path, Throwable $previous): self
    {
        return new self(0, 0, sprintf('SimHub %s %s 超时：%s', $method, $path, $previous->getMessage()), true);
    }

    /**
     * 主系统业务码（文档 §7.1 映射表）。
     */
    public function mainSystemCode(): ResponseCode
    {
        return match ($this->simhubCode) {
            404 => ResponseCode::DATA_NOT_FOUND,
            601, 602 => ResponseCode::PARAM_ERROR,
            415 => ResponseCode::BUSINESS_ERROR,
            // 401 / 500 / 超时统一走第三方不可用
            default => ResponseCode::THIRD_PARTY_TIMEOUT,
        };
    }
}
