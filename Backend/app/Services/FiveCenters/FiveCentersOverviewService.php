<?php

namespace App\Services\FiveCenters;

use App\Models\CtrPatient;
use App\Models\CtrReceiveConsultation;
use App\Models\User;
use App\Support\Context\RequestContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;

/**
 * 中心概览（接口文档 02 §4.5.1）。
 *
 * 合并原「中心详情」「中心概览数据」：按中心编码返回统计
 * （120 呼叫数 / 待处理 / 已响应 / 数据上报是否配置）、当前值班医生、
 * 在管患者数、接收会诊待处理数。
 *
 * 统计口径（已与业务确认，详见第 6 节口径假设）：
 *   - call120Count：该中心来源为 120 车（AMBULANCE）的接收会诊数；
 *   - pendingCount：该中心接收会诊 PENDING 数；
 *   - respondedCount：该中心接收会诊 PROCESSING + PROCESSED 数；
 *   - pendingCount 与 receiveConsultationPendingCount 取同一口径。
 */
class FiveCentersOverviewService
{
    public function __construct(
        private readonly CenterResolver $resolver,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function handle(string $code): array
    {
        $center = $this->resolver->resolve($code);
        $centerId = (int) $center->id;

        $call120Count = $this->consultationQuery($centerId)
            ->where('source', CtrReceiveConsultation::SOURCE_AMBULANCE)
            ->count();
        $pendingCount = $this->consultationQuery($centerId)
            ->where('status', CtrReceiveConsultation::STATUS_PENDING)
            ->count();
        $respondedCount = $this->consultationQuery($centerId)
            ->whereIn('status', [
                CtrReceiveConsultation::STATUS_PROCESSING,
                CtrReceiveConsultation::STATUS_PROCESSED,
            ])
            ->count();

        $patientCount = CtrPatient::query()
            ->where('center_id', $centerId)
            ->where('status', CtrPatient::STATUS_ACTIVE)
            ->whereNull('left_at')
            ->count();

        Log::channel('business')->info('五大中心概览查询', [
            'trace_id' => RequestContext::traceId(),
            'code' => $code,
        ]);

        return [
            'centerCode' => $center->center_code,
            'centerName' => $center->name,
            'stats' => [
                'call120Count' => $call120Count,
                'pendingCount' => $pendingCount,
                'respondedCount' => $respondedCount,
                'reportConfigured' => (bool) $center->report_configured,
            ],
            'dutyDoctor' => $this->dutyDoctor($center->duty_doctor_id),
            'patientCount' => $patientCount,
            'receiveConsultationPendingCount' => $pendingCount,
            'updatedAt' => now()->format('Y-m-d H:i:s'),
        ];
    }

    private function consultationQuery(int $centerId): Builder
    {
        return CtrReceiveConsultation::query()->where('center_id', $centerId);
    }

    /**
     * 值班医生；未配置或账号已删除时返回 null。
     *
     * @return array{id: string, name: string}|null
     */
    private function dutyDoctor(?int $dutyDoctorId): ?array
    {
        if ($dutyDoctorId === null) {
            return null;
        }

        $doctor = User::query()->where('id', $dutyDoctorId)->first(['id', 'name']);

        if ($doctor === null) {
            return null;
        }

        return ['id' => (string) $doctor->id, 'name' => $doctor->name];
    }
}