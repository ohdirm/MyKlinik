<?php

declare(strict_types=1);

use App\Models\Booking;
use App\Models\Doctor;
use App\Models\Review;
use App\Models\Schedule;
use App\Models\User;
use App\Services\ProfanityService;

test('only booking owner with DONE status can access and submit review', function (): void {
    $owner = User::factory()->patient()->create();
    $otherPatient = User::factory()->patient()->create();
    $schedule = Schedule::factory()->create();

    $pendingBooking = Booking::factory()->forSchedule($schedule)->pending()->create([
        'user_id' => $owner->id,
    ]);
    $doneBooking = Booking::factory()->forSchedule($schedule)->done()->create([
        'user_id' => $owner->id,
    ]);

    // Non-owner forbidden on both GET and POST
    $this->actingAs($otherPatient)
        ->get(route('review.create', $doneBooking))
        ->assertForbidden();

    $this->actingAs($otherPatient)
        ->post(route('review.store', $doneBooking), [
            'type' => 'doctor',
            'rating' => 5,
            'comment' => 'Dokter sangat ramah dan informatif saat menjelaskan.',
        ])
        ->assertForbidden();

    // Non-DONE booking cannot be reviewed by owner
    $this->actingAs($owner)
        ->get(route('review.create', $pendingBooking))
        ->assertRedirect(route('patient.dashboard'))
        ->assertSessionHas('error');

    $this->actingAs($owner)
        ->post(route('review.store', $pendingBooking), [
            'type' => 'doctor',
            'rating' => 5,
            'comment' => 'Mencoba review sebelum kunjungan selesai diperiksa.',
        ])
        ->assertForbidden();

    // Owner with DONE booking succeeds
    $this->actingAs($owner)
        ->get(route('review.create', $doneBooking))
        ->assertOk();

    $this->actingAs($owner)
        ->post(route('review.store', $doneBooking), [
            'type' => 'doctor',
            'rating' => 5,
            'comment' => 'Pelayanan dokter sangat memuaskan dan sangat teliti.',
        ])
        ->assertRedirect(route('patient.dashboard'))
        ->assertSessionHas('success');

    $review = Review::where('booking_id', $doneBooking->id)->first();
    expect($review)->not->toBeNull()
        ->and($review->user_id)->toBe($owner->id)
        ->and($review->doctor_id)->toBe($doneBooking->doctor_id)
        ->and($review->status)->toBe('pending')
        ->and($review->is_flagged)->toBeFalse();
});

test('limits patient to at most one review per booking', function (): void {
    $patient = User::factory()->patient()->create();
    $schedule = Schedule::factory()->create();
    $doneBooking = Booking::factory()->forSchedule($schedule)->done()->create([
        'user_id' => $patient->id,
    ]);

    // First submission succeeds
    $this->actingAs($patient)
        ->post(route('review.store', $doneBooking), [
            'type' => 'clinic',
            'rating' => 4,
            'comment' => 'Klinik bersih dan antrean tertata dengan sangat baik.',
        ])
        ->assertRedirect(route('patient.dashboard'))
        ->assertSessionHas('success');

    // Second GET is rejected
    $this->actingAs($patient)
        ->get(route('review.create', $doneBooking))
        ->assertRedirect(route('patient.dashboard'))
        ->assertSessionHas('error');

    // Second POST is rejected without creating a duplicate row
    $this->actingAs($patient)
        ->post(route('review.store', $doneBooking), [
            'type' => 'clinic',
            'rating' => 5,
            'comment' => 'Mencoba mengirim ulasan kedua untuk kunjungan sama.',
        ])
        ->assertRedirect(route('patient.dashboard'))
        ->assertSessionHas('error');

    expect(Review::where('booking_id', $doneBooking->id)->count())->toBe(1);
});

