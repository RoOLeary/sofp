<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response;

class RequireSupabaseScannerRole
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->attributes->get('supabase_user');
        $userId = $request->attributes->get('supabase_user_id');

        if (!$userId || empty($user['email_confirmed_at'])) {
            return response()->json([
                'message' => 'Verified staff identity required.',
            ], 403);
        }

        $url = rtrim((string) config('supabase.url'), '/');

        try {
            $response = Http::acceptJson()
                ->withHeaders([
                    'apikey' => config('supabase.publishable_key'),
                ])
                ->withToken($request->bearerToken())
                ->withoutRedirecting()
                ->connectTimeout(3)
                ->timeout(8)
                ->get("{$url}/rest/v1/profiles", [
                    'select' => 'role',
                    'id' => 'eq.' . $userId,
                ]);
        } catch (ConnectionException $exception) {
            return response()->json([
                'message' => 'Staff authorisation unavailable.',
            ], 503);
        }

        if (in_array($response->status(), [401, 403], true)) {
            return response()->json([
                'message' => 'Scanner access denied.',
            ], 403);
        }

        if (!$response->successful()) {
            return response()->json([
                'message' => 'Staff authorisation unavailable.',
            ], 503);
        }

        $profiles = $response->json();

        $role = is_array($profiles) && count($profiles) === 1
            ? ($profiles[0]['role'] ?? null)
            : null;

        if (!in_array($role, ['admin', 'check_in'], true)) {
            return response()->json([
                'message' => 'Scanner access denied.',
            ], 403);
        }

        $request->attributes->set('scanner_role', $role);

        return $next($request);
    }
}
