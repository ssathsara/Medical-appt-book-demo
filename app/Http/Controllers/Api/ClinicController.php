<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SearchClinicsRequest;
use App\Http\Resources\ClinicResource;
use App\Models\Clinic;
use App\Models\Location;
use App\Models\Service;
use App\Services\AvailabilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ClinicController extends Controller
{
    public function index(SearchClinicsRequest $request, AvailabilityService $availability): AnonymousResourceCollection
    {
        $filters = $request->validated();

        $clinics = Clinic::query()
            ->where('status', Clinic::STATUS_ACTIVE)
            ->with(['location', 'services', 'doctors'])
            ->withCount('doctors')
            ->when($filters['location_id'] ?? null, fn ($q, $locationId) => $q->where('location_id', $locationId))
            ->when($filters['type'] ?? null, fn ($q, $type) => $q->where('type', $type))
            ->when($filters['service'] ?? null, fn ($q, $service) => $q->whereHas(
                'services',
                fn ($q) => $q->where('services.name', $service)
            ))
            ->orderBy('name')
            ->get();

        if (! empty($filters['date'])) {
            $clinics = $availability->filterClinicsWithAvailability($clinics, $filters['date'], $filters['time'] ?? null);
        }

        return ClinicResource::collection($clinics);
    }

    public function types(): JsonResponse
    {
        return response()->json(
            Clinic::query()
                ->where('status', Clinic::STATUS_ACTIVE)
                ->select('type')->distinct()->orderBy('type')->pluck('type')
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
