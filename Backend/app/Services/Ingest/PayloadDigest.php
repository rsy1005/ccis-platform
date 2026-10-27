<?php

namespace App\Services\Ingest;

/**
 * 业务载荷规范化摘要（基线详细设计 §24.3）。
 *
 * 只对业务载荷计算，不含信封标识与追踪号等技术包装——
 * 因此结构升级导致的原文变化不会影响"是否同一份内容"的判断。
 */
class PayloadDigest
{
    /** 载荷的规范化摘要 */
    public function hash(mixed $payload): string
    {
        return hash('sha256', $this->canonicalJson($payload));
    }

    /**
     * 递归按键排序后序列化，保证同样内容产生同样摘要。
     */
    private function canonicalJson(mixed $value): string
    {
        if (is_array($value)) {
            $isList = $value === [] || array_keys($value) === range(0, count($value) - 1);
            if ($isList) {
                return '['.implode(',', array_map(fn ($item) => $this->canonicalJson($item), $value)).']';
            }

            ksort($value);
            $parts = [];
            foreach ($value as $key => $item) {
                $parts[] = json_encode((string) $key, JSON_UNESCAPED_UNICODE).':'.$this->canonicalJson($item);
            }

            return '{'.implode(',', $parts).'}';
        }

        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
