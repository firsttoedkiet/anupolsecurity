<?php

namespace App\Services;

use App\Models\UsageHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class UsageHistoryLogger
{
    /** @var array<int, string> */
    protected array $skipRoutePrefixes = [
        'logged.history',
        'usage.history',
        'livewire.',
        'debugbar.',
        'ignition.',
    ];

    /** @var array<int, string> */
    protected array $skipRouteNames = [
        'language.change',
        'theme.settings',
        'setting.smtp.test',
        'setting.smtp.testing',
        'otp.show',
        'otp.check',
        '2fa.disable',
        'auth.line.prompt',
        'auth.line.skip',
        'auth.line.confirm',
        'auth.line.confirm.submit',
        'auth.line.cancel',
    ];

    /** @var array<string, string> */
    protected array $moduleAliases = [
        'guard-type' => 'guard_type',
        'general-settings' => 'general_settings',
        'guard-inspection-report' => 'guard_inspection',
        'website-quote-request' => 'website_quote',
        'job-application' => 'job_application',
        'satisfaction-assessment-settings' => 'satisfaction_settings',
        'contract-settings' => 'contract_settings',
        'assessment-form' => 'assessment_form',
        'parametter-zone' => 'parameter_zone',
        'parameter-zone' => 'parameter_zone',
        'duty-type' => 'duty_type',
        'duty-time' => 'duty_time',
    ];

    public function log(Request $request): void
    {
        if (! Auth::check()) {
            return;
        }

        $route = $request->route();
        if (! $route || ! $route->getName()) {
            return;
        }

        $routeName = $route->getName();

        if ($this->shouldSkip($routeName, $request)) {
            return;
        }

        $action = $this->resolveAction($request, $routeName);
        $moduleKey = $this->resolveModuleKey($routeName);
        $moduleLabel = $this->moduleLabel($moduleKey);
        $description = $this->resolveDescription($action, $moduleLabel);

        if ($this->isDuplicateRecentLog(Auth::id(), $routeName, $action, $request)) {
            return;
        }

        UsageHistory::create([
            'user_id' => Auth::id(),
            'parent_id' => parentId(),
            'action' => $action,
            'module' => $moduleKey,
            'description' => $description,
            'route_name' => $routeName,
            'url' => substr($request->fullUrl(), 0, 500),
            'method' => strtoupper($request->method()),
            'ip' => $request->ip(),
            'details' => json_encode($this->buildDetails($request)),
        ]);
    }

    public function logLogin(): void
    {
        if (! Auth::check()) {
            return;
        }

        UsageHistory::create([
            'user_id' => Auth::id(),
            'parent_id' => parentId(),
            'action' => 'login',
            'module' => 'auth',
            'description' => __('usage_history.desc.login'),
            'route_name' => 'login',
            'url' => null,
            'method' => 'POST',
            'ip' => request()->ip(),
            'details' => json_encode($this->buildDetails(request())),
        ]);
    }

    protected function shouldSkip(string $routeName, Request $request): bool
    {
        if (in_array($routeName, $this->skipRouteNames, true)) {
            return true;
        }

        foreach ($this->skipRoutePrefixes as $prefix) {
            if (str_starts_with($routeName, $prefix)) {
                return true;
            }
        }

        if ($request->ajax() && ! $this->isImportantAjax($routeName, $request)) {
            return true;
        }

        return false;
    }

    protected function isImportantAjax(string $routeName, Request $request): bool
    {
        if (str_contains($routeName, 'export') || str_contains($routeName, 'import')) {
            return true;
        }

        return in_array(strtoupper($request->method()), ['POST', 'PUT', 'PATCH', 'DELETE'], true);
    }

    protected function resolveAction(Request $request, string $routeName): string
    {
        // TOR SYS-07: ไฟล์ที่ดาวน์โหลดต้องถูก log เป็น "download" แยกจาก view/export
        if (str_contains($routeName, 'download') || str_contains(strtolower($request->path()), '/download')) {
            return 'download';
        }

        if (str_contains($routeName, 'export')) {
            return 'export';
        }

        if (str_contains($routeName, 'import')) {
            return 'import';
        }

        $method = strtoupper($request->method());

        if ($method === 'DELETE' || str_ends_with($routeName, '.destroy')) {
            return 'delete';
        }

        if ($method === 'POST' && (str_ends_with($routeName, '.store') || str_contains($routeName, '.store'))) {
            return 'create';
        }

        if (in_array($method, ['PUT', 'PATCH'], true) || str_ends_with($routeName, '.update')) {
            return 'edit';
        }

        if (str_ends_with($routeName, '.show')) {
            return 'view';
        }

        if (str_ends_with($routeName, '.create')) {
            return 'create_form';
        }

        if (str_ends_with($routeName, '.edit')) {
            return 'edit_form';
        }

        if ($this->hasSearchParams($request)) {
            return 'search';
        }

        if (str_ends_with($routeName, '.index') || in_array($routeName, ['dashboard', 'home'], true)) {
            return 'open_menu';
        }

        if ($method === 'GET') {
            return 'view';
        }

        if ($method === 'POST') {
            return 'create';
        }

        return 'other';
    }

    protected function hasSearchParams(Request $request): bool
    {
        foreach (['search', 'q', 'keyword', 'filter', 'name', 'email', 'phone', 'status'] as $key) {
            if ($request->filled($key)) {
                return true;
            }
        }

        return false;
    }

    protected function resolveModuleKey(string $routeName): string
    {
        $segment = explode('.', $routeName)[0];

        if (isset($this->moduleAliases[$segment])) {
            return $this->moduleAliases[$segment];
        }

        if ($segment === 'users') {
            return 'user';
        }

        if ($segment === 'subscriptions') {
            return 'subscription';
        }

        return str_replace('-', '_', $segment);
    }

    protected function moduleLabel(string $moduleKey): string
    {
        $translationKey = 'usage_history.module.'.$moduleKey;
        $label = __($translationKey);

        if ($label !== $translationKey) {
            return $label;
        }

        return ucfirst(str_replace('_', ' ', $moduleKey));
    }

    protected function resolveDescription(string $action, string $moduleLabel): string
    {
        return __('usage_history.desc.'.$action, ['module' => $moduleLabel]);
    }

    protected function buildDetails(Request $request): array
    {
        $userAgent = $request->userAgent() ?? '';
        $browser = new \WhichBrowser\Parser($userAgent);

        return [
            'os' => $browser->os->name ?? null,
            'browser' => $browser->browser->name ?? null,
            'device' => \App\Models\User::getDevice($userAgent),
            'query' => $request->query(),
        ];
    }

    protected function isDuplicateRecentLog(int $userId, string $routeName, string $action, Request $request): bool
    {
        if (! in_array($action, ['open_menu', 'view', 'search'], true)) {
            return false;
        }

        $cacheKey = sprintf('usage_history:%d:%s:%s', $userId, $routeName, $action);
        if (Cache::has($cacheKey)) {
            return true;
        }

        Cache::put($cacheKey, true, now()->addSeconds(30));

        return false;
    }
}
