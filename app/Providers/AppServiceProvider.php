<?php

namespace App\Providers;

use App\Contracts\FoodProviderInterface;
use App\Services\OpenFoodFactsService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(FoodProviderInterface::class, OpenFoodFactsService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}

