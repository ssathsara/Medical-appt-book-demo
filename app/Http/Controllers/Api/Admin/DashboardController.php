<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Clinic;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'clinics_total' => Clinic::count(),
            'clinics_active' => Clinic::where('status', Clinic::STATUS_ACTIVE)->count(),
            'clinics_paused' => Clinic::where('status', Clinic::STATUS_PAUSED)->count(),
            'clinics_stopped' => Clinic::where('status', Clinic::STATUS_STOPPED)->count(),
            'clinics_without_owner' => Clinic::whereNull('owner_id')->count(),
            'practice_owners_total' => User::role('practice_owner')->count(),
        ]);
    }
}
