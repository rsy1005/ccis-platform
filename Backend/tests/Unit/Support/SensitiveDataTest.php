<?php

namespace Tests\Unit\Support;

use App\Support\Security\SensitiveData;
use PHPUnit\Framework\TestCase;

class SensitiveDataTest extends TestCase
{
    public function test_递归剔除非明文敏感字段(): void
    {
        $redacted = SensitiveData::redact([
            'loginName' => 'doctor01',
            'password' => 'secret-plain',
            'profile' => [
                'refreshToken' => 'abc.def.ghi',
                'phone' => '13800138000',
            ],
        ]);

        $this->assertSame('doctor01', $redacted['loginName']);
        $this->assertSame('***', $redacted['password']);
        $this->assertSame('***', $redacted['profile']['refreshToken']);
        // 手机号不是「密钥类」字段，是否脱敏由展示层决定，这里不动
        $this->assertSame('13800138000', $redacted['profile']['phone']);
    }

    public function test_凭据对象整体剔除(): void
    {
        $redacted = SensitiveData::redact([
            'credentials' => ['appKey' => 'k', 'appSecret' => 's'],
        ]);

        $this->assertSame('***', $redacted['credentials']);
    }

    public function test_驼峰与下划线都能识别(): void
    {
        $this->assertTrue(SensitiveData::isSensitive('access_token'));
        $this->assertTrue(SensitiveData::isSensitive('accessToken'));
        $this->assertTrue(SensitiveData::isSensitive('ID_CARD'));
        $this->assertFalse(SensitiveData::isSensitive('patientName'));
    }
}
