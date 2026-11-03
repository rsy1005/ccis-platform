<?php

namespace App\Enums;

/**
 * 统一响应码（后端代码开发规则手册 五、异常处理与报错规范）。
 *
 * 码值以手册「2.2~2.8 报错响应码规范」分段字典为准：
 * 10000 参数段 / 20000 认证授权段 / 30000 数据段 / 40000 业务段 /
 * 50000 第三方服务段 / 60000 数据库段 / 90000 系统段。
 *
 * 与手册冲突之处的取舍（已在代码修改记录 2026-10-30.md 登记）：
 * 1. 手册「2.1 通用响应码」(1=系统异常、2=数据不存在…) 与分段码重复定义同一含义，
 *    统一采用分段码，避免双码同义；
 * 2. 手册示例枚举中 FORBIDDEN=20002 与 2.3 段位表（20002=Token失效、20005=无访问权限）冲突，
 *    统一以 2.3 段位表为准：无权限=20005。
 *
 * HTTP 状态码在枚举内集中映射，Controller / Service 只关心业务码，
 * 不散落 200/400/500 这类魔法数字。
 */
enum ResponseCode: int
{
    // ===== 成功 =====

    /** 成功 */
    case SUCCESS = 0;

    // ===== 参数相关（10000 段，手册 2.2）=====

    /** 参数错误 */
    case PARAM_ERROR = 10001;

    /** 必填参数缺失 */
    case PARAM_MISSING = 10002;

    /** 参数格式错误 */
    case PARAM_FORMAT_ERROR = 10003;

    /** 参数超出范围 */
    case PARAM_OUT_OF_RANGE = 10004;

    /** 非法参数 */
    case PARAM_ILLEGAL = 10005;

    /** 文件格式错误 */
    case FILE_FORMAT_ERROR = 10006;

    /** 文件过大 */
    case FILE_TOO_LARGE = 10007;

    /** 上传失败 */
    case UPLOAD_FAILED = 10008;

    // ===== 认证授权（20000 段，手册 2.3）=====

    /** 未登录 */
    case UNAUTHORIZED = 20001;

    /** Token失效 */
    case TOKEN_INVALID = 20002;

    /** Token错误 */
    case TOKEN_ERROR = 20003;

    /** 登录已过期 */
    case LOGIN_EXPIRED = 20004;

    /** 无访问权限 */
    case FORBIDDEN = 20005;

    /** 账号被禁用 */
    case ACCOUNT_DISABLED = 20006;

    /** 账号被冻结 */
    case ACCOUNT_FROZEN = 20007;

    /** 密码错误 */
    case PASSWORD_ERROR = 20008;

    // ===== 数据相关（30000 段，手册 2.4）=====

    /** 数据不存在 */
    case DATA_NOT_FOUND = 30001;

    /** 数据已删除 */
    case DATA_DELETED = 30002;

    /** 数据重复 */
    case DATA_DUPLICATED = 30003;

    /** 数据状态异常 */
    case DATA_STATE_ERROR = 30004;

    /** 数据已锁定 */
    case DATA_LOCKED = 30005;

    /** 数据关联存在 */
    case DATA_REFERENCED = 30006;

    /** 数据校验失败 */
    case DATA_VALIDATION_FAILED = 30007;

    /** 数据版本冲突 */
    case DATA_VERSION_CONFLICT = 30008;

    // ===== 业务相关（40000 段，手册 2.5）=====

    /** 操作失败 */
    case BUSINESS_ERROR = 40001;

    /** 当前状态不可操作 */
    case BUSINESS_STATE_FORBIDDEN = 40002;

    /** 审批未通过 */
    case APPROVAL_REJECTED = 40003;

    /** 库存不足 */
    case INSUFFICIENT_STOCK = 40004;

    /** 金额超限 */
    case AMOUNT_EXCEEDED = 40005;

    /** 超出配额 */
    case QUOTA_EXCEEDED = 40006;

    /** 已提交审核 */
    case ALREADY_SUBMITTED = 40007;

    /** 已完成不可修改 */
    case ALREADY_FINISHED = 40008;

    /** 重复提交 */
    case DUPLICATE_SUBMISSION = 40009;

    /** 超出业务规则限制 */
    case BUSINESS_RULE_EXCEEDED = 40010;

    // 远程会诊模块（接口文档 01 §2.5）：
    // 40010 兼用作「会诊申请已被他人承接」——PHP backed enum 不允许同值双 case，
    // 该场景复用本 case 并覆写 msg / data.currentAssignee（取舍见代码修改记录 2026-11-03）；
    // 接口文档 01 §2.5 约定该场景返回 409，故本 case 的 HTTP 状态映射为 409。
    /** 转交待确认期间不允许接单或再次转交（接口文档 01 §2.5） */
    case HANDOVER_PENDING = 40011;

