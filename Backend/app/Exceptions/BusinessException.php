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
    /**
     * @param  int  $httpStatus  HTTP 状态码；缺省 400。
     *                             枚举里的 httpStatus() 映射是「推荐值」，
     *                             各模块按接口文档约定显式指定，避免一处改动波及已交付接口的对外契约。
     */
    public function __construct(
        string $message,
        public readonly ResponseCode $codeEnum = ResponseCode::BUSINESS_ERROR,
        public readonly mixed $data = null,
        public readonly int $httpStatus = 400,
    ) {
        parent::__construct($message);
    }
}
