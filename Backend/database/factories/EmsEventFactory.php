<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\EmsEvent>
 */
class EmsEventFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_no' => 'EMS'.fake()->unique()->numerify('############'),
            'status' => 'CLOSED',
            'chief_complaint' => fake()->randomElement(['胸闷气促 2 小时', '腹痛 6 小时', '意识不清 1 小时']),
            'occurred_at' => now(),
            'patient_id' => PatPatientFactory::new(),
            'source' => 'MANUAL',
        ];
    }
}