    /** 目标科室未配置值班队列（DUTY_QUEUE_NOT_CONFIGURED，接口文档 01 §2.5） */
    case DUTY_QUEUE_NOT_CONFIGURED = 40020;

    // ===== 第三方服务（50000 段，手册 2.6）=====

    /** 微信接口异常 */
    case WECHAT_API_ERROR = 50001;

    /** 支付宝接口异常 */
    case ALIPAY_API_ERROR = 50002;

    /** 短信发送失败 */
    case SMS_SEND_FAILED = 50003;

    /** 邮件发送失败 */
    case MAIL_SEND_FAILED = 50004;

    /** OSS上传失败 */
    case OSS_UPLOAD_FAILED = 50005;

    /** Redis连接失败 */
    case REDIS_CONNECTION_FAILED = 50006;

    /** MQ消息发送失败 */
    case MQ_SEND_FAILED = 50007;

    /** 第三方接口超时 */
    case THIRD_PARTY_TIMEOUT = 50008;

    // ===== 数据库异常（60000 段，手册 2.7）=====

    /** 数据库连接失败 */
    case DATABASE_ERROR = 60001;

    /** SQL执行失败 */
    case SQL_EXEC_FAILED = 60002;

    /** 事务提交失败 */
    case TRANSACTION_COMMIT_FAILED = 60003;

    /** 事务回滚 */
    case TRANSACTION_ROLLBACK = 60004;

    /** 唯一索引冲突 */
    case UNIQUE_INDEX_CONFLICT = 60005;

    /** 外键约束失败 */
    case FK_CONSTRAINT_FAILED = 60006;

    /** 死锁异常 */
    case DEADLOCK = 60007;

    /** 数据库超时 */
    case DATABASE_TIMEOUT = 60008;

    // ===== 系统异常（90000 段，手册 2.8）=====

    /** 系统异常 */
    case SYSTEM_ERROR = 90001;

    /** 未知错误 */
    case UNKNOWN_ERROR = 90002;

    /** 程序运行异常 */
    case RUNTIME_ERROR = 90003;

    /** 服务繁忙 */
    case SERVICE_BUSY = 90004;

    /** 系统维护中 */
    case MAINTENANCE = 90005;

    /** 配置错误 */
    case CONFIG_ERROR = 90006;

    /** 文件读写失败 */
    case FILE_IO_ERROR = 90007;

    /** 服务器内部错误 */
    case INTERNAL_SERVER_ERROR = 90008;

    public function msg(): string
    {
        return match ($this) {
            self::SUCCESS => '成功',
            self::PARAM_ERROR => '参数错误',
            self::PARAM_MISSING => '必填参数缺失',
            self::PARAM_FORMAT_ERROR => '参数格式错误',
            self::PARAM_OUT_OF_RANGE => '参数超出范围',
            self::PARAM_ILLEGAL => '非法参数',
            self::FILE_FORMAT_ERROR => '文件格式错误',
            self::FILE_TOO_LARGE => '文件过大',
            self::UPLOAD_FAILED => '上传失败',
            self::UNAUTHORIZED => '未登录',
            self::TOKEN_INVALID => 'Token失效',
            self::TOKEN_ERROR => 'Token错误',
            self::LOGIN_EXPIRED => '登录已过期',
            self::FORBIDDEN => '无访问权限',
            self::ACCOUNT_DISABLED => '账号被禁用',
            self::ACCOUNT_FROZEN => '账号被冻结',
            self::PASSWORD_ERROR => '密码错误',
            self::DATA_NOT_FOUND => '记录不存在',
            self::DATA_DELETED => '数据已删除',
            self::DATA_DUPLICATED => '数据重复',
            self::DATA_STATE_ERROR => '数据状态异常',
            self::DATA_LOCKED => '数据已锁定',
            self::DATA_REFERENCED => '数据关联存在',
            self::DATA_VALIDATION_FAILED => '数据校验失败',
            self::DATA_VERSION_CONFLICT => '数据已被他人修改，请刷新后重试',
            self::BUSINESS_ERROR => '业务处理失败',
            self::BUSINESS_STATE_FORBIDDEN => '当前状态不可操作',
            self::APPROVAL_REJECTED => '审批未通过',
            self::INSUFFICIENT_STOCK => '库存不足',
            self::AMOUNT_EXCEEDED => '金额超限',
            self::QUOTA_EXCEEDED => '超出配额',
            self::ALREADY_SUBMITTED => '已提交审核',
            self::ALREADY_FINISHED => '已完成不可修改',
            self::DUPLICATE_SUBMISSION => '请勿重复提交',
            self::BUSINESS_RULE_EXCEEDED => '超出业务规则限制',
            self::HANDOVER_PENDING => '转交待确认期间不允许接单或再次转交',
            self::DUTY_QUEUE_NOT_CONFIGURED => '该科室未配置值班队列',
            self::WECHAT_API_ERROR => '微信接口异常',
            self::ALIPAY_API_ERROR => '支付宝接口异常',
            self::SMS_SEND_FAILED => '短信发送失败',
            self::MAIL_SEND_FAILED => '邮件发送失败',
            self::OSS_UPLOAD_FAILED => 'OSS上传失败',
            self::REDIS_CONNECTION_FAILED => 'Redis连接失败',
            self::MQ_SEND_FAILED => 'MQ消息发送失败',
            self::THIRD_PARTY_TIMEOUT => '第三方接口超时',
            self::DATABASE_ERROR => '数据库连接失败',
            self::SQL_EXEC_FAILED => 'SQL执行失败',
            self::TRANSACTION_COMMIT_FAILED => '事务提交失败',
            self::TRANSACTION_ROLLBACK => '事务回滚',
            self::UNIQUE_INDEX_CONFLICT => '数据重复，请检查后提交',
            self::FK_CONSTRAINT_FAILED => '外键约束失败',
            self::DEADLOCK => '死锁异常',
            self::DATABASE_TIMEOUT => '数据库超时',
            self::SYSTEM_ERROR => '系统异常',
            self::UNKNOWN_ERROR => '未知错误',
            self::RUNTIME_ERROR => '程序运行异常',
            self::SERVICE_BUSY => '服务繁忙',
            self::MAINTENANCE => '系统维护中',
            self::CONFIG_ERROR => '配置错误',
            self::FILE_IO_ERROR => '文件读写失败',
            self::INTERNAL_SERVER_ERROR => '服务器内部错误',
        };
    }

