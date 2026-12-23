<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Services\Ticketing\RedemptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ScannerController extends Controller
{
    public function events(): JsonResponse
    {
        $events = Event::query()
            ->where('status', 'published')
            ->whereHas('ticketTypes')
            ->orderBy('starts_at')
            ->get(['id', 'title', 'starts_at', 'ends_at']);

        return response()->json([
            'data' => $events,
        ])->header('Cache-Control', 'no-store');
    }

    public function redeem(
        Request $request,
        RedemptionService $service
    ): JsonResponse {
        $validated = $request->validate([
            'event_id' => ['required', 'integer', 'exists:events,id'],
            'credential' => ['required', 'string', 'max:128'],
            'method' => ['required', 'in:camera,manual'],
        ]);

        $result = $service->redeemForMobile(
            (int) $validated['event_id'],
            $validated['credential'],
            $request->attributes->get('supabase_user_id'),
            $validated['method']
        );

        return response()->json([
            'data' => $result,
        ])->header('Cache-Control', 'no-store');
    }
}
