<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use App\Services\AvailabilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DoctorController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json(
            Doctor::select('id', 'clinic_id', 'name', 'specialty', 'slot_minutes')
                ->when($request->filled('clinic_id'), fn ($q) => $q->where('clinic_id', $request->integer('clinic_id')))
                ->get()
        );
    }

    public function availability(Request $request, Doctor $doctor, AvailabilityService $availability): JsonResponse
    {
        $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
        ]);

        return response()->json([
            'doctor_id' => $doctor->id,
            'date' => $request->string('date')->toString(),
            'slots' => $availability->freeSlots($doctor, $request->string('date')->toString()),
        ]);
    }
}
