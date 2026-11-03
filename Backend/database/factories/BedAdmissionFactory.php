<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\BedAdmission>
 */
class BedAdmissionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'admission_no' => 'ZY'.fake()->unique()->numerify('############'),
            'patient_id' => PatPatientFactory::new(),
            'org_id' => OrgOrganizationFactory::new(),
            'dept_id' => OrgDepartmentFactory::new(),
            'bed_no' => fake()->unique()->numerify('ICU-###'),
            'admission_type' => 'INPATIENT',
            'status' => 'ACTIVE',
            'admitted_at' => now(),
            'severity' => 'STABLE',
        ];
    }
}
