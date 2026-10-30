<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * 主键/关联 ID 校验。
 *
 * 接口层 ID 按字符串传输（bigint 超过 JS 安全整数会丢精度），
 * 因此不能直接用 integer 规则；这里接受「数字字符串或整数」，且必须为正。
 */
class Id implements ValidationRule
{
    public function __construct(private readonly string $message = 'ID 格式不正确') {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_int($value)) {
            if ($value < 1) {
                $fail($this->message);
            }

            return;
        }

        if (! is_string($value) || $value === '' || strlen($value) > 19 || ! ctype_digit($value)) {
            $fail($this->message);

            return;
        }

        if ((int) $value < 1) {
            $fail($this->message);
        }
    }
}
