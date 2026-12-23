<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Doctor;
use App\Models\Schedule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Schedule>
 */
class ScheduleFactory extends Factory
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
            'day_of_week' => now(config('app.timezone'))->dayOfWeek,
            'start_time' => '08:00:00',
            'end_time' => '12:00:00',
            'max_patients' => 10,
        ];
    }

    public function forDay(int $dayOfWeek): static
    {
        return $this->state(fn (array $attributes): array => [
            'day_of_week' => $dayOfWeek,
        ]);
    }

    public function withMaxPatients(int $maxPatients): static
    {
        return $this->state(fn (array $attributes): array => [
            'max_patients' => $maxPatients,
        ]);
    }
}
