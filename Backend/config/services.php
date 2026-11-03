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
    ],

];
