<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class XSS
{
    use \RachidLaasri\LaravelInstaller\Helpers\MigrationsHelper;

    /**
     * Handle an incoming request.
     *
     * @param \Illuminate\Http\Request $request
     * @param \Closure $next
     *
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        if(\Auth::check())
        {
            \App::setLocale(\Auth::user()->lang ?: config('app.locale', 'en'));
            $timezone= getSettingsValByName('timezone');
            if(!empty($timezone)) {
                \Config::set('app.timezone', $timezone);
                date_default_timezone_set($timezone);
            }

            if (\Auth::user()->type == 'super admin') {
                $directoryMigrations             = $this->getMigrations();
                $databaseMigrations           = $this->getExecutedMigrations();
                $total = count($directoryMigrations) - count($databaseMigrations);
                if ($total > 0) {
                    return redirect()->route('LaravelUpdater::welcome');
                }
            }
        }

        // ใช้เฉพาะ input ไม่รวมไฟล์ — all()+merge ทำให้ UploadedFile ถูกประมวลผลซ้ำ/ผิดพาธบน Windows ได้
        $data = $request->input();
        if (is_array($data)) {
            array_walk_recursive(
                $data,
                function (&$data) {
                    // $data = strip_tags($data);
                }
            );
            $request->merge($data);
        }

        return $next($request);
    }
}
