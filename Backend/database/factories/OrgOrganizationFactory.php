<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\OrgOrganization>
 */
class OrgOrganizationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'org_code' => 'ORG-'.fake()->unique()->numerify('######'),
            'name' => fake()->company().'医院',
            'type' => 'HOSPITAL',
            'level' => 'COUNTY',
        ];
    }
}
