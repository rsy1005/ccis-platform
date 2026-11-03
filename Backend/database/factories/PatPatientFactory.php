<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\PatPatient>
 */
class PatPatientFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'patient_no' => 'P'.fake()->unique()->numerify('########'),
            'name' => fake()->name(),
        ];
    }
}
