<?php

return [

    /*
    |--------------------------------------------------------------------------
    | SimHub 模拟器（主系统调用模拟器接口文档 §2）
    |--------------------------------------------------------------------------
    |
    | 当前接车载侧 /internal/v1：终端鉴权（T-01）、车辆台账、车辆状态
    | （G-03）、轨迹（G-02）、里程与工时（G-04）、车载监护最新一条（M-01）。
    | 医院侧 app_id / app_secret 预留，本组接口不使用；密钥不写日志、
    | 不出现在接口响应里。
    |
    | 超时：连接 2s、总 5s；仅 5xx/超时重试，最多 3 次（退避 1s/2s）。
    | 令牌按 deviceCode 缓存，TTL 比 expiresIn 少 300 秒。
    |
    */

    'base_url' => env('SIMHUB_BASE_URL', 'http://106.53.9.56:18790'),

    'app_id' => env('SIMHUB_APP_ID', ''),

    'app_secret' => env('SIMHUB_APP_SECRET', ''),

    // 车载终端密钥；留空时按文档规则派生：sim-{md5("simhub-terminal|"+deviceCode)[:16]}
    'terminal_secret' => env('SIMHUB_TERMINAL_SECRET', ''),

    // 车辆台账同步（§5.2 定时全量）换 token 的兜底 deviceCode。
    // 台账是全局列表，deviceCode 只用于换取 Bearer 令牌，不参与列表查询参数。
    'sync_device_code' => env('SIMHUB_SYNC_DEVICE_CODE', 'TERM-120-01'),

    'connect_timeout' => (int) env('SIMHUB_CONNECT_TIMEOUT', 2),

    'timeout' => (int) env('SIMHUB_TIMEOUT', 5),

    'retry_attempts' => 3,

    'token_ttl_buffer' => 300,

];
