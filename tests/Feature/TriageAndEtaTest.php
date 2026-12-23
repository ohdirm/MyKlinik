<?php

declare(strict_types=1);

use App\Models\Booking;
use App\Models\Doctor;
use App\Models\DoctorStatus;
use App\Models\Schedule;
use Carbon\Carbon;

afterEach(function (): void {
    Carbon::setTestNow();
});

test('suggest doctor api picks highest scoring matching specialist practicing on target date', function (): void {
    $targetDate = Carbon::create(2026, 12, 24, 9, 0, 0, 'Asia/Jakarta');
    Carbon::setTestNow($targetDate);

    $eyeSpecialist = Doctor::factory()->specialization('SPESIALIS_MATA')->create(['name' => 'dr. Sinta Mata']);
    $generalDoctor = Doctor::factory()->specialization('UMUM')->create(['name' => 'dr. Budi Umum']);

    $eyeSchedule = Schedule::factory()->forDay($targetDate->dayOfWeek)->withMaxPatients(5)->create([
        'doctor_id' => $eyeSpecialist->id,
    ]);
    Schedule::factory()->forDay($targetDate->dayOfWeek)->withMaxPatients(10)->create([
        'doctor_id' => $generalDoctor->id,
    ]);

    // 1 quota-consuming booking already exists for eye specialist
    Booking::factory()->forSchedule($eyeSchedule)->confirmed()->create([
        'exam_date' => $targetDate->toDateString(),
        'queue_number' => 1,
    ]);

    $response = $this->postJson(route('api.suggest-doctor'), [
        'complaint' => 'Penglihatan buram, mata merah dan perih sejak kemarin',
        'date' => $targetDate->toDateString(),
    ]);

    $response->assertOk()
        ->assertJson([
            'matched_specialization' => [
                'value' => 'SPESIALIS_MATA',
            ],
            'suggested_doctor' => [
                'id' => $eyeSpecialist->id,
                'specialization' => 'SPESIALIS_MATA',
            ],
            'fallback' => false,
            'fallback_reason' => null,
        ])
        ->assertJsonPath('schedules.0.remaining_capacity', 4);

    expect($response->json('score'))->toBeGreaterThan(0);
});

test('suggest doctor api falls back to general practitioner when matched specialist does not practice on target day', function (): void {
    $targetDate = Carbon::create(2026, 12, 24, 9, 0, 0, 'Asia/Jakarta'); // Thursday (4)
    Carbon::setTestNow($targetDate);

    $heartSpecialist = Doctor::factory()->specialization('SPESIALIS_JANTUNG')->create(['name' => 'dr. Hendra Jantung']);
    $generalDoctor = Doctor::factory()->specialization('UMUM')->create(['name' => 'dr. Sari Umum']);

    // Specialist only practices on a different day
    $otherDay = ($targetDate->dayOfWeek + 1) % 7;
    Schedule::factory()->forDay($otherDay)->create(['doctor_id' => $heartSpecialist->id]);

    // General practitioner practices on target day
    Schedule::factory()->forDay($targetDate->dayOfWeek)->withMaxPatients(8)->create([
        'doctor_id' => $generalDoctor->id,
    ]);

    $response = $this->postJson(route('api.suggest-doctor'), [
        'complaint' => 'Jantung berdebar dan nyeri dada terasa sesak',
        'date' => $targetDate->toDateString(),
    ]);

    $response->assertOk()
        ->assertJson([
            'matched_specialization' => [
                'value' => 'SPESIALIS_JANTUNG',
            ],
            'suggested_doctor' => [
                'id' => $generalDoctor->id,
                'specialization' => 'UMUM',
            ],
            'fallback' => true,
        ]);

    expect($response->json('fallback_reason'))->not->toBeNull()
        ->and($response->json('schedules'))->toHaveCount(1);
});

test('estimated time returns Sekarang for currently examining booking and shifts subsequent queues by 15 minutes', function (): void {
    $examTime = Carbon::create(2026, 12, 24, 9, 0, 0, 'Asia/Jakarta');
    Carbon::setTestNow($examTime);

    $doctor = Doctor::factory()->create();
    DoctorStatus::factory()->inExamination(1)->create(['doctor_id' => $doctor->id]);
    $schedule = Schedule::factory()->create([
        'doctor_id' => $doctor->id,
        'start_time' => '08:00:00',
        'end_time' => '12:00:00',
    ]);

    $examining = Booking::factory()->forSchedule($schedule)->examining()->create([
        'exam_date' => '2026-12-24',
        'queue_number' => 1,
        'updated_at' => $examTime,
    ]);
    $queue2 = Booking::factory()->forSchedule($schedule)->confirmed()->create([
        'exam_date' => '2026-12-24',
        'queue_number' => 2,
    ]);
    $queue3 = Booking::factory()->forSchedule($schedule)->confirmed()->create([
        'exam_date' => '2026-12-24',
        'queue_number' => 3,
    ]);

    $examining->load('doctor.status', 'schedule');
    $queue2->load('doctor.status', 'schedule');
    $queue3->load('doctor.status', 'schedule');

    expect($examining->estimated_time)->toBe('Sekarang')
        ->and($queue2->estimated_time)->toBe('09:15')
        ->and($queue3->estimated_time)->toBe('09:30');
});

test('estimated time returns SIAGA / MASUK for first confirmed queue when doctor is available and shifts next queues by 15 minutes', function (): void {
    // Before schedule starts (07:30 WIB, schedule starts 08:00 WIB)
    Carbon::setTestNow(Carbon::create(2026, 12, 24, 7, 30, 0, 'Asia/Jakarta'));

    $doctor = Doctor::factory()->create();
    DoctorStatus::factory()->available()->create(['doctor_id' => $doctor->id]);
    $schedule = Schedule::factory()->create([
        'doctor_id' => $doctor->id,
        'start_time' => '08:00:00',
        'end_time' => '12:00:00',
    ]);

    $first = Booking::factory()->forSchedule($schedule)->confirmed()->create([
        'exam_date' => '2026-12-24',
        'queue_number' => 1,
    ]);
    $second = Booking::factory()->forSchedule($schedule)->confirmed()->create([
        'exam_date' => '2026-12-24',
        'queue_number' => 2,
    ]);
    $third = Booking::factory()->forSchedule($schedule)->confirmed()->create([
        'exam_date' => '2026-12-24',
        'queue_number' => 3,
    ]);

    $first->load('doctor.status', 'schedule');
    $second->load('doctor.status', 'schedule');
    $third->load('doctor.status', 'schedule');

    expect($first->estimated_time)->toBe('SIAGA / MASUK')
        ->and($second->estimated_time)->toBe('08:15')
        ->and($third->estimated_time)->toBe('08:30');

    // After schedule starts (08:40 WIB), reference time shifts to now()
    Carbon::setTestNow(Carbon::create(2026, 12, 24, 8, 40, 0, 'Asia/Jakarta'));

    expect($second->estimated_time)->toBe('08:55')
        ->and($third->estimated_time)->toBe('09:10');
});

test('estimated time returns null for done cancelled rejected and expired bookings', function (): void {
    $schedule = Schedule::factory()->create([
        'start_time' => '08:00:00',
        'end_time' => '12:00:00',
    ]);

    foreach (['DONE', 'CANCELLED', 'REJECTED', 'EXPIRED'] as $index => $status) {
        $booking = Booking::factory()->forSchedule($schedule)->create([
            'queue_number' => $index + 1,
            'status' => $status,
        ]);
        $booking->load('schedule');

        expect($booking->estimated_time)->toBeNull();
    }
});
