<?php

namespace App\Models\Concerns;

use App\Support\Serialization\NameConverter;

/**
 * 模型对外序列化约定（接口文档总览 §2）。
 *
 * 一次处理三件事，保证模型直接 toArray() 就是接口能用的形状：
 *   1. 键名 snake_case → camelCase；
 *   2. 主键与关联 ID 按字符串输出（bigint 超过 JS 安全整数会丢精度）；
 *   3. 时间统一 Y-m-d H:i:s（见 SerializesDates）。
 *
 * 只转换顶层键名与顶层标识列，不递归业务 JSON 字段，
 * 避免破坏 payload 等外部原始报文的语义。
 */
trait ApiSerializes
{
    use SerializesDates;

    /**
     * @return array<string, mixed>
     */
    public function attributesToArray(): array
    {
        $attributes = NameConverter::camelizeKeys(parent::attributesToArray());

        foreach ($attributes as $key => $value) {
            if (! is_int($value)) {
                continue;
            }

            if ($key === 'id' || str_ends_with((string) $key, 'Id')) {
                $attributes[$key] = (string) $value;
            }
        }

        return $attributes;
    }
}
