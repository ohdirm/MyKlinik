<?php

declare(strict_types=1);

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Doctor;
use App\Models\DoctorStatus;
use App\Models\Schedule;
use App\Models\User;
use App\Notifications\BookingStatusNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\Notification;

afterEach(function (): void {
    Carbon::setTestNow();
});

test('bookings:expire expires past pending confirmed and examining bookings in Asia/Jakarta timezone and notifies patients', function (): void {
    Notification::fake();

    // 2026-12-24 00:15 WIB (still 2026-12-23 17:15 UTC)
    Carbon::setTestNow(Carbon::create(2026, 12, 24, 0, 15, 0, 'Asia/Jakarta'));

    $schedule = Schedule::factory()->create();

    $patientPending = User::factory()->patient()->create();
    $patientConfirmed = User::factory()->patient()->create();
    $patientExamining = User::factory()->patient()->create();
    $patientDone = User::factory()->patient()->create();
    $patientToday = User::factory()->patient()->create();

    $pastPending = Booking::factory()->forSchedule($schedule)->pending()->create([
        'user_id' => $patientPending->id,
        'exam_date' => '2026-12-23',
        'queue_number' => 1,
    ]);
    $pastConfirmed = Booking::factory()->forSchedule($schedule)->confirmed()->create([
        'user_id' => $patientConfirmed->id,
        'exam_date' => '2026-12-23',
        'queue_number' => 2,
    ]);
    $pastExamining = Booking::factory()->forSchedule($schedule)->examining()->create([
        'user_id' => $patientExamining->id,
        'exam_date' => '2026-12-23',
        'queue_number' => 3,
    ]);
    $pastDone = Booking::factory()->forSchedule($schedule)->done()->create([
        'user_id' => $patientDone->id,
        'exam_date' => '2026-12-23',
        'queue_number' => 4,
    ]);
    $todayPending = Booking::factory()->forSchedule($schedule)->pending()->create([
        'user_id' => $patientToday->id,
        'exam_date' => '2026-12-24',
        'queue_number' => 1,
    ]);

    $this->artisan('bookings:expire')
        ->expectsOutput('Successfully expired 3 bookings.')
        ->assertSuccessful();

    expect($pastPending->fresh()->status)->toBe('EXPIRED')
        ->and($pastConfirmed->fresh()->status)->toBe('EXPIRED')
        ->and($pastExamining->fresh()->status)->toBe('EXPIRED')
        ->and($pastDone->fresh()->status)->toBe('DONE')
        ->and($todayPending->fresh()->status)->toBe('PENDING');

    Notification::assertSentTo($patientPending, BookingStatusNotification::class, fn (BookingStatusNotification $n): bool => $n->type === 'expired');
    Notification::assertSentTo($patientConfirmed, BookingStatusNotification::class, fn (BookingStatusNotification $n): bool => $n->type === 'expired');
    Notification::assertSentTo($patientExamining, BookingStatusNotification::class, fn (BookingStatusNotification $n): bool => $n->type === 'expired');
    Notification::assertNotSentTo($patientDone, BookingStatusNotification::class);
    Notification::assertNotSentTo($patientToday, BookingStatusNotification::class);
});

test('bookings:expire cleanly expires past walk-in bookings without associated user', function (): void {
    Carbon::setTestNow(Carbon::create(2026, 12, 24, 8, 0, 0, 'Asia/Jakarta'));

    $schedule = Schedule::factory()->create();
    $walkIn = Booking::factory()->forSchedule($schedule)->walkIn()->create([
        'exam_date' => '2026-12-22',
        'queue_number' => 1,
    ]);

    $this->artisan('bookings:expire')
        ->expectsOutput('Successfully expired 1 bookings.')
        ->assertSuccessful();

    expect($walkIn->fresh()->status)->toBe('EXPIRED');
});

test('clinic:reset sets all doctor statuses to UNAVAILABLE and cancels only today pending and confirmed bookings', function (): void {
    Carbon::setTestNow(Carbon::create(2026, 12, 24, 18, 0, 0, 'Asia/Jakarta'));

    $doctorA = Doctor::factory()->create();
    $doctorB = Doctor::factory()->create();

    $statusA = DoctorStatus::factory()->available()->create(['doctor_id' => $doctorA->id]);
    $statusB = DoctorStatus::factory()->inExamination(5)->create(['doctor_id' => $doctorB->id]);

    $schedule = Schedule::factory()->create(['doctor_id' => $doctorA->id]);

    $todayPending = Booking::factory()->forSchedule($schedule)->pending()->create([
        'exam_date' => '2026-12-24',
        'queue_number' => 1,
    ]);
    $todayConfirmed = Booking::factory()->forSchedule($schedule)->confirmed()->create([
        'exam_date' => '2026-12-24',
        'queue_number' => 2,
    ]);
    $todayDone = Booking::factory()->forSchedule($schedule)->done()->create([
        'exam_date' => '2026-12-24',
        'queue_number' => 3,
    ]);
    $tomorrowPending = Booking::factory()->forSchedule($schedule)->pending()->create([
        'exam_date' => '2026-12-25',
        'queue_number' => 1,
    ]);

    $this->artisan('clinic:reset')
        ->expectsOutput('Daily reset completed successfully.')
        ->assertSuccessful();

    $statusA->refresh();
    $statusB->refresh();

    expect($statusA->current_status)->toBe('UNAVAILABLE')
        ->and($statusA->current_queue_number)->toBe(0)
        ->and($statusB->current_status)->toBe('UNAVAILABLE')
        ->and($statusB->current_queue_number)->toBe(0)
        ->and($todayPending->fresh()->status)->toBe('CANCELLED')
        ->and($todayConfirmed->fresh()->status)->toBe('CANCELLED')
        ->and($todayDone->fresh()->status)->toBe('DONE')
        ->and($tomorrowPending->fresh()->status)->toBe('PENDING')
        ->and(ActivityLog::where('action', 'Reset Otomatis')->whereNull('user_id')->exists())->toBeTrue();

    // Super admin activity logs page must render automated system logs without error
    $superAdmin = User::factory()->superAdmin()->create();
    $this->actingAs($superAdmin)
        ->get(route('admin.activity-logs.index'))
        ->assertOk()
        ->assertSee('Reset Otomatis')
        ->assertSee('Sistem');
});

test('super admin reset-daily endpoint triggers clinic:reset end to end', function (): void {
    Carbon::setTestNow(Carbon::create(2026, 12, 24, 17, 30, 0, 'Asia/Jakarta'));

    $superAdmin = User::factory()->superAdmin()->create();
    $doctor = Doctor::factory()->create();
    $status = DoctorStatus::factory()->inExamination(2)->create(['doctor_id' => $doctor->id]);
    $schedule = Schedule::factory()->create(['doctor_id' => $doctor->id]);

    $todayBooking = Booking::factory()->forSchedule($schedule)->confirmed()->create([
        'exam_date' => '2026-12-24',
        'queue_number' => 2,
    ]);

    $this->actingAs($superAdmin)
        ->postJson(route('admin.reset-daily'))
        ->assertOk()
        ->assertJson(['success' => true]);

    expect($status->fresh()->current_status)->toBe('UNAVAILABLE')
        ->and($status->fresh()->current_queue_number)->toBe(0)
        ->and($todayBooking->fresh()->status)->toBe('CANCELLED');
});
