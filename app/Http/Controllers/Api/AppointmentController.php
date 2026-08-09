<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAppointmentRequest;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AppointmentController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(
            Appointment::with(['doctor:id,name,specialty', 'patient:id,name,email'])
                ->orderBy('starts_at')
                ->get()
        );
    }

    public function store(StoreAppointmentRequest $request): JsonResponse
    {
        $data = $request->validated();
        $doctor = Doctor::findOrFail($data['doctor_id']);

        $startsAt = Carbon::parse($data['starts_at']);
        $endsAt = $startsAt->copy()->addMinutes($doctor->slot_minutes);

        $conflict = Appointment::overlapping($doctor->id, $startsAt, $endsAt)->exists();

        if ($conflict) {
            return response()->json([
                'message' => 'That slot was just taken. Please pick another time.',
            ], 409);
        }

        $appointment = DB::transaction(function () use ($data, $doctor, $startsAt, $endsAt) {
            $patient = Patient::firstOrCreate(
                ['email' => $data['patient_email']],
                ['name' => $data['patient_name'], 'phone' => $data['patient_phone'] ?? null]
            );

            return Appointment::create([
                'doctor_id' => $doctor->id,
                'patient_id' => $patient->id,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'status' => 'confirmed',
                'notes' => $data['notes'] ?? null,
            ]);
        });

        return response()->json(
            $appointment->load(['doctor:id,name,specialty', 'patient:id,name,email']),
            201
        );
    }

    public function destroy(Appointment $appointment): JsonResponse
    {
        $appointment->update(['status' => 'cancelled']);

        return response()->json(['message' => 'Appointment cancelled.']);
    }
}
