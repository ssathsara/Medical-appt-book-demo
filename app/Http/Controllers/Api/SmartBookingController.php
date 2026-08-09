<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Clinic;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class SmartBookingController extends Controller
{
    public function suggest(Request $request): JsonResponse
    {
        $request->validate([
            'query' => ['required', 'string', 'max:500'],
        ]);

        $apiKey = config('services.gemini.key');

        if (! $apiKey) {
            return response()->json([
                'message' => 'AI Smart Booking is not configured. Set GEMINI_API_KEY in the server environment.',
            ], 503);
        }

        $clinicTypes = Clinic::query()->select('type')->distinct()->orderBy('type')->pluck('type');

        $prompt = "A patient describes their need as: \"{$request->string('query')}\".\n"
            ."Pick the single best matching clinic type from this exact list: ".$clinicTypes->implode(', ').".\n"
            .'Reply with strict JSON only, no markdown, in the form: '
            .'{"type": "<one of the list>", "reason": "<one short sentence>"}';

        $response = Http::timeout(15)->post(
            'https://generativelanguage.googleapis.com/v1beta/models/'
                .config('services.gemini.model').':generateContent?key='.$apiKey,
            [
                'contents' => [
                    ['parts' => [['text' => $prompt]]],
                ],
            ]
        );

        if ($response->failed()) {
            return response()->json([
                'message' => 'Could not reach the AI service. Please try a manual search instead.',
            ], 502);
        }

        $text = $response->json('candidates.0.content.parts.0.text', '');
        $parsed = json_decode(trim(str_replace(['```json', '```'], '', $text)), true);

        $type = $parsed['type'] ?? null;

        if (! $type || ! $clinicTypes->contains($type)) {
            return response()->json([
                'message' => 'Could not understand that request. Please try rephrasing or use manual search.',
            ], 422);
        }

        $clinics = Clinic::query()
            ->with(['location', 'services'])
            ->withCount('doctors')
            ->where('type', $type)
            ->orderBy('name')
            ->get();

        return response()->json([
            'type' => $type,
            'reason' => $parsed['reason'] ?? null,
            'clinics' => $clinics,
        ]);
    }
}
