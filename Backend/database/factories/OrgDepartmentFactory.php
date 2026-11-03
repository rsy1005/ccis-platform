<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\OrgDepartment>
 */
class OrgDepartmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'org_id' => OrgOrganizationFactory::new(),
            'name' => fake()->randomElement(['重症医学科', '急诊科', '心内科', '呼吸内科']).fake()->unique()->numerify('##'),
            'code' => 'D'.fake()->unique()->numerify('####'),
        ];
    }
}
