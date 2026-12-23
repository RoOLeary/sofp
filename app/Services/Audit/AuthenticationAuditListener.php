<?php

namespace App\Services\Audit;

use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Log;
use Throwable;

class AuthenticationAuditListener
{
    public function handle(Login|Logout|Failed $event): void
    {
        if ($event->guard !== config('fortify.guard', 'web')) {
            return;
        }

        $action = match (true) {
            $event instanceof Login => 'auth.login',
            $event instanceof Logout => 'auth.logout',
            $event instanceof Failed => 'auth.login_failed',
        };

        $user = null;

        if (!$event instanceof Failed) {
            if (!$event->user instanceof User) {
                return;
            }

            $user = $event->user;
        }

        try {
            app(AuditService::class)
                ->recordAuthentication($action, $user);

        } catch (Throwable $exception) {

            // Preserve authentication availability.
            // Never log credentials or the raw event payload.

            Log::error('Authentication audit write failed.', [
                'action' => $action,
                'exception_type' => $exception::class,
            ]);
        }
    }
}
