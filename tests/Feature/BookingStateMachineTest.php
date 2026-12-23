<?php

declare(strict_types=1);

use App\Mail\BookingConfirmed;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Doctor;
use App\Models\DoctorStatus;
use App\Models\Schedule;
use App\Models\User;
use App\Notifications\BookingStatusNotification;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;

test('admin executes full lifecycle pending to confirmed to examining to done with logs notifications and doctor status sync', function (): void {
    Mail::fake();

    $admin = User::factory()->admin()->create();
    $patient = User::factory()->patient()->create(['email' => 'pasien.siklus@example.com']);
    $doctor = Doctor::factory()->create();
    DoctorStatus::factory()->available()->create(['doctor_id' => $doctor->id]);
    $schedule = Schedule::factory()->create(['doctor_id' => $doctor->id]);

    $booking = Booking::factory()
        ->forSchedule($schedule)
        ->pending()
        ->create([
            'user_id' => $patient->id,
            'queue_number' => 4,
        ]);

    // 1. PENDING -> CONFIRMED
    $this->actingAs($admin)
        ->patchJson(route('admin.bookings.confirm', $booking->id))
        ->assertOk()
        ->assertJson([
            'success' => true,
            'email_sent' => true,
        ]);

    expect($booking->fresh()->status)->toBe('CONFIRMED');
    Mail::assertQueued(BookingConfirmed::class, function (BookingConfirmed $mail) use ($patient): bool {
        return $mail->hasTo($patient->email);
    });

    // 2. CONFIRMED -> EXAMINING
    $this->actingAs($admin)
        ->patchJson(route('admin.bookings.examine', $booking->id))
        ->assertOk()
        ->assertJson(['success' => true]);

    $statusDuringExam = DoctorStatus::where('doctor_id', $doctor->id)->first();
    expect($booking->fresh()->status)->toBe('EXAMINING')
        ->and($statusDuringExam->current_status)->toBe('IN_EXAMINATION')
        ->and($statusDuringExam->current_queue_number)->toBe(4);

    // 3. EXAMINING -> DONE
    $this->actingAs($admin)
        ->patchJson(route('admin.bookings.done', $booking->id))
        ->assertOk()
        ->assertJson(['success' => true]);

    $statusAfterDone = DoctorStatus::where('doctor_id', $doctor->id)->first();
    expect($booking->fresh()->status)->toBe('DONE')
        ->and($statusAfterDone->current_status)->toBe('AVAILABLE')
        ->and($statusAfterDone->current_queue_number)->toBeNull();

    // Verify activity logs for all three transitions
    $actions = ActivityLog::where('user_id', $admin->id)->pluck('action')->all();
    expect($actions)->toContain('Konfirmasi Booking')
        ->toContain('Mulai Periksa')
        ->toContain('Selesai Periksa');

    // Verify real database notifications were persisted for the patient
    $notificationTypes = $patient->notifications()
        ->get()
        ->map(fn ($notification): ?string => $notification->data['type'] ?? null)
        ->all();

    expect($notificationTypes)->toHaveCount(3)
        ->toContain('confirmed')
        ->toContain('examining')
        ->toContain('done');
});

test('prevents two patients from being examined simultaneously by the same doctor', function (): void {
    Notification::fake();

    $admin = User::factory()->admin()->create();
    $doctorA = Doctor::factory()->create();
    $doctorB = Doctor::factory()->create();

    DoctorStatus::factory()->inExamination(1)->create(['doctor_id' => $doctorA->id]);
    DoctorStatus::factory()->available()->create(['doctor_id' => $doctorB->id]);

    $scheduleA = Schedule::factory()->create(['doctor_id' => $doctorA->id]);
    $scheduleB = Schedule::factory()->create(['doctor_id' => $doctorB->id]);

    Booking::factory()->forSchedule($scheduleA)->examining()->create(['queue_number' => 1]);
    $secondBookingSameDoctor = Booking::factory()->forSchedule($scheduleA)->confirmed()->create(['queue_number' => 2]);
    $bookingOtherDoctor = Booking::factory()->forSchedule($scheduleB)->confirmed()->create(['queue_number' => 1]);

    // Same doctor must return 422
    $this->actingAs($admin)
        ->patchJson(route('admin.bookings.examine', $secondBookingSameDoctor->id))
        ->assertStatus(422)
        ->assertJson(['success' => false]);

    expect($secondBookingSameDoctor->fresh()->status)->toBe('CONFIRMED');

    // Different doctor can examine concurrently
    $this->actingAs($admin)
        ->patchJson(route('admin.bookings.examine', $bookingOtherDoctor->id))
        ->assertOk()
        ->assertJson(['success' => true]);

    expect($bookingOtherDoctor->fresh()->status)->toBe('EXAMINING');
});

