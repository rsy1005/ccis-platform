<?php

namespace App\Services\Ingest;

/**
 * 接入 ACK 语义（基线详细设计 §7.4）。
 *
 * 每个值的含义必须严格区分，尤其是 ACCEPTED 与 APPLIED：
 * 「已接受」只表示通过基础校验并被可靠接收，**不等价于最终业务应用成功**。
 * 这两者被混为一谈，是接入层最常见的语义失真。
 */
final class AckCode
{
    /** 已通过基础校验并被可靠接收，不等价于最终业务应用成功 */
    public const ACCEPTED = 'ACCEPTED';

    /** 已完成幂等应用 */
    public const APPLIED = 'APPLIED';

    /** 同幂等键的同一消息已处理 */
    public const DUPLICATE = 'DUPLICATE';

    /** 当前可重试 */
    public const RETRYABLE_ERROR = 'RETRYABLE_ERROR';

    /** 鉴权、结构或业务前置条件不可接受 */
    public const REJECTED = 'REJECTED';

    /** 冲突或低置信，需要人工处理 */
    public const REVIEW_REQUIRED = 'REVIEW_REQUIRED';

    /** 错误分类（基线 §7.5） */
    public const KIND_AUTH = 'AUTH';

    public const KIND_SCHEMA = 'SCHEMA';

    public const KIND_VALIDATION = 'VALIDATION';

    public const KIND_DUPLICATE = 'DUPLICATE';

    public const KIND_CONFLICT = 'CONFLICT';

    public const KIND_DEPENDENCY = 'DEPENDENCY';

    public const KIND_INTERNAL = 'INTERNAL';
}
