<?php

namespace App\Providers;

use App\Contracts\Training\TrainingPushNotificationSender;
use App\Services\Training\NullTrainingPushNotificationSender;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        $this->app->singleton(TrainingPushNotificationSender::class, NullTrainingPushNotificationSender::class);
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        Schema::defaultStringLength(191);

        Paginator::useBootstrapFive();

        $url = config('app.url', '');
        $forceHttps = env('FORCE_HTTPS', false)
            || config('app.env') === 'production'
            || (is_string($url) && str_starts_with($url, 'https://'));
        if ($forceHttps) {
            URL::forceScheme('https');
        }
    }
}
