<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Builder;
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
