<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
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
        // Na Vercel o PHP recebe a requisição via HTTP interno; sem isso,
        // asset() e route() geram links http:// e o navegador bloqueia o CSS/JS.
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }
    }
}
