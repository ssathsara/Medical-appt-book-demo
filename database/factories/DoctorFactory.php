<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class DoctorFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Dr. '.$this->faker->lastName(),
            'specialty' => $this->faker->randomElement([
                'General Practice', 'Pediatrics', 'Dermatology', 'Cardiology',
            ]),
            'slot_minutes' => 30,
            'works_from' => '09:00:00',
            'works_until' => '17:00:00',
        ];
    }
}