test('rejecting booking requires rejection reason of at least 10 characters and notifies patient', function (): void {
    Notification::fake();

    $admin = User::factory()->admin()->create();
    $patient = User::factory()->patient()->create();
    $schedule = Schedule::factory()->create();
    $booking = Booking::factory()->forSchedule($schedule)->pending()->create([
        'user_id' => $patient->id,
    ]);

    // Too short (< 10 chars)
    $this->actingAs($admin)
        ->patchJson(route('admin.bookings.reject', $booking->id), [
            'rejection_reason' => 'Penuh',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('rejection_reason');

    expect($booking->fresh()->status)->toBe('PENDING');

    // Valid reason (>= 10 chars)
    $reason = 'Dokter sedang berhalangan mendadak hari ini.';
    $this->actingAs($admin)
        ->patchJson(route('admin.bookings.reject', $booking->id), [
            'rejection_reason' => $reason,
        ])
        ->assertOk()
        ->assertJson(['success' => true]);

    $booking->refresh();
    expect($booking->status)->toBe('REJECTED')
        ->and($booking->rejection_reason)->toBe($reason);

    expect(ActivityLog::where('action', 'Tolak Booking')->exists())->toBeTrue();

    Notification::assertSentTo($patient, BookingStatusNotification::class, function (BookingStatusNotification $notification): bool {
        return $notification->type === 'rejected';
    });
});

test('patient owner can cancel pending and confirmed bookings only', function (): void {
    $patient = User::factory()->patient()->create();
    $schedule = Schedule::factory()->create();

    $pending = Booking::factory()->forSchedule($schedule)->pending()->create(['user_id' => $patient->id]);
    $confirmed = Booking::factory()->forSchedule($schedule)->confirmed()->create(['user_id' => $patient->id]);
    $examining = Booking::factory()->forSchedule($schedule)->examining()->create(['user_id' => $patient->id]);
    $done = Booking::factory()->forSchedule($schedule)->done()->create(['user_id' => $patient->id]);

    $this->actingAs($patient)
        ->delete(route('booking.cancel', $pending))
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->actingAs($patient)
        ->delete(route('booking.cancel', $confirmed))
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->actingAs($patient)
        ->delete(route('booking.cancel', $examining))
        ->assertRedirect()
        ->assertSessionHas('error');

    $this->actingAs($patient)
        ->delete(route('booking.cancel', $done))
        ->assertRedirect()
        ->assertSessionHas('error');

    expect($pending->fresh()->status)->toBe('CANCELLED')
        ->and($confirmed->fresh()->status)->toBe('CANCELLED')
        ->and($examining->fresh()->status)->toBe('EXAMINING')
        ->and($done->fresh()->status)->toBe('DONE')
        ->and(ActivityLog::where('action', 'Pembatalan Booking')->count())->toBe(2);
});

test('patient cannot cancel another patient booking', function (): void {
    $owner = User::factory()->patient()->create();
    $otherPatient = User::factory()->patient()->create();
    $schedule = Schedule::factory()->create();

    $booking = Booking::factory()->forSchedule($schedule)->pending()->create([
        'user_id' => $owner->id,
    ]);

    $this->actingAs($otherPatient)
        ->delete(route('booking.cancel', $booking))
        ->assertForbidden();

    expect($booking->fresh()->status)->toBe('PENDING');
});
