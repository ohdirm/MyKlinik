<?php

declare(strict_types=1);

use App\Models\Booking;
use App\Models\FamilyProfile;
use App\Models\PatientProfile;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

test('unverified patient is redirected to email verification notice when accessing booking or patient dashboard', function (): void {
    $unverifiedPatient = User::factory()->patient()->unverified()->create();
    PatientProfile::factory()->create(['user_id' => $unverifiedPatient->id]);

    $this->actingAs($unverifiedPatient)
        ->get(route('booking.index'))
        ->assertRedirect(route('verification.notice'));

    $this->actingAs($unverifiedPatient)
        ->get(route('patient.dashboard'))
        ->assertRedirect(route('verification.notice'));
});

test('patient cannot access admin dashboard or pending count api while admin can fetch pending count', function (): void {
    $patient = User::factory()->patient()->create();
    $admin = User::factory()->admin()->create();

    $schedule = Schedule::factory()->create();
    Booking::factory()->forSchedule($schedule)->pending()->create([
        'exam_date' => now(config('app.timezone'))->toDateString(),
        'queue_number' => 1,
    ]);
    Booking::factory()->forSchedule($schedule)->confirmed()->create([
        'exam_date' => now(config('app.timezone'))->toDateString(),
        'queue_number' => 2,
    ]);

    // Patient blocked from /api/pending-count with 403 JSON
    $this->actingAs($patient)
        ->getJson(route('api.pending-count'))
        ->assertForbidden();

    // Patient blocked from /admin/dashboard (redirected to admin login)
    $this->actingAs($patient)
        ->get(route('admin.dashboard'))
        ->assertRedirect(route('admin.login'));

    // Guest blocked from /api/pending-count with 401 JSON
    $this->getJson(route('api.pending-count'))
        ->assertUnauthorized();

    // Admin allowed on /api/pending-count and receives today's PENDING count
    $this->actingAs($admin)
        ->getJson(route('api.pending-count'))
        ->assertOk()
        ->assertJson(['count' => 1]);
});

test('regular admin receives 403 on super admin routes while super admin is allowed', function (): void {
    $regularAdmin = User::factory()->admin()->create();
    $superAdmin = User::factory()->superAdmin()->create();

    // Regular admin forbidden on super-admin routes
    $this->actingAs($regularAdmin)->get(route('admin.staff.index'))->assertForbidden();
    $this->actingAs($regularAdmin)->get(route('admin.staff.create'))->assertForbidden();
    $this->actingAs($regularAdmin)->get(route('admin.activity-logs.index'))->assertForbidden();
    $this->actingAs($regularAdmin)->postJson(route('admin.reset-daily'))->assertForbidden();

    // Regular admin dashboard hides reset modal
    $this->actingAs($regularAdmin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertDontSee('id="reset-modal"', false);

    // Super admin allowed on all super-admin routes
    $this->actingAs($superAdmin)->get(route('admin.staff.index'))->assertOk();
    $this->actingAs($superAdmin)->get(route('admin.activity-logs.index'))->assertOk();
    $this->actingAs($superAdmin)->postJson(route('admin.reset-daily'))->assertOk()->assertJson(['success' => true]);

    // Super admin dashboard renders reset modal
    $this->actingAs($superAdmin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('id="reset-modal"', false);
});

test('walk-in booking with null user_id does not queue or send confirmation email to fake address', function (): void {
    Mail::fake();

    $admin = User::factory()->admin()->create();
    $today = now(config('app.timezone'));
    $schedule = Schedule::factory()->forDay($today->dayOfWeek)->withMaxPatients(10)->create();

    $this->actingAs($admin)
        ->postJson(route('admin.bookings.store'), [
            'patient_name' => 'Pasien Walk-in',
            'nik' => '3174011205908888',
            'phone' => '+6281299998888',
            'birth_date' => '1988-08-08',
            'gender' => 'L',
            'doctor_id' => $schedule->doctor_id,
            'schedule_id' => $schedule->id,
            'exam_date' => $today->toDateString(),
            'address' => 'Jl. Melati No. 5',
            'province' => 'DKI JAKARTA',
            'district' => 'KOTA ADM. JAKARTA SELATAN',
            'sub_district' => 'KEBAYORAN BARU',
            'village' => 'SENAYAN',
            'complaint' => 'Sakit kepala sejak pagi.',
        ])
        ->assertOk()
        ->assertJson(['success' => true]);

    $walkIn = Booking::where('nik', '3174011205908888')->first();
    expect($walkIn)->not->toBeNull()
        ->and($walkIn->user_id)->toBeNull()
        ->and($walkIn->booking_source)->toBe('WALK_IN')
        ->and($walkIn->status)->toBe('CONFIRMED');

    Mail::assertNothingQueued();
    Mail::assertNothingSent();

    // Confirming a booking without user_id also does not dispatch mail
    $orphanBooking = Booking::factory()->forSchedule($schedule)->pending()->create([
        'user_id' => null,
        'queue_number' => 2,
    ]);

    $this->actingAs($admin)
        ->patchJson(route('admin.bookings.confirm', $orphanBooking->id))
        ->assertOk()
        ->assertJson([
            'success' => true,
            'email_sent' => false,
        ]);

    Mail::assertNothingQueued();
    Mail::assertNothingSent();
});

test('family profile crud redirects to family tab and blocks non-owners', function (): void {
    $owner = User::factory()->patient()->create();
    $otherPatient = User::factory()->patient()->create();

    // Create redirects to tab=family
    $this->actingAs($owner)
        ->post(route('profile.family.store'), [
            'full_name' => 'Ani Santoso',
            'relationship' => 'Anak',
            'nik' => '3174011205150001',
            'birth_date' => '2015-05-12',
            'gender' => 'P',
            'phone_number' => '+6281234567001',
        ])
        ->assertRedirect(route('profile.index', ['tab' => 'family']));

    $familyProfile = FamilyProfile::where('user_id', $owner->id)->firstOrFail();

    // Non-owner cannot update or delete
    $this->actingAs($otherPatient)
        ->put(route('profile.family.update', $familyProfile), [
            'full_name' => 'Dibajak',
            'relationship' => 'Anak',
            'nik' => '3174011205150001',
            'birth_date' => '2015-05-12',
            'gender' => 'P',
            'phone_number' => '+6281234567001',
        ])
        ->assertForbidden();

    $this->actingAs($otherPatient)
        ->delete(route('profile.family.destroy', $familyProfile))
        ->assertForbidden();

    // Owner update and delete redirect to tab=family
    $this->actingAs($owner)
        ->put(route('profile.family.update', $familyProfile), [
            'full_name' => 'Ani Santoso Updated',
            'relationship' => 'Anak',
            'nik' => '3174011205150001',
            'birth_date' => '2015-05-12',
            'gender' => 'P',
            'phone_number' => '+6281234567001',
        ])
        ->assertRedirect(route('profile.index', ['tab' => 'family']));

    $this->actingAs($owner)
        ->delete(route('profile.family.destroy', $familyProfile))
        ->assertRedirect(route('profile.index', ['tab' => 'family']));

    expect(FamilyProfile::find($familyProfile->id))->toBeNull();
});
