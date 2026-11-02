<?php

namespace Database\Factories;

use App\Enums\DeviceType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\DevDevice>
 */
class DevDeviceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'device_code' => 'DEV-'.fake()->unique()->numerify('########'),
            'name' => '设备'.fake()->unique()->numerify('####'),
            'device_type' => fake()->randomElement(DeviceType::values()),
            'model' => 'M-'.fake()->numerify('###'),
        ];
    }

    /**
     * 摄像头：带视频流地址。
     *
     * @return $this
     */
    public function camera(): static
    {
        return $this->state(fn (array $attributes) => [
            'device_type' => DeviceType::CAMERA->value,
            'stream_url' => 'https://stream.example.com/'.fake()->uuid().'?sign='.fake()->sha1(),
            'stream_expire_at' => now()->addMinutes(10),
        ]);
    }
}
