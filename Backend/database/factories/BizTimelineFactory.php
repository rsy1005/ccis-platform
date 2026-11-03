<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\BizTimeline>
 */
class BizTimelineFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'owner_type' => 'WARNING',
            'owner_id' => 1,
            'action' => 'ACKNOWLEDGE',
            'from_status' => 'PENDING',
            'to_status' => 'PROCESSING',
            'operator_name' => '李四',
            'content' => '已确认，通知值班医生',
            'occurred_at' => now(),
            'created_at' => now(),
        ];
    }
}
