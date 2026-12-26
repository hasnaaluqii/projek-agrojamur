<?php

namespace App\Providers;

use App\Services\StokService;
use Carbon\Carbon;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(StokService::class);
    }

    public function boot(): void
    {
        // Nama hari/bulan berbahasa Indonesia
        Carbon::setLocale(config('app.locale', 'id'));

        // Tampilan pagination aplikasi
        Paginator::defaultView('pagination.agro');
        Paginator::defaultSimpleView('pagination.agro');
    }
}