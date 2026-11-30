<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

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
        Gate::define('access-hai', fn (User $user) => $user->canAccessHai());
        Gate::define('access-member', fn (User $user) => $user->role === User::MEMBER && $user->canAccessHai());
        Gate::define('manage-program-members', fn (User $user) => $user->role === User::OPERATIONAL_ADMIN && $user->canAccessHai());

        RateLimiter::for('hai-csrf', fn (Request $request) => Limit::perMinute(30)->by($request->ip()));
        RateLimiter::for('hai-login', function (Request $request): array {
            $limits = [Limit::perMinute(5)->by('ip:'.$request->ip())];
            $email = $request->input('email');

            if (is_string($email) && $email !== '' && strlen($email) <= 255) {
                $limits[] = Limit::perMinute(10)->by('email:'.hash('sha256', User::normalizeEmail($email)));
            }

            return $limits;
        });
        RateLimiter::for('hai-api', fn (Request $request) => Limit::perMinute(120)->by($request->user()?->id ?? $request->ip()));
        RateLimiter::for('hai-uploads', fn (Request $request) => Limit::perMinute(15)->by($request->user()?->id ?? $request->ip()));
        RateLimiter::for('hai-phase2-writes', fn (Request $request) => Limit::perMinute(20)->by($request->user()?->id ?? $request->ip()));
    }
}
