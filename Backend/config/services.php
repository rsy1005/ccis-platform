<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    /*
    |--------------------------------------------------------------------------
    | 远程会诊室（独立服务，接口文档 01 §4.3.29）
    |--------------------------------------------------------------------------
    |
    | 会诊室只负责房间、参会人、入会链接与消息投递；主系统按 consultNo
    | 调用其内部接口。地址与 X-Service-Token 由部署配置约定。
    |
    | 超时：发起会诊是同步接口，宁可快速失败落 PLACEHOLDER 待重试，
    | 也不让救护车端干等，故连接 2s / 总 5s。
    |
    */

    'teleconsultation' => [
        'base_url' => env('TELECONSULTATION_BASE_URL', ''),
        'service_token' => env('TELECONSULTATION_SERVICE_TOKEN', ''),
        'connect_timeout' => (int) env('TELECONSULTATION_CONNECT_TIMEOUT', 2),
        'timeout' => (int) env('TELECONSULTATION_TIMEOUT', 5),
        // 会诊室 HTTPS 证书校验：PHP 未配置 curl.cainfo 时使用项目内置 CA，避免 cURL error 60
        'ca_bundle' => env('TELECONSULTATION_CA_BUNDLE', 'resources/certs/cacert.pem'),
    ],

    /*
    |--------------------------------------------------------------------------
    | 外部系统模拟器 SimHub（主系统调用模拟器接口文档 V1.0）
    |--------------------------------------------------------------------------
    |
    | 联调环境地址与密钥可以进配置文件（§2.3）；密钥不写日志、不出现在
    | 接口响应里。正式环境落 sys_platform_integration / ext_hospital_provider。
    |
    | 车载侧凭据（§5.1）：一机一密，默认按公式派生
    |   'sim-' + substr(md5('simhub-terminal|' . deviceCode), 0, 16)
    | 可用 SIMHUB_TERMINAL_SECRETS 覆盖（格式 "TERM-120-01=xxx,TERM-120-02=yyy"）。
    |
    */

    'simhub' => [
        'base_url' => env('SIMHUB_BASE_URL', 'http://127.0.0.1:18790'),
        // 主系统拉取车载数据时使用的终端身份（文档未规定，联调用默认终端）
        'default_device_code' => env('SIMHUB_DEFAULT_DEVICE_CODE', 'TERM-120-01'),
        'terminal_secrets' => env('SIMHUB_TERMINAL_SECRETS', ''),
        // token 缓存键前缀（§5.1 / §10.2#5）；注意 CACHE_PREFIX 必须为空，否则双前缀
        'token_cache_prefix' => 'eccis:ext:simhub:token:',
        // token 有效期 7200 秒，提前 300 秒续期（§5.1）
        'token_ttl' => (int) env('SIMHUB_TOKEN_TTL', 7200),
        'token_renew_ahead' => (int) env('SIMHUB_TOKEN_RENEW_AHEAD', 300),
        // 超时与重试（§8.3）：连接 2s、总 5s；重试仅 5xx/超时，指数退避，最多 3 次
        'connect_timeout' => (int) env('SIMHUB_CONNECT_TIMEOUT', 2),
        'timeout' => (int) env('SIMHUB_TIMEOUT', 5),
        'retry_times' => (int) env('SIMHUB_RETRY_TIMES', 3),
    ],

    /*
    |--------------------------------------------------------------------------
    | 医院信息平台模拟器（SimHub，接口文档《主系统调用模拟器接口文档 V1.0》）
    |--------------------------------------------------------------------------
    |
    | 一个进程两套凭据：
    |   - 医院侧 /api/v1：X-App-Id / X-App-Secret；
    |   - 车载侧 /internal/v1：T-01 换取的 Bearer token，一机一密。
    |
    | 超时与重试按文档 §8.3：连接 2s、总 5s；仅 5xx/超时重试，最多 3 次。
    |
    */

    'simhub' => [
        'base_url' => env('SIMHUB_BASE_URL', 'http://127.0.0.1:18790'),
        'hospital_base_path' => env('SIMHUB_HOSPITAL_BASE_PATH', '/api/v1'),
        'terminal_base_path' => env('SIMHUB_TERMINAL_BASE_PATH', '/internal/v1'),
        'app_id' => env('SIMHUB_APP_ID', 'sim-hospital-app'),
        'app_secret' => env('SIMHUB_APP_SECRET', 'sim-hospital-secret'),
        'terminal_secret' => env('SIMHUB_TERMINAL_SECRET', ''),
        'connect_timeout' => (int) env('SIMHUB_CONNECT_TIMEOUT', 2),
        'timeout' => (int) env('SIMHUB_TIMEOUT', 5),
        'retry_max' => (int) env('SIMHUB_RETRY_MAX', 3),
        'retry_sleep_ms' => (int) env('SIMHUB_RETRY_SLEEP_MS', 1000),
        'token_ttl' => (int) env('SIMHUB_TOKEN_TTL', 7200),
    ],

];
