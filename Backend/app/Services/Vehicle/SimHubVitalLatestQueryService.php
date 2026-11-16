<?php

namespace App\Services\Vehicle;

use App\Models\EmsAmbulance;
use App\Models\ClinVital;
use App\Models\EmsDispatchTask;
use App\Models\PatPatient;
use App\Services\Simhub\SimHubClient;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * 车载监护最新一条（M-01 GET，主系统调用模拟器接口文档 §5.6）。
 *
 * 回源后按 source_id 幂等写入 clin_vital：source=VEHICLE、
 * source_system=SIMHUB；patientId 经 hip_patient_id 反查本地患者，
 * 解析不到不入库并记 warning；taskId 经 ext_task_no 反查 event_id。
 * 模拟器返回 404（车辆未绑定患者）按空状态处理，data 为 null。
 */
class SimHubVitalLatestQueryService
{
    public const SOURCE = 'VEHICLE';

    public const SOURCE_SYSTEM = 'SIMHUB';

    public function __construct(
        private readonly SimHubClient $client,
        private readonly SimHubVehicleContextResolver $vehicles,
    ) {}

    /**
     * @return array<string, mixed>|null 模拟器 M-01 原始 data；无数据返回 null
     */
    public function get(string $vehicleId): ?array
    {
        /** @var EmsAmbulance $vehicle */
        $vehicle = $this->vehicles->vehicle($vehicleId);

        $deviceCode = $this->vehicles->deviceCode($vehicle);

        $data = $this->client->latestVital($vehicle->vehicle_code, $deviceCode);

        if ($data === null) {
            return null;
        }

        $this->persist($vehicle, $data, $deviceCode);

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function persist(EmsAmbulance $vehicle, array $data, string $deviceCode): void
    {
        $sourceId = trim((string) ($data['sourceId'] ?? ''));

        if ($sourceId === '') {
            Log::channel('business')->warning('车载监护缺少 sourceId，跳过入库', [
                'vehicle_id' => (string) $vehicle->id,
                'device_code' => $deviceCode,
            ]);

            return;
        }

        // 幂等：同一来源系统 + 来源记录号只落一次
        if (ClinVital::query()
            ->where('source_system', self::SOURCE_SYSTEM)
            ->where('source_id', $sourceId)
            ->exists()) {
            return;
        }

        $hipPatientId = trim((string) ($data['patientId'] ?? ''));

        if ($hipPatientId === '') {
            Log::channel('business')->warning('车载监护缺少 patientId，跳过入库', [
                'vehicle_id' => (string) $vehicle->id,
                'source_id' => $sourceId,
            ]);

            return;
        }

        $patientId = PatPatient::query()->where('hip_patient_id', $hipPatientId)->value('id');

        if ($patientId === null) {
            Log::channel('business')->warning('车载监护患者未关联本地档案，跳过入库', [
                'vehicle_id' => (string) $vehicle->id,
                'device_code' => $deviceCode,
                'hip_patient_id' => $hipPatientId,
                'source_id' => $sourceId,
            ]);

            return;
        }

        $measuredAt = trim((string) ($data['measuredAt'] ?? ''));

        if ($measuredAt === '') {
            Log::channel('business')->warning('车载监护缺少 measuredAt，跳过入库', [
                'vehicle_id' => (string) $vehicle->id,
                'source_id' => $sourceId,
            ]);

            return;
        }

        $taskId = trim((string) ($data['taskId'] ?? ''));
        $eventId = $taskId === ''
            ? null
            : EmsDispatchTask::query()->where('ext_task_no', $taskId)->value('event_id');

        ClinVital::query()->create([
            'patient_id' => $patientId,
            'event_id' => $eventId,
            'measured_at' => Carbon::parse($measuredAt),
            'hr' => $data['hr'] ?? null,
            'rr' => $data['rr'] ?? null,
            'spo2' => $data['spo2'] ?? null,
            'temp' => $data['temp'] ?? null,
            'sbp' => $data['sbp'] ?? null,
            'dbp' => $data['dbp'] ?? null,
            'oxygen_therapy' => array_key_exists('oxygenTherapy', $data) && $data['oxygenTherapy'] !== null
                ? (bool) $data['oxygenTherapy']
                : null,
            'source' => self::SOURCE,
            'source_system' => self::SOURCE_SYSTEM,
            'source_id' => $sourceId,
        ]);

        Log::channel('business')->info('车载监护已入库', [
            'vehicle_id' => (string) $vehicle->id,
            'device_code' => $deviceCode,
            'source_id' => $sourceId,
            'patient_id' => (string) $patientId,
        ]);
    }
}
