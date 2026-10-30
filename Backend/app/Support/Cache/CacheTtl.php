<?php

namespace App\Support\Cache;

/**
 * 缓存时长（秒）。禁止无 TTL 的永久缓存。
 *
 * 取值按「数据多久不变」划分，不按接口重要性划分：
 *   - 字典/枚举：一天；
 *   - 系统参数：一小时（保存时主动 forget，不依赖过期）；
 *   - 权限：十分钟（停用/改角色需较快生效）；
 *   - 统计：一分钟（看板可接受短暂滞后）。
 */
final class CacheTtl
{
    /** 一分钟：高频刷新的统计 */
    public const MINUTE = 60;

    /** 十分钟：权限、用户可操作范围 */
    public const SHORT = 600;

    /** 一小时：系统参数、机构树 */
    public const MEDIUM = 3600;

    /** 一天：字典、枚举、平台基础数据 */
    public const LONG = 86400;
}
