<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 院内早期预警演示数据：20 条预警，覆盖 4 状态 × 多科室 × 3 档严重程度
        $this->call(WarningDemoSeeder::class);
    }
}
