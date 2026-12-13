<?php

namespace App\Providers;

use App\Models\User;
use App\Services\AuditLogger;
use App\Support\AuditEvent;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(AuditLogger::class);
    }

    public function boot(): void
    {
        Paginator::defaultView('pagination.simple');

        // Każda odmowa polityki (403) trafia do logu audytowego – RNF-03.
        Gate::after(function (?User $user, string $ability, ?bool $result, array $arguments) {
            if ($result === false) {
                $subject = collect($arguments)->first(fn ($a) => $a instanceof Model);
                app(AuditLogger::class)->log(AuditEvent::ACCESS_DENIED, $user, $subject, [
                    'ability' => $ability,
                    'route' => request()->path(),
                ]);
            }
        });

        // Limit rejestracji: 10 na adres IP na godzinę (Część 2, rozdz. 4.1 – throttle:register).
        RateLimiter::for('register', fn (Request $request) => Limit::perHour(10)->by($request->ip()));
    }
}
