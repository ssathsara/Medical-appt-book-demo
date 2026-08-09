<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Clinic;
use App\Models\Location;
use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClinicController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'type' => ['nullable', 'string', 'max:255'],
            'service' => ['nullable', 'string', 'max:255'],
        ]);

        $clinics = Clinic::query()
            ->with(['location', 'services'])
            ->withCount('doctors')
            ->when($request->filled('location_id'), fn ($q) => $q->where('location_id', $request->integer('location_id')))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->string('type')->toString()))
            ->when($request->filled('service'), fn ($q) => $q->whereHas(
                'services',
                fn ($q) => $q->where('services.name', $request->string('service')->toString())
            ))
            ->orderBy('name')
            ->get();

        return response()->json($clinics);
    }

    public function types(): JsonResponse
    {
        return response()->json(
            Clinic::query()->select('type')->distinct()->orderBy('type')->pluck('type')
        );
    }

    public function services(): JsonResponse
    {
        return response()->json(
            Service::query()->orderBy('name')->pluck('name', 'id')
        );
    }

    public function locations(): JsonResponse
    {
        return response()->json(
            Location::query()->orderBy('name')->pluck('name', 'id')
        );
    }
}
