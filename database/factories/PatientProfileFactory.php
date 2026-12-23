<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\PatientProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PatientProfile>
 */
class PatientProfileFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'nik' => fake()->numerify('################'),
            'full_name' => fake()->name(),
            'birth_date' => fake()->date('Y-m-d', '-25 years'),
            'gender' => fake()->randomElement(['L', 'P']),
            'phone_number' => '+628'.fake()->numerify('#########'),
            'address' => fake()->streetAddress(),
            'province' => 'DKI JAKARTA',
            'district' => 'KOTA ADM. JAKARTA SELATAN',
            'sub_district' => 'KEBAYORAN BARU',
            'village' => 'SENAYAN',
            'profile_photo' => null,
        ];
    }

    public function incomplete(): static
    {
        return $this->state(fn (array $attributes): array => [
            'address' => null,
            'province' => null,
            'district' => null,
            'sub_district' => null,
            'village' => null,
        ]);
    }
}
