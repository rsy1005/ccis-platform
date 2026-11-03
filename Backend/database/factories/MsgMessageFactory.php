<?php

namespace Database\Factories;

use App\Enums\MessageCategory;
use App\Enums\MessageLevel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\MsgMessage>
 */
class MsgMessageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'receiver_id' => UserFactory::new(),
            'category' => MessageCategory::WARNING->value,
            'level' => MessageLevel::II->value,
            'title' => '血钾危急值预警',
            'description' => '急诊科 03 床患者张三触发血钾危急值预警',
            'biz_type' => 'WARNING',
            'biz_id' => fake()->numberBetween(1, 1000),
            'target_path' => '/warning/detail/1',
            'target_query' => ['id' => '1'],
            'read_at' => null,
            'created_at' => now(),
        ];
    }

    /**
     * 已读消息。
     *
     * @return $this
     */
    public function read(): static
    {
        return $this->state(fn (array $attributes) => [
            'read_at' => now(),
        ]);
    }

    /**
     * 指定接收人。
     *
     * @return $this
     */
    public function receiver(int $userId): static
    {
        return $this->state(fn (array $attributes) => [
            'receiver_id' => $userId,
        ]);
    }
}
