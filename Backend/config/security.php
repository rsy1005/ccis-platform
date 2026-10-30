<?php

/**
 * 安全与认证参数配置。
 *
 * 依据《05-公共与系统支撑模块接口文档》：
 * - 登录接口签发 JWT 访问令牌，有效期由本配置 security.accessTokenMinutes 控制，默认 60 分钟；
 * - 刷新令牌一次性轮换（旧令牌立即失效），是接口契约固定语义，不提供开关；
 * - config/jwt.php 的 ttl 与 access_token_minutes 读取同一环境变量，保持单一真值源。
 */

return [
    /** JWT 访问令牌有效期（分钟），对应接口约定 security.accessTokenMinutes */
    'access_token_minutes' => env('SECURITY_ACCESS_TOKEN_MINUTES', 60),

    /** 刷新令牌有效期（秒），对应接口返回字段 refreshExpiresIn */
    'refresh_token_ttl' => env('SECURITY_REFRESH_TOKEN_TTL', 7 * 24 * 3600),

    /** 刷新令牌一次性轮换（契约固定：旧刷新令牌立即失效） */
    'refresh_token_rotation' => true,
];
