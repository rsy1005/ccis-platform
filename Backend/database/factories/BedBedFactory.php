<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\BedBed>
 */
class BedBedFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'bed_no' => fake()->unique()->numerify('ICU-###'),
            'org_id' => OrgOrganizationFactory::new(),
            'dept_id' => OrgDepartmentFactory::new(),
        ];
    }
}
