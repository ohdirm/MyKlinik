<?php

declare(strict_types=1);

use App\Mail\BookingSubmitted;
use App\Models\Booking;
use App\Models\Doctor;
use App\Models\FamilyProfile;
use App\Models\PatientProfile;
use App\Models\Schedule;
use App\Models\User;
use App\Notifications\BookingStatusNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;

afterEach(function (): void {
    Carbon::setTestNow();
});

/**
 * Build a valid online booking payload for a given schedule and date.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function makeOnlineBookingPayload(Schedule $schedule, string $examDate, array $overrides = []): array
{
    return array_merge([
        'profile_type' => 'self',
        'family_profile_id' => null,
        'patient_name' => 'Budi Santoso',
        'nik' => '3174011205900001',
        'phone' => '+6281234567890',
        'birth_date' => '1990-05-12',
        'gender' => 'L',
        'doctor_id' => $schedule->doctor_id,
        'schedule_id' => $schedule->id,
        'exam_date' => $examDate,
        'address' => 'Jl. Sudirman No. 10',
        'province' => 'DKI JAKARTA',
        'district' => 'KOTA ADM. JAKARTA SELATAN',
        'sub_district' => 'KEBAYORAN BARU',
        'village' => 'SENAYAN',
        'complaint' => 'Demam dan batuk sejak kemarin.',
    ], $overrides);
}

test('patient with missing or incomplete profile is redirected away from booking page', function (): void {
    $patientWithoutProfile = User::factory()->patient()->create();

    $this->actingAs($patientWithoutProfile)
        ->get(route('booking.index'))
        ->assertRedirect(route('profile.index'))
        ->assertSessionHas('warning');

    $patientIncompleteProfile = User::factory()->patient()->create();
    PatientProfile::factory()->incomplete()->create([
        'user_id' => $patientIncompleteProfile->id,
    ]);

    $this->actingAs($patientIncompleteProfile)
        ->get(route('booking.index'))
        ->assertRedirect(route('profile.index'))
        ->assertSessionHas('warning');

    $patientCompleteProfile = User::factory()->patient()->create();
    PatientProfile::factory()->create([
        'user_id' => $patientCompleteProfile->id,
    ]);

    $this->actingAs($patientCompleteProfile)
        ->get(route('booking.index'))
        ->assertOk();
});

test('prevents duplicate active booking for the same nik doctor and exam date', function (): void {
    Mail::fake();
    Notification::fake();

    $patient = User::factory()->patient()->create();
    PatientProfile::factory()->create(['user_id' => $patient->id]);

    $today = now(config('app.timezone'));
    $schedule = Schedule::factory()->forDay($today->dayOfWeek)->withMaxPatients(5)->create();

    Booking::factory()
        ->forSchedule($schedule)
        ->pending()
        ->create([
            'user_id' => $patient->id,
            'nik' => '3174011205900001',
            'exam_date' => $today->toDateString(),
            'queue_number' => 1,
        ]);

    $this->actingAs($patient)
        ->post(route('booking.store'), makeOnlineBookingPayload($schedule, $today->toDateString(), [
            'nik' => '3174011205900001',
        ]))
        ->assertSessionHasErrors('nik');

    expect(Booking::where('nik', '3174011205900001')->count())->toBe(1);
});

test('allows rebooking for the same nik doctor and exam date when prior booking is inactive', function (): void {
    Mail::fake();
    Notification::fake();

    $patient = User::factory()->patient()->create();
    PatientProfile::factory()->create(['user_id' => $patient->id]);

    $today = now(config('app.timezone'));
    $schedule = Schedule::factory()->forDay($today->dayOfWeek)->withMaxPatients(5)->create();

    Booking::factory()
        ->forSchedule($schedule)
        ->cancelled()
        ->create([
            'user_id' => $patient->id,
            'nik' => '3174011205900099',
            'exam_date' => $today->toDateString(),
            'queue_number' => 1,
        ]);

    $this->actingAs($patient)
        ->post(route('booking.store'), makeOnlineBookingPayload($schedule, $today->toDateString(), [
            'nik' => '3174011205900099',
        ]))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('booking');

    expect(Booking::where('nik', '3174011205900099')->where('status', 'PENDING')->count())->toBe(1);
});

test('max_patients quota counts pending confirmed examining and done across backend and api', function (): void {
    Mail::fake();
    Notification::fake();

    $patient = User::factory()->patient()->create();
    PatientProfile::factory()->create(['user_id' => $patient->id]);
    $admin = User::factory()->admin()->create();

    $today = now(config('app.timezone'));
    $examDate = $today->toDateString();
    $schedule = Schedule::factory()->forDay($today->dayOfWeek)->withMaxPatients(4)->create();

    $statuses = ['PENDING', 'CONFIRMED', 'EXAMINING', 'DONE'];
    foreach ($statuses as $index => $status) {
        Booking::factory()
            ->forSchedule($schedule)
            ->create([
                'exam_date' => $examDate,
                'queue_number' => $index + 1,
                'status' => $status,
            ]);
    }

    // API endpoints must reflect 0 remaining capacity
    $this->getJson("/api/schedules/{$schedule->doctor_id}?date={$examDate}")
        ->assertOk()
        ->assertJsonFragment([
            'id' => $schedule->id,
            'max_patients' => 4,
            'remaining_capacity' => 0,
        ]);

    $this->getJson("/api/doctor-capacities?date={$examDate}")
        ->assertOk()
        ->assertJsonFragment([
            'doctor_id' => $schedule->doctor_id,
            'total_remaining' => 0,
            'has_schedule' => true,
        ]);

    // Online booking rejected because quota is full
    $this->actingAs($patient)
        ->post(route('booking.store'), makeOnlineBookingPayload($schedule, $examDate, [
            'nik' => '3174011205900055',
        ]))
        ->assertSessionHasErrors('schedule_id');

    // Walk-in booking also rejected with 422 because quota is full
    $this->actingAs($admin)
        ->postJson(route('admin.bookings.store'), makeOnlineBookingPayload($schedule, $examDate, [
            'nik' => '3174011205900066',
        ]))
        ->assertStatus(422)
        ->assertJson(['success' => false]);

    expect(Booking::where('schedule_id', $schedule->id)->count())->toBe(4);
});

test('cancelled rejected and expired bookings free up schedule quota slots', function (): void {
    Mail::fake();
    Notification::fake();

    $patient = User::factory()->patient()->create();
    PatientProfile::factory()->create(['user_id' => $patient->id]);

    $today = now(config('app.timezone'));
    $examDate = $today->toDateString();
    $schedule = Schedule::factory()->forDay($today->dayOfWeek)->withMaxPatients(1)->create();

    Booking::factory()->forSchedule($schedule)->cancelled()->create([
        'exam_date' => $examDate,
        'queue_number' => 1,
    ]);
    Booking::factory()->forSchedule($schedule)->rejected()->create([
        'exam_date' => $examDate,
        'queue_number' => 2,
    ]);
    Booking::factory()->forSchedule($schedule)->expired()->create([
        'exam_date' => $examDate,
        'queue_number' => 3,
    ]);

    $this->getJson("/api/schedules/{$schedule->doctor_id}?date={$examDate}")
        ->assertOk()
        ->assertJsonFragment([
            'id' => $schedule->id,
            'remaining_capacity' => 1,
        ]);

    $this->getJson("/api/doctor-capacities?date={$examDate}")
        ->assertOk()
        ->assertJsonFragment([
            'doctor_id' => $schedule->doctor_id,
            'total_remaining' => 1,
        ]);

    $this->actingAs($patient)
        ->post(route('booking.store'), makeOnlineBookingPayload($schedule, $examDate, [
            'nik' => '3174011205900077',
        ]))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('booking');

    expect(Booking::where('schedule_id', $schedule->id)->countsTowardQuota()->count())->toBe(1);
});

test('online booking rejects exam dates outside today through H+14 window and accepts boundaries', function (): void {
    Mail::fake();
    Notification::fake();

    Carbon::setTestNow(Carbon::create(2026, 12, 24, 9, 0, 0, 'Asia/Jakarta'));

    $patient = User::factory()->patient()->create();
    PatientProfile::factory()->create(['user_id' => $patient->id]);

    $schedule = Schedule::factory()->withMaxPatients(10)->create();

    // Reject yesterday
    $this->actingAs($patient)
        ->post(route('booking.store'), makeOnlineBookingPayload($schedule, '2026-12-23'))
        ->assertSessionHasErrors('exam_date');

    // Reject H+15
    $this->actingAs($patient)
        ->post(route('booking.store'), makeOnlineBookingPayload($schedule, '2027-01-08'))
        ->assertSessionHasErrors('exam_date');

    // Accept today (H+0)
    $this->actingAs($patient)
        ->post(route('booking.store'), makeOnlineBookingPayload($schedule, '2026-12-24', [
            'nik' => '3174011205900101',
        ]))
        ->assertSessionHasNoErrors();

    // Accept H+14
    $this->actingAs($patient)
        ->post(route('booking.store'), makeOnlineBookingPayload($schedule, '2027-01-07', [
            'nik' => '3174011205900102',
        ]))
        ->assertSessionHasNoErrors();

    expect(Booking::count())->toBe(2);
});

test('generates unique MK-XXXXXX booking codes and sequential queue numbers per doctor and exam date', function (): void {
    Mail::fake();
    Notification::fake();

    Carbon::setTestNow(Carbon::create(2026, 12, 24, 9, 0, 0, 'Asia/Jakarta'));

    $patient = User::factory()->patient()->create();
    PatientProfile::factory()->create(['user_id' => $patient->id]);

    $doctorA = Doctor::factory()->create();
    $scheduleA = Schedule::factory()->create(['doctor_id' => $doctorA->id, 'max_patients' => 10]);

    $doctorB = Doctor::factory()->create();
    $scheduleB = Schedule::factory()->create(['doctor_id' => $doctorB->id, 'max_patients' => 10]);

    $family = FamilyProfile::factory()->create(['user_id' => $patient->id]);

    // 3 bookings for Doctor A on 2026-12-24
    foreach (['3174011205900201', '3174011205900202', '3174011205900203'] as $idx => $nik) {
        $extra = $idx === 2
            ? ['profile_type' => 'family', 'family_profile_id' => $family->id, 'nik' => $nik]
            : ['nik' => $nik];

        $this->actingAs($patient)
            ->post(route('booking.store'), makeOnlineBookingPayload($scheduleA, '2026-12-24', $extra))
            ->assertSessionHasNoErrors();
    }

    // 1 booking for Doctor A on 2026-12-25 (resets queue to 1)
    $this->actingAs($patient)
        ->post(route('booking.store'), makeOnlineBookingPayload($scheduleA, '2026-12-25', [
            'nik' => '3174011205900204',
        ]))
        ->assertSessionHasNoErrors();

    // 1 booking for Doctor B on 2026-12-24 (separate doctor resets queue to 1)
    $this->actingAs($patient)
        ->post(route('booking.store'), makeOnlineBookingPayload($scheduleB, '2026-12-24', [
            'nik' => '3174011205900205',
        ]))
        ->assertSessionHasNoErrors();

    $doctorATodayBookings = Booking::where('doctor_id', $doctorA->id)
        ->whereDate('exam_date', '2026-12-24')
        ->orderBy('queue_number')
        ->get();

    expect($doctorATodayBookings->pluck('queue_number')->all())->toBe([1, 2, 3])
        ->and($doctorATodayBookings->last()->profile_type)->toBe('family')
        ->and($doctorATodayBookings->last()->family_profile_id)->toBe($family->id);

    $allBookings = Booking::all();
    expect($allBookings)->toHaveCount(5)
        ->and($allBookings->pluck('booking_code')->unique())->toHaveCount(5);

    foreach ($allBookings as $booking) {
        expect($booking->booking_code)->toMatch('/^MK-[A-Z0-9]{6}$/');
    }

    $doctorATomorrow = Booking::where('doctor_id', $doctorA->id)->whereDate('exam_date', '2026-12-25')->first();
    $doctorBToday = Booking::where('doctor_id', $doctorB->id)->whereDate('exam_date', '2026-12-24')->first();

    expect($doctorATomorrow->queue_number)->toBe(1)
        ->and($doctorBToday->queue_number)->toBe(1);

    Mail::assertQueued(BookingSubmitted::class, 5);
    Notification::assertSentToTimes($patient, BookingStatusNotification::class, 5);
});
