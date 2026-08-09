<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Mail\PracticeOwnerCredentialsMail;
use App\Models\Clinic;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PracticeOwnerController extends Controller
{
    public function store(Request $request, Clinic $clinic): JsonResponse
    {
        if ($clinic->owner_id !== null) {
            throw ValidationException::withMessages([
                'clinic' => ['This clinic already has a practice owner.'],
            ]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', Rule::unique('users', 'email')],
        ]);

        $temporaryPassword = Str::password(12);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $temporaryPassword,
            'must_change_password' => true,
        ]);

        $user->assignRole('practice_owner');

        $clinic->update(['owner_id' => $user->id]);

        Mail::to($user->email)->send(
            new PracticeOwnerCredentialsMail($user, $clinic, $temporaryPassword)
        );

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
            'clinic' => $clinic->fresh('owner'),
        ], 201);
    }
}
