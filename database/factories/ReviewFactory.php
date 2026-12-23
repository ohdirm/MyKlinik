<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Booking;
use App\Models\Doctor;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Review>
 */
class ReviewFactory extends Factory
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
            'doctor_id' => Doctor::factory(),
            'booking_id' => null,
            'type' => 'doctor',
            'rating' => 5,
            'comment' => 'Pelayanan dokter dan staf klinik sangat baik, cepat, dan ramah.',
            'status' => 'pending',
            'is_flagged' => false,
            'moderation_note' => null,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'published',
        ]);
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'pending',
        ]);
    }

    public function hidden(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'hidden',
        ]);
    }

    public function flagged(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_flagged' => true,
        ]);
    }

    public function forClinic(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => 'clinic',
            'doctor_id' => null,
        ]);
    }

    public function forBooking(Booking $booking): static
    {
        return $this->state(fn (array $attributes): array => [
            'user_id' => $booking->user_id,
            'doctor_id' => $booking->doctor_id,
            'booking_id' => $booking->id,
        ]);
    }
}
