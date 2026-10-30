<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * 手机号校验（中国大陆 11 位）。
 *
 * 只做格式校验，不做归属地/在网判断——那属于外部服务能力。
 * 非必填场景请在外层加 nullable。
 */
class PhoneNumber implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || preg_match('/^1[3-9]\d{9}$/', $value) !== 1) {
            $fail('手机号格式不正确');
        }
    }
}
