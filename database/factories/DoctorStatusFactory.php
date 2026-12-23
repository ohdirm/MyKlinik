<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Doctor;
use App\Models\DoctorStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DoctorStatus>
 */
class DoctorStatusFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'doctor_id' => Doctor::factory(),
            'current_status' => 'AVAILABLE',
            'current_queue_number' => null,
            'updated_at' => now(config('app.timezone')),
        ];
    }

    public function available(): static
    {
        return $this->state(fn (array $attributes): array => [
            'current_status' => 'AVAILABLE',
            'current_queue_number' => null,
        ]);
    }

    public function inExamination(int $queueNumber = 1): static
    {
        return $this->state(fn (array $attributes): array => [
            'current_status' => 'IN_EXAMINATION',
            'current_queue_number' => $queueNumber,
        ]);
    }

    public function unavailable(): static
    {
        return $this->state(fn (array $attributes): array => [
            'current_status' => 'UNAVAILABLE',
            'current_queue_number' => 0,
        ]);
    }

    public function nextAvailable(): static
    {
        return $this->state(fn (array $attributes): array => [
            'current_status' => 'NEXT_AVAILABLE',
            'current_queue_number' => null,
        ]);
    }
}
