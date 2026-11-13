<?php

namespace App\Console\Commands;

use App\Services\Consultation\Room\RoomClientInterface;
use Illuminate\Console\Command;

/**
 * 会诊室（远程音视频）连通性自检。
 *
 * 用法：
 *   php artisan teleconsult:health                              # 配置 + 探活（只看，不建房）
 *   php artisan teleconsult:health --room=sess-7c1a64b3         # 探活指定房间
 *   php artisan teleconsult:health --create=CNS20261113005      # 按编号真建一次房（会诊室按编号幂等）
 *
 * 用途：接口侧只回「会诊室房间不可用且重建失败，请稍后重试」（50008），
 * 到底是没配置、连不上、证书不过还是对方返回非 200，只能到这里看。
 * 走的是生产同一份 RoomClientInterface，配置、CA、请求头、超时都与线上一致。
 *
 * 退出码：0 通；1 未配置或连不上。
 */
class TeleconsultHealthCommand extends Command
{
    protected $signature = 'teleconsult:health
        {--room= : 探活的房间号（sessionId），缺省用一个随机的不存在房间验证连通性}
        {--create= : 按会诊编号真实建房（不传则只探活）}';

    protected $description = '检查会诊室服务配置、网络连通性与令牌是否可用';

    public function handle(RoomClientInterface $room): int
    {
        $baseUrl = (string) config('services.teleconsultation.base_url', '');
        $token = (string) config('services.teleconsultation.service_token', '');

        $this->line('服务地址：'.($baseUrl !== '' ? $baseUrl : '（空）'));
        $this->line('服务令牌：'.($token !== '' ? '已配置（'.strlen($token).' 位）' : '（空）'));
        $this->line('连接超时：'.config('services.teleconsultation.connect_timeout').'s，总超时：'
            .config('services.teleconsultation.timeout').'s');

        if ($baseUrl === '' || $token === '') {
            $this->error('会诊室服务未配置：请检查 .env 的 TELECONSULTATION_BASE_URL / TELECONSULTATION_SERVICE_TOKEN');
            $this->line('（发起的会诊单会停在 media_mode=PLACEHOLDER、rtc_sync_status=2，进入会诊室报 50008）');

            return self::FAILURE;
        }

        $this->reportCaBundle();

        if ($this->option('create')) {
            return $this->create($room, (string) $this->option('create'));
        }

        return $this->probe($room);
    }

    /**
     * 探活：默认用一个必然不存在的房间号，期望拿到 404 —— 拿到 404 说明
     * 网络通、证书过、令牌被接受，只是房间不存在，这才是健康态。
     */
    private function probe(RoomClientInterface $room): int
    {
        $sessionId = $this->option('room') ?: 'sess-healthcheck-'.bin2hex(random_bytes(4));
        $startedAt = microtime(true);
        $result = $room->getRoom($sessionId);
        $elapsed = round((microtime(true) - $startedAt) * 1000);

        if (($result['notFound'] ?? false) === true) {
            $this->info("探活通过（{$elapsed} ms）：房间 {$sessionId} 不存在，但服务可达、令牌有效");

            return self::SUCCESS;
        }

        if (($result['ok'] ?? false) === true) {
            $this->info("探活通过（{$elapsed} ms）：房间 {$sessionId} 存在");

            return self::SUCCESS;
        }

        $this->error("探活失败（{$elapsed} ms）：".($result['error'] ?? '未知原因'));
        $this->line('常见原因：服务器出网被拦、DNS 解析不到、HTTPS 证书链不全（cURL 60）、令牌不匹配');

        return self::FAILURE;
    }

    /**
     * 真实建房：会诊室按 consultNo 幂等，已有未关闭房间时复用同一 sessionId。
     */
    private function create(RoomClientInterface $room, string $consultNo): int
    {
        $this->warn('按编号建房：'.$consultNo.'（会真实调用会诊室 POST /api/rooms）');

        $startedAt = microtime(true);
        $result = $room->createRoom($consultNo, '0', '连通性自检', '连通性自检');
        $elapsed = round((microtime(true) - $startedAt) * 1000);

        $sessionId = $result['data']['sessionId'] ?? null;

        if (($result['ok'] ?? false) !== true || ! is_string($sessionId) || $sessionId === '') {
            $this->error("建房失败（{$elapsed} ms）：".($result['error'] ?? '会诊室未返回 sessionId'));

            return self::FAILURE;
        }

        $this->info("建房通过（{$elapsed} ms）：sessionId={$sessionId}");
        $this->line('注意：本次建房不会回写会诊单，仅用于验证通道；正式流程由入会接口按需建房');

        return self::SUCCESS;
    }

    /**
     * CA 包缺失是 Windows/精简镜像上的高频坑（cURL error 60）。
     */
    private function reportCaBundle(): void
    {
        $configured = trim((string) config('services.teleconsultation.ca_bundle', ''));

        if ($configured === '') {
            $this->line('证书校验：使用系统默认 CA');

            return;
        }

        $isAbsolute = str_starts_with($configured, '/')
            || preg_match('/^[A-Za-z]:[\\\\\\/]/', $configured) === 1;
        $path = $isAbsolute ? $configured : base_path($configured);
        $display = str_replace('\\', '/', $path);

        $this->line(is_file($path)
            ? '证书校验：使用 '.$display
            : '证书校验：'.$display.' 不存在，已回退系统默认 CA');
    }
}
