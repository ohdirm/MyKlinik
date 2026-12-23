<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Booking;
use App\Models\Doctor;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'booking_code' => 'MK-'.strtoupper(fake()->unique()->bothify('??####')),
            'patient_name' => fake()->name(),
            'nik' => fake()->numerify('################'),
            'phone' => '+628'.fake()->numerify('#########'),
            'birth_date' => fake()->date('Y-m-d', '-20 years'),
            'gender' => fake()->randomElement(['L', 'P']),
            'address' => fake()->streetAddress(),
            'province' => 'DKI JAKARTA',
            'district' => 'KOTA ADM. JAKARTA SELATAN',
            'sub_district' => 'KEBAYORAN BARU',
            'village' => 'SENAYAN',
            'complaint' => 'Keluhan demam dan batuk ringan.',
            'doctor_id' => Doctor::factory(),
            'schedule_id' => Schedule::factory(),
            'exam_date' => now(config('app.timezone'))->toDateString(),
            'queue_number' => 1,
            'status' => 'PENDING',
            'booking_source' => 'ONLINE',
            'rejection_reason' => null,
            'user_id' => User::factory(),
            'profile_type' => 'self',
            'family_profile_id' => null,
        ];
    }

    public function forSchedule(Schedule $schedule): static
    {
        return $this->state(fn (array $attributes): array => [
            'doctor_id' => $schedule->doctor_id,
            'schedule_id' => $schedule->id,
        ]);
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'PENDING',
        ]);
    }

    public function confirmed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'CONFIRMED',
        ]);
    }

    public function examining(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'EXAMINING',
        ]);
    }

    public function done(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'DONE',
        ]);
    }

    public function rejected(string $reason = 'Jadwal dokter berubah karena keperluan mendadak.'): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'REJECTED',
            'rejection_reason' => $reason,
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'CANCELLED',
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'EXPIRED',
        ]);
    }

    public function walkIn(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'CONFIRMED',
            'booking_source' => 'WALK_IN',
            'user_id' => null,
        ]);
    }
}
