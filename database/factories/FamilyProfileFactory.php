<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\FamilyProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FamilyProfile>
 */
class FamilyProfileFactory extends Factory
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
            'full_name' => fake()->name(),
            'relationship' => fake()->randomElement(['Ayah', 'Ibu', 'Anak', 'Saudara', 'Suami/Istri', 'Lainnya']),
            'nik' => fake()->numerify('################'),
            'birth_date' => fake()->date('Y-m-d', '-10 years'),
            'gender' => fake()->randomElement(['L', 'P']),
            'phone_number' => '+628'.fake()->numerify('#########'),
        ];
    }
}
