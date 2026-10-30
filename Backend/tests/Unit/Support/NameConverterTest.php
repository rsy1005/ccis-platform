<?php

namespace Tests\Unit\Support;

use App\Support\Serialization\NameConverter;
use PHPUnit\Framework\TestCase;

class NameConverterTest extends TestCase
{
    public function test_下划线转小驼峰(): void
    {
        $this->assertSame('patientName', NameConverter::camel('patient_name'));
        $this->assertSame('id', NameConverter::camel('id'));
    }

    public function test_小驼峰转下划线(): void
    {
        $this->assertSame('patient_id', NameConverter::snake('patientId'));
    }

    public function test_只转顶层键名而不动业务报文内部(): void
    {
        $converted = NameConverter::camelizeKeys([
            'patient_name' => '张三',
            'payload' => ['blood_pressure' => 120],
        ]);

        $this->assertSame('张三', $converted['patientName']);
        // 外部原始报文的键必须原样保留
        $this->assertSame(['blood_pressure' => 120], $converted['payload']);
    }

    public function test_递归转换入参时列表元素也处理(): void
    {
        $converted = NameConverter::snakeizeRecursive([
            'patientName' => '张三',
            'vitalSigns' => [
                ['heartRate' => 88],
                ['heartRate' => 92],
            ],
        ]);

        $this->assertSame('张三', $converted['patient_name']);
        $this->assertSame([['heart_rate' => 88], ['heart_rate' => 92]], $converted['vital_signs']);
    }
}
