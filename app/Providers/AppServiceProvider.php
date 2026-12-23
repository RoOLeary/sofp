<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        Gate::define('manage-staff-users', function (User $user) {
            return $user->hasVerifiedEmail()
                && $user->hasRole('super-admin')
                && $user->can('manage-users');
        });

        Gate::define('access-ticketing-admin', function (User $user) {
            return $user->hasVerifiedEmail()
                && $user->can('access-admin');
        });

        Gate::define('delete-ticketing-records', function (User $user) {
            return $user->hasRole('super-admin')
                && Gate::forUser($user)->allows('access-ticketing-admin');
        });

        Gate::define('inspect-api', function (User $user) {
            return $user->hasVerifiedEmail()
                && $user->hasRole('super-admin')
                && Gate::forUser($user)->allows('access-ticketing-admin');
        });

        Gate::define('access-audit-log', function (User $user) {
            return $user->hasVerifiedEmail()
                && $user->hasRole('super-admin')
                && Gate::forUser($user)->allows('access-ticketing-admin');
        });

        Gate::define('access-ticketing-demo', function (User $user) {
            return Gate::forUser($user)->allows('access-ticketing-admin')
                && (
                    app()->isLocal()
                    || config('ticketing.demo_enabled', false)
                );
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
