<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Clinic;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClinicController extends Controller
{
    public function index(): JsonResponse
    {
        $clinics = Clinic::query()
            ->with(['location', 'owner'])
            ->withCount('doctors')
            ->orderBy('name')
            ->get();

        return response()->json($clinics);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', 'max:255'],
            'location_id' => ['required', 'integer', 'exists:locations,id'],
            'address' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:255'],
        ]);

        $clinic = Clinic::create($validated + ['status' => Clinic::STATUS_ACTIVE]);

        return response()->json($clinic->load('location'), 201);
    }

    public function update(Request $request, Clinic $clinic): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'type' => ['sometimes', 'string', 'max:255'],
            'location_id' => ['sometimes', 'integer', 'exists:locations,id'],
            'address' => ['sometimes', 'string', 'max:255'],
            'phone' => ['sometimes', 'string', 'max:255'],
        ]);

        $clinic->update($validated);

        return response()->json($clinic->fresh(['location', 'owner']));
    }

    public function destroy(Clinic $clinic): JsonResponse
    {
        $clinic->delete();

        return response()->json(['message' => 'Clinic deleted.']);
    }

    public function pause(Clinic $clinic): JsonResponse
    {
        return $this->setStatus($clinic, Clinic::STATUS_PAUSED);
    }

    public function stop(Clinic $clinic): JsonResponse
    {
        return $this->setStatus($clinic, Clinic::STATUS_STOPPED);
    }

    public function enable(Clinic $clinic): JsonResponse
    {
        return $this->setStatus($clinic, Clinic::STATUS_ACTIVE);
    }

    private function setStatus(Clinic $clinic, string $status): JsonResponse
    {
        $clinic->update(['status' => $status]);

        return response()->json($clinic->fresh(['location', 'owner']));
    }
}
