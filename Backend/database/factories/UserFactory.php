<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    /**
     * 对应 sys_user：口令列为 password_hash，默认账号可用（status=ENABLED）。
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'login_name' => fake()->unique()->userName(),
            'password_hash' => '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', // password
            'name' => fake()->name(),
            'phone' => fake()->numerify('1##########'),
            'email' => fake()->unique()->safeEmail(),
            'status' => 'ENABLED',
        ];
    }

    /**
     * 停用账号（触发 account.enabled 闸门）。
     *
     * @return $this
     */
    public function disabled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'DISABLED',
        ]);
    }
}
