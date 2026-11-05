<?php

namespace App\Exceptions;

use App\Enums\ResponseCode;
use App\Support\Result;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use PHPOpenSourceSaver\JWTAuth\Exceptions\JWTException;
use PHPOpenSourceSaver\JWTAuth\Exceptions\TokenExpiredException;
use PHPOpenSourceSaver\JWTAuth\Exceptions\TokenInvalidException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * A list of exception types with their corresponding custom log levels.
     *
     * @var array<class-string<\Throwable>, \Psr\Log\LogLevel::*>
     */
    protected $levels = [
        //
    ];

    /**
     * A list of the exception types that are not reported.
     *
     * @var array<int, class-string<\Throwable>>
     */
    protected $dontReport = [
        // 业务与参数类异常是正常流程分支，不是系统故障，不写异常日志
        BusinessException::class,
        ValidationException::class,
        AuthenticationException::class,
        AuthorizationException::class,
        ModelNotFoundException::class,
        NotFoundHttpException::class,
    ];

    /**
     * A list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }

    /**
     * 统一异常响应（后端代码开发规则手册 五、异常处理与报错规范）。
     */
    public function render($request, Throwable $e)
    {
        // FormRequest 主动抛出的响应（如来源接入的 ACK 失败）原样返回
        if ($e instanceof HttpResponseException) {
            return $e->getResponse();
        }

        // 参数验证异常
        if ($e instanceof ValidationException) {
            return Result::error(
                ResponseCode::PARAM_ERROR,
                collect($e->errors())->flatten()->first(),
                null,
                422
            );
        }

        // 未登录
        if ($e instanceof AuthenticationException) {
            return Result::error(ResponseCode::UNAUTHORIZED);
        }

        /*
         * JWT 令牌类异常：必须按业务码区分，不能落到「系统异常」，
         * 否则前端无法判断该跳登录页还是刷新令牌。
         * TokenExpiredException / TokenInvalidException 均继承 JWTException，故先判子类。
         */
        if ($e instanceof TokenExpiredException) {
            return Result::error(ResponseCode::LOGIN_EXPIRED, '登录已过期，请重新登录');
        }

        if ($e instanceof TokenInvalidException) {
            return Result::error(ResponseCode::TOKEN_INVALID, '登录凭证无效');
        }

        if ($e instanceof JWTException) {
            return Result::error(ResponseCode::TOKEN_ERROR);
        }

        // 无权限
        if ($e instanceof AuthorizationException) {
            return Result::error(ResponseCode::FORBIDDEN);
        }

        // 模型不存在
        if ($e instanceof ModelNotFoundException) {
            return Result::error(ResponseCode::DATA_NOT_FOUND);
        }

        // 业务异常
        if ($e instanceof BusinessException) {
            return Result::error(
                $e->codeEnum,
                $e->getMessage(),
                $e->data,
                $e->httpStatus ?? $e->codeEnum->httpStatus()
            );
        }

        // 数据库异常
        if ($e instanceof QueryException) {
            $this->logException($request, $e, '数据库异常', [
                'sql' => $e->getSql(),
                'bindings' => $e->getBindings(),
            ]);

            return Result::error(ResponseCode::DATABASE_ERROR);
        }

        // Redis 连接异常：基础设施故障，单独给 50006，便于前端与告警区分
        if ($this->isRedisUnavailable($e)) {
            $this->logException($request, $e, 'Redis连接失败');

            return Result::error(ResponseCode::REDIS_CONNECTION_FAILED);
        }

        // 路由不存在
        if ($e instanceof NotFoundHttpException) {
            return Result::error(
                ResponseCode::DATA_NOT_FOUND,
                '接口不存在',
                null,
                404
            );
        }

        // 限流、方法不允许等 HTTP 异常，保留原始状态码
        if ($e instanceof HttpExceptionInterface) {
            $status = $e->getStatusCode();

            return Result::error(
                $status === 429 ? ResponseCode::BUSINESS_ERROR : ResponseCode::SYSTEM_ERROR,
                $this->httpMessage($status),
                null,
                $status
            );
        }

        // 未知异常
        $this->logException($request, $e, '系统异常');

        return Result::error(ResponseCode::SYSTEM_ERROR);
    }

    /**
     * 是否为 Redis 连接类故障。
     *
     * predis 抛 Predis\Connection\ConnectionException；装了 phpredis 扩展的环境
     * 抛 RedisException。两者都归到 50006（Redis连接失败）。
     */
    private function isRedisUnavailable(Throwable $e): bool
    {
        if ($e instanceof \Predis\Connection\ConnectionException) {
            return true;
        }

        return class_exists(\RedisException::class) && $e instanceof \RedisException;
    }

    /**
     * 异常日志统一写 exception 通道（保留 30 天）。
     */
    private function logException($request, Throwable $e, string $title, array $extra = []): void
    {
        Log::channel('exception')->error($title, array_merge([
            'trace_id' => $request->attributes->get('trace_id'),
            'message' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString(),
        ], $extra));
    }

    private function httpMessage(int $status): ?string
    {
        return match ($status) {
            405 => '请求方法不被允许',
            429 => '请求过于频繁，请稍后重试',
            503 => '服务暂不可用',
            default => null,
        };
    }
}
