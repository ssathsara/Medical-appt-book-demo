<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckDoctorAvailabilityRequest;
use App\Http\Resources\DoctorResource;
use App\Models\Doctor;
use App\Services\AvailabilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class DoctorController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $doctors = Doctor::query()
            ->select('id', 'clinic_id', 'name', 'specialty', 'slot_minutes', 'works_from', 'works_until')
            ->when($request->filled('clinic_id'), fn ($q) => $q->where('clinic_id', $request->integer('clinic_id')))
            ->get();

        return DoctorResource::collection($doctors);
    }

    public function availability(CheckDoctorAvailabilityRequest $request, Doctor $doctor, AvailabilityService $availability): JsonResponse
    {
        $date = $request->validated('date');

        return response()->json([
            'doctor_id' => $doctor->id,
            'date' => $date,
            'slots' => $availability->freeSlots($doctor, $date),
        ]);
    }
}
