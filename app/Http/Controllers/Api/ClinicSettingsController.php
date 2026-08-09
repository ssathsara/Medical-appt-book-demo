<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Clinic;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClinicSettingsController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $clinic = $this->ownedClinic($request);

        return response()->json($clinic->load(['location', 'services', 'doctors']));
    }

    public function update(Request $request): JsonResponse
    {
        $clinic = $this->ownedClinic($request);

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'type' => ['sometimes', 'string', 'max:255'],
            'location_id' => ['sometimes', 'integer', 'exists:locations,id'],
            'address' => ['sometimes', 'string', 'max:255'],
            'phone' => ['sometimes', 'string', 'max:255'],
        ]);

        $clinic->update($validated);

        return response()->json($clinic->fresh(['location', 'services', 'doctors']));
    }

    private function ownedClinic(Request $request): Clinic
    {
        $clinic = $request->user()->ownedClinic;

        abort_if($clinic === null, 404, 'No clinic is assigned to this practice owner.');

        $this->authorize('manageSettings', $clinic);

        return $clinic;
    }
}
