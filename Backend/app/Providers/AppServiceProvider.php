<?php

namespace App\Providers;

use App\Services\Consultation\Room\GuzzleRoomClient;
use App\Services\Consultation\Room\RoomClientInterface;
use App\Services\EmergencyDispatch\Patient\Ocr\MockIdCardOcrProvider;
use App\Services\EmergencyDispatch\Patient\Ocr\OcrProvider;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // 会诊室客户端：接口与实现分离，测试替换成假实现即可断开真实网络
        $this->app->singleton(RoomClientInterface::class, GuzzleRoomClient::class);

        // 证件 OCR：当前用模拟实现，接入真实引擎时替换绑定即可
        $this->app->singleton(OcrProvider::class, MockIdCardOcrProvider::class);
    }

    /**
     * Bootstrap any application services.
     *
     * 模型层全局防护（后端代码开发规则手册 三、性能规范）：
     * - 非生产环境禁止惰性加载未预加载的关联，让 N+1 在开发与测试阶段直接暴露；
     * - 非生产环境禁止静默丢弃未在 fillable 中的批量赋值字段，防止字段拼错悄悄丢数据。
     */
    public function boot(): void
    {
        $notProduction = ! $this->app->environment('production');

        Model::preventLazyLoading($notProduction);
        Model::preventSilentlyDiscardingAttributes($notProduction);
    }
}
