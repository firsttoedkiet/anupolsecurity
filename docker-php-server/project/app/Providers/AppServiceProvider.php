<?php

namespace App\Providers;

use App\Contracts\DocumentRepositoryInterface;
use App\Contracts\Training\TrainingPushNotificationSender;
use App\Repositories\LocalDocumentRepository;
use App\Services\Training\NullTrainingPushNotificationSender;
use App\View\Composers\SidebarMenuComposer;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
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
        // จำผลไว้ต่อหนึ่งคำขอ ต้องเป็นตัวเดียวกันทุกจุดเพื่อสลับการตรวจแบบบทบาทถาวรได้
        $this->app->scoped(\App\Services\RoleDelegationService::class);
        $this->app->singleton(TrainingPushNotificationSender::class, NullTrainingPushNotificationSender::class);
        $this->app->singleton(DocumentRepositoryInterface::class, LocalDocumentRepository::class);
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

        View::composer('admin.menu', SidebarMenuComposer::class);

        // TOR SYS-12: เก็บเวอร์ชันไฟล์แนบอัตโนมัติเมื่อมีการแทนที่ไฟล์
        \App\Support\DocumentFileHistory::register();
    }
}
