<?php

namespace App\Exceptions;

use App\Enums\ResponseCode;
use RuntimeException;

/**
 * 业务异常。
 *
 * Service 层校验失败时主动抛出，由统一异常处理器转成 Result 响应，
 * 避免 Service 直接依赖 HTTP 响应对象。
 */
class BusinessException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly ResponseCode $codeEnum = ResponseCode::BUSINESS_ERROR,
        public readonly mixed $data = null,
        public readonly int $httpStatus = 400,
    ) {
        parent::__construct($message);
    }
}
