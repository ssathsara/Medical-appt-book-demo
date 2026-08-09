<?php

namespace Tests\Feature;

use App\Models\Doctor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AppointmentBookingTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_patient_can_book_a_free_slot(): void
    {
        $doctor = Doctor::factory()->create();
        $startsAt = Carbon::tomorrow()->setTime(10, 0);

        $response = $this->postJson('/api/appointments', [
            'doctor_id' => $doctor->id,
            'patient_name' => 'Jane Doe',
            'patient_email' => 'jane@example.com',
            'starts_at' => $startsAt->toIso8601String(),
        ]);

        $response->assertCreated();
        $this->assertDatabaseHas('appointments', [
            'doctor_id' => $doctor->id,
            'status' => 'confirmed',
        ]);
    }

    public function test_it_rejects_a_double_booking_for_the_same_slot(): void
    {
        $doctor = Doctor::factory()->create();
        $startsAt = Carbon::tomorrow()->setTime(10, 0)->toIso8601String();

        $this->postJson('/api/appointments', [
            'doctor_id' => $doctor->id,
            'patient_name' => 'Jane Doe',
            'patient_email' => 'jane@example.com',
            'starts_at' => $startsAt,
        ])->assertCreated();

        $response = $this->postJson('/api/appointments', [
            'doctor_id' => $doctor->id,
            'patient_name' => 'John Smith',
            'patient_email' => 'john@example.com',
            'starts_at' => $startsAt,
        ]);

        $response->assertStatus(409);
    }

    public function test_availability_endpoint_excludes_booked_slots(): void
    {
        $doctor = Doctor::factory()->create(['slot_minutes' => 30]);
        $date = Carbon::tomorrow()->toDateString();

        $this->postJson('/api/appointments', [
            'doctor_id' => $doctor->id,
            'patient_name' => 'Jane Doe',
            'patient_email' => 'jane@example.com',
            'starts_at' => "{$date} 10:00:00",
        ])->assertCreated();

        $response = $this->getJson("/api/doctors/{$doctor->id}/availability?date={$date}");

        $response->assertOk();
        $this->assertNotContains(
            Carbon::parse("{$date} 10:00:00")->toIso8601String(),
            $response->json('slots')
        );
    }
}
