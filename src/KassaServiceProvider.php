<?php

namespace Kassakit\BillingPortal;

use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use Kassakit\BillingPortal\Console\CheckPrices;
use Kassakit\BillingPortal\Http\Middleware\EnsureSubscribed;

class KassaServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/kassa.php', 'kassa');
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'kassa');
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'kassa');

        $this->app->make(Router::class)->aliasMiddleware('kassa.subscribed', EnsureSubscribed::class);

        if ($this->app->runningInConsole()) {
            $this->commands([CheckPrices::class]);

            $this->publishes([__DIR__.'/../config/kassa.php' => config_path('kassa.php')], 'kassa-config');
            $this->publishes([__DIR__.'/../resources/views' => resource_path('views/vendor/kassa')], 'kassa-views');
            $this->publishes([__DIR__.'/../resources/lang' => $this->app->langPath('vendor/kassa')], 'kassa-lang');
        }
    }
}
