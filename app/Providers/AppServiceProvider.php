<?php

namespace App\Providers;

use App\View\Composers\MarketplaceNavbarComposer;
use Illuminate\Support\Facades\View;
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
        View::composer('components.reloo-navbar', MarketplaceNavbarComposer::class);
    }
}
