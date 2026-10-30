<?php

namespace Tests\Unit\Models;

use App\Models\Model;
use Tests\TestCase;

/**
 * 模型序列化即接口形状：键名小驼峰、ID 字符串、时间本地格式。
 */
class ApiSerializesTest extends TestCase
{
    public function test_模型输出符合接口字段约定(): void
    {
        $model = $this->demoModel();

        $array = $model->toArray();

        $this->assertSame('12', $array['id']);
        $this->assertSame('张三', $array['patientName']);
        $this->assertSame('7', $array['orgId']);
        $this->assertTrue($array['isActive']);
        $this->assertSame('2026-10-30 09:00:00', $array['createdAt']);
    }

    public function test_不再输出下划线键名(): void
    {
        $array = $this->demoModel()->toArray();

        $this->assertArrayNotHasKey('patient_name', $array);
        $this->assertArrayNotHasKey('created_at', $array);
    }

    private function demoModel(): Model
    {
        $model = new class extends Model
        {
            protected $table = 'demo';

            protected $casts = [
                'created_at' => 'datetime',
                'is_active' => 'boolean',
            ];
        };

        $model->setRawAttributes([
            'id' => 12,
            'patient_name' => '张三',
            'org_id' => 7,
            'is_active' => 1,
            'created_at' => '2026-10-30 09:00:00',
        ]);

        return $model;
    }
}