test('profanity service detects Indonesian and English profanities and masks words', function (): void {
    $service = new ProfanityService;

    expect($service->hasProfanity('Pelayanan sangat ramah dan profesional'))->toBeFalse()
        ->and($service->hasProfanity('Pelayanan klinik ini benar-benar ANJING sekali'))->toBeTrue()
        ->and($service->hasProfanity('Dasar goblok dan bangsat pelayanan lambat'))->toBeTrue()
        ->and($service->hasProfanity('This clinic service is absolute SHIT today'))->toBeTrue()
        ->and($service->hasProfanity('What a bastard experience at the front desk'))->toBeTrue()
        ->and($service->mask('Pelayanan ini shit dan tolol sekali'))->toBe('Pelayanan ini **** dan ***** sekali');
});

test('review submission containing Indonesian or English profanity is auto-flagged as pending', function (): void {
    $patient = User::factory()->patient()->create();
    $schedule = Schedule::factory()->create();

    $bookingIdProfanity = Booking::factory()->forSchedule($schedule)->done()->create([
        'user_id' => $patient->id,
        'queue_number' => 1,
    ]);
    $bookingEnProfanity = Booking::factory()->forSchedule($schedule)->done()->create([
        'user_id' => $patient->id,
        'queue_number' => 2,
    ]);

    // Indonesian profanity
    $this->actingAs($patient)
        ->post(route('review.store', $bookingIdProfanity), [
            'type' => 'doctor',
            'rating' => 1,
            'comment' => 'Pelayanan sangat buruk dan petugasnya tolol sekali.',
        ])
        ->assertRedirect(route('patient.dashboard'));

    // English profanity
    $this->actingAs($patient)
        ->post(route('review.store', $bookingEnProfanity), [
            'type' => 'clinic',
            'rating' => 1,
            'comment' => 'Worst clinic ever, total bullshit waiting time.',
        ])
        ->assertRedirect(route('patient.dashboard'));

    $idReview = Review::where('booking_id', $bookingIdProfanity->id)->first();
    $enReview = Review::where('booking_id', $bookingEnProfanity->id)->first();

    expect($idReview->is_flagged)->toBeTrue()
        ->and($idReview->status)->toBe('pending')
        ->and($enReview->is_flagged)->toBeTrue()
        ->and($enReview->status)->toBe('pending')
        ->and($enReview->doctor_id)->toBeNull();
});

test('only published reviews appear in homepage summary and review cards', function (): void {
    $doctor = Doctor::factory()->create();
    $patient = User::factory()->patient()->create();

    Review::factory()->published()->create([
        'user_id' => $patient->id,
        'doctor_id' => $doctor->id,
        'rating' => 5,
        'comment' => 'Ulasan terbit pertama yang sangat memuaskan pasien.',
    ]);
    Review::factory()->published()->create([
        'user_id' => $patient->id,
        'doctor_id' => $doctor->id,
        'rating' => 3,
        'comment' => 'Ulasan terbit kedua cukup baik dan lancar.',
    ]);
    Review::factory()->pending()->create([
        'user_id' => $patient->id,
        'doctor_id' => $doctor->id,
        'rating' => 1,
        'comment' => 'Ulasan pending ini tidak boleh tampil di beranda.',
    ]);
    Review::factory()->hidden()->create([
        'user_id' => $patient->id,
        'doctor_id' => $doctor->id,
        'rating' => 1,
        'comment' => 'Ulasan hidden ini juga tidak boleh tampil di beranda.',
    ]);

    $summary = Review::getSummary();
    expect($summary['total'])->toBe(2)
        ->and($summary['average'])->toBe(4.0);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Ulasan terbit pertama yang sangat memuaskan pasien.')
        ->assertSee('Ulasan terbit kedua cukup baik dan lancar.')
        ->assertSee('2 ULASAN TERVERIFIKASI')
        ->assertDontSee('Ulasan pending ini tidak boleh tampil di beranda.')
        ->assertDontSee('Ulasan hidden ini juga tidak boleh tampil di beranda.');
});
