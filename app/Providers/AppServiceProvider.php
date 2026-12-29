<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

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
        RateLimiter::for('login', function (Request $request): Limit {
            $key = Str::transliterate(
                Str::lower($request->string('email')->toString()).'|'.$request->ip()
            );

            return Limit::perMinute(5)->by($key);
        });

        Builder::macro('paginateFromRequest', function (?int $default = null) {
            $perPage = request()->integer(
                'per_page',
                $default ?? config('pagination.default')
            );

            $perPage = max(1, min($perPage, config('pagination.max')));

            return $this->paginate($perPage)->withQueryString();
        });
    }
}
