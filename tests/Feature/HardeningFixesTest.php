<?php

use App\Http\Requests\BookingRequest;
use App\Models\Booking;
use App\Models\Schedule;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

afterEach(function () {
    Carbon::setTestNow();
});

test('pending count api route requires admin authentication', function () {
    $route = Route::getRoutes()->getByName('api.pending-count');

    expect($route)->not->toBeNull()
        ->and($route->gatherMiddleware())->toContain('auth.admin');

    $this->getJson('/api/pending-count')->assertUnauthorized();

    $patient = new User([
        'name' => 'Pasien Uji',
        'email' => 'pasien@example.com',
        'role' => 'patient',
    ]);
    $patient->id = 101;

    $this->actingAs($patient)
        ->getJson('/api/pending-count')
        ->assertForbidden();
});

test('suggest doctor api route applies rate limiting', function () {
    $route = Route::getRoutes()->getByName('api.suggest-doctor');

    expect($route)->not->toBeNull()
        ->and($route->gatherMiddleware())->toContain('throttle:60,1');
});

test('booking quota scope excludes rejected cancelled and expired statuses', function () {
    $query = Booking::query()->countsTowardQuota()->toBase();
    $notInWhere = collect($query->wheres)->firstWhere('type', 'NotIn');

    expect(Booking::NON_QUOTA_STATUSES)->toBe(['REJECTED', 'CANCELLED', 'EXPIRED'])
        ->and($notInWhere)->not->toBeNull()
        ->and($notInWhere['column'])->toBe('status')
        ->and($notInWhere['values'])->toBe(['REJECTED', 'CANCELLED', 'EXPIRED']);
});

test('application timezone is Asia/Jakarta and booking request dates follow app timezone', function () {
    expect(config('app.timezone'))->toBe('Asia/Jakarta');

    // 2026-12-24 00:30 WIB is still 2026-12-23 17:30 UTC
    Carbon::setTestNow(Carbon::create(2026, 12, 24, 0, 30, 0, 'Asia/Jakarta'));

    $rules = (new BookingRequest)->rules();

    expect($rules['exam_date'])->toContain('after_or_equal:2026-12-24')
        ->and($rules['exam_date'])->toContain('before_or_equal:2027-01-07');
});

test('booking static estimated time and expired estimated time follow expected rules', function () {
    $schedule = new Schedule([
        'start_time' => '08:00:00',
        'end_time' => '12:00:00',
    ]);

    $booking = new Booking([
        'queue_number' => 3,
        'status' => 'CONFIRMED',
    ]);
    $booking->setRelation('schedule', $schedule);

    expect($booking->static_estimated_time)->toBe('08:30');

    $expiredBooking = new Booking([
        'queue_number' => 2,
        'status' => 'EXPIRED',
    ]);
    $expiredBooking->setRelation('schedule', $schedule);

    expect($expiredBooking->estimated_time)->toBeNull();
});

test('daily reset endpoint is restricted to super admin only', function () {
    $this->postJson('/admin/reset-daily')->assertUnauthorized();

    $regularAdmin = new User([
        'name' => 'Staff Admin',
        'email' => 'staff@example.com',
        'role' => 'admin',
    ]);
    $regularAdmin->id = 201;

    $this->actingAs($regularAdmin)
        ->postJson('/admin/reset-daily')
        ->assertForbidden();

    $superAdmin = new User([
        'name' => 'Super Admin',
        'email' => 'superadmin@example.com',
        'role' => 'super_admin',
    ]);
    $superAdmin->id = 202;

    Artisan::shouldReceive('call')
        ->once()
        ->with('clinic:reset')
        ->andReturn(0);

    $this->actingAs($superAdmin)
        ->postJson('/admin/reset-daily')
        ->assertOk()
        ->assertJson(['success' => true]);
});

test('unused SpecializationsController stub has been removed', function () {
    expect(class_exists('App\\Http\\Controllers\\SpecializationsController'))->toBeFalse();
});
