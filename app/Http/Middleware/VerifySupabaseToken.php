<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class VerifySupabaseToken
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {
        $token = $request->bearerToken();

        if (!$token) {
            return response()->json([
                'message' => 'Authentication required.',
            ], 401);
        }

        $url = rtrim((string) config('supabase.url'), '/');
        $key = config('supabase.publishable_key');

        if (!$url || !$key || !str_starts_with($url, 'https://')) {
            logger()->warning('[Supabase Auth] Invalid configuration', [
                'url_configured' => !empty($url),
                'key_configured' => !empty($key),
                'https' => str_starts_with($url, 'https://'),
            ]);
            return response()->json([
                'message' => 'Authentication service unavailable.',
            ], 503);
        }

        try {
            $response = Http::acceptJson()
                ->withHeaders(['apikey' => $key])
                ->withToken($token)
                ->withoutRedirecting()
                ->connectTimeout(3)
                ->timeout(8)
                ->get("{$url}/auth/v1/user");
        } catch (ConnectionException $exception) {
            logger()->warning('[Supabase Auth] Connection failed');
            return response()->json([
                'message' => 'Authentication service unavailable.',
            ], 503);
        }

        if (in_array($response->status(), [401, 403], true)) {
            return response()->json([
                'message' => 'Invalid or expired session.',
            ], 401);
        }

        if (!$response->successful()) {
            logger()->warning('[Supabase Auth] Upstream failure', [
                'status' => $response->status(),
            ]);
            return response()->json([
                'message' => 'Authentication service unavailable.',
            ], 503);
        }

        $user = $response->json();

        if (
            !is_array($user) ||
            !is_string($user['id'] ?? null) ||
            !Str::isUuid($user['id']) ||
            ($user['aud'] ?? null) !== 'authenticated' ||
            ($user['role'] ?? null) !== 'authenticated' ||
            ($user['is_anonymous'] ?? false)
        ) {
            return response()->json([
                'message' => 'Invalid authenticated identity.',
            ], 401);
        }

        $request->attributes->set('supabase_user', $user);
        $request->attributes->set('supabase_user_id', $user['id']);

        return $next($request);
    }
}