    public function httpStatus(): int
    {
        return match ($this) {
            self::SUCCESS => 200,

            // 参数段：统一 422（含文件上传类参数问题）
            self::PARAM_ERROR,
            self::PARAM_MISSING,
            self::PARAM_FORMAT_ERROR,
            self::PARAM_OUT_OF_RANGE,
            self::PARAM_ILLEGAL,
            self::FILE_FORMAT_ERROR,
            self::FILE_TOO_LARGE,
            self::UPLOAD_FAILED => 422,

            // 认证段：未认证类 401，权限与账号状态类 403
            self::UNAUTHORIZED,
            self::TOKEN_INVALID,
            self::TOKEN_ERROR,
            self::LOGIN_EXPIRED,
            self::PASSWORD_ERROR => 401,
            self::FORBIDDEN,
            self::ACCOUNT_DISABLED,
            self::ACCOUNT_FROZEN => 403,

            // 数据段：不存在/已删除 404，状态与版本冲突 409，其余 422
            self::DATA_NOT_FOUND,
            self::DATA_DELETED => 404,
            self::DATA_DUPLICATED,
            self::DATA_STATE_ERROR,
            self::DATA_LOCKED,
            self::DATA_REFERENCED,
            self::DATA_VERSION_CONFLICT => 409,
            self::DATA_VALIDATION_FAILED => 422,

            // 业务段：默认 400，状态/重复类冲突按接口约定返回 409
            self::BUSINESS_STATE_FORBIDDEN,
            self::ALREADY_FINISHED,
            self::DUPLICATE_SUBMISSION,
            self::HANDOVER_PENDING => 409,
            self::BUSINESS_ERROR,
            self::APPROVAL_REJECTED,
            self::INSUFFICIENT_STOCK,
            self::AMOUNT_EXCEEDED,
            self::QUOTA_EXCEEDED,
            self::ALREADY_SUBMITTED,
            self::BUSINESS_RULE_EXCEEDED => 400,

            // 会诊值班队列未配置按接口约定返回 422（接口文档 01 §2.5）
            self::DUTY_QUEUE_NOT_CONFIGURED => 422,

            // 第三方段：上游不可用或超时，统一 503
            self::WECHAT_API_ERROR,
            self::ALIPAY_API_ERROR,
            self::SMS_SEND_FAILED,
            self::MAIL_SEND_FAILED,
            self::OSS_UPLOAD_FAILED,
            self::REDIS_CONNECTION_FAILED,
            self::MQ_SEND_FAILED,
            self::THIRD_PARTY_TIMEOUT => 503,

            // 数据库段与系统段：统一 500，维护中 503
            self::DATABASE_ERROR,
            self::SQL_EXEC_FAILED,
            self::TRANSACTION_COMMIT_FAILED,
            self::TRANSACTION_ROLLBACK,
            self::UNIQUE_INDEX_CONFLICT,
            self::FK_CONSTRAINT_FAILED,
            self::DEADLOCK,
            self::DATABASE_TIMEOUT,
            self::SYSTEM_ERROR,
            self::UNKNOWN_ERROR,
            self::RUNTIME_ERROR,
            self::SERVICE_BUSY,
            self::CONFIG_ERROR,
            self::FILE_IO_ERROR,
            self::INTERNAL_SERVER_ERROR => 500,
            self::MAINTENANCE => 503,
        };
    }
}
