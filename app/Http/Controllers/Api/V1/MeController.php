<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MeController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->attributes->get('supabase_user');

        return response()->json([
            'data' => [
                'id' => $user['id'],
                'email' => $user['email'] ?? null,
                'email_verified' => !empty(
                    $user['email_confirmed_at']
                ),
            ],
        ])->header('Cache-Control', 'no-store');
    }
}
