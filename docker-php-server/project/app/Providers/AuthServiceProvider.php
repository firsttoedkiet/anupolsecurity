<?php

namespace App\Providers;

use App\Models\User;
use App\Services\RoleDelegationService;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        // 'App\Models\Model' => 'App\Policies\ModelPolicy',
    ];

    /**
     * Register any authentication / authorization services.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerPolicies();

        // Feedback #22: เพิ่มสิทธิ์จากบทบาทที่รับมอบซึ่งยังอยู่ในช่วงเวลา คืน null เพื่อให้ตรวจสิทธิ์ถาวรตามเดิมต่อ
        Gate::before(fn ($user, $ability) => $user instanceof User && is_string($ability)
            && app(RoleDelegationService::class)->delegatedPermissionsForUser($user)->contains($ability) ? true : null);
    }
}
