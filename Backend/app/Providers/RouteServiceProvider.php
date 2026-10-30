<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to the "home" route for your application.
     *
     * Typically, users are redirected here after authentication.
     *
     * @var string
     */
    public const HOME = '/home';

    /**
     * Define your route model bindings, pattern filters, and other route configuration.
     */
    public function boot(): void
    {
        $this->configureRateLimiting();

        $this->routes(function () {
            Route::middleware('api')
                ->prefix(config('project.api.prefix', 'api'))
                ->group(base_path('routes/api.php'));

            /*
             * 业务接口 v1：/api/v1，接口文档 01~05、09 的 Base URL。
             * 与 /api/ingest（外部来源接入）分开：后者是来源侧协议，不跟随业务版本。
             */
            Route::middleware('api')
                ->prefix(config('project.api.prefix', 'api').'/'.config('project.api.version', 'v1'))
                ->group(base_path('routes/api_v1.php'));

            /*
             * 内部服务接口：/internal/v1，仅服务间调用。
             * 鉴权统一在路由组上挂 service.token，避免某个内部路由漏挂；
             * 前缀由 routes/internal.php 内的 version 分组给出。
             */
            Route::middleware(['api', 'service.token'])
                ->group(base_path('routes/internal.php'));

            Route::middleware('web')
                ->group(base_path('routes/web.php'));
        });
    }

    /**
     * Configure the rate limiters for the application.
     */
    protected function configureRateLimiting(): void
    {
        RateLimiter::for('api', function (Request $request) {
            // 内部服务按服务凭据配额：同一台机器可能承载多个来源，按 IP 会互相挤占
            if ($request->is('internal/*')) {
                return Limit::perMinute((int) config('project.internal.rate_per_minute'))
                    ->by('internal:'.($request->header('X-Service-Token') ?: $request->ip()));
            }

            // 外部来源接入是持续高频流：床旁监护仪每秒一条、二十四台就是每秒二十四条，
            // 面向页面交互的 60 次/分钟会把它直接掐断。
            //
            // 这里按**来源凭据**分配独立配额，而不是按调用方 IP ——
            // 否则同一网段下的多个来源会共享同一份额度，互相挤占。
            if ($request->is('api/ingest')) {
                return Limit::perMinute((int) config('project.api.ingest_rate_per_minute'))
                    ->by('ingest:'.($request->bearerToken() ?: $request->ip()));
            }

            return Limit::perMinute((int) config('project.api.rate_per_minute'))
                ->by($request->user()?->id ?: $request->ip());
        });
    }
}
