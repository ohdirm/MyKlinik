<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Specialization;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Specialization>
 */
class SpecializationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $suffix = strtoupper(fake()->unique()->lexify('??????'));

        return [
            'value' => 'SPESIALIS_'.$suffix,
            'label' => 'Spesialis '.ucfirst(strtolower($suffix)),
            'is_default' => false,
            'keywords' => [fake()->word(), fake()->word()],
        ];
    }

    public function asDefault(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_default' => true,
        ]);
    }
}
