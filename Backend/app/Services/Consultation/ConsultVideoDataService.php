<?php

namespace App\Services\Consultation;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\BedAdmission;
use App\Models\ClinRecord;
use App\Models\ClinVital;
use App\Models\CstConsultation;
use App\Models\OrgDepartment;
use App\Models\PatPatient;
use Illuminate\Support\Carbon;

/**
 * 会诊室数据回调（/openapi/video/consults/{consultNo}/*）。
 *
 * 会诊室不持有患者数据，房间界面的患者面板与监护面板都转调这里取数：
 *   - patient         患者上下文（身份 + 住院信息 + 临床摘要）
 *   - vitals          最新一次监护体征快照
 *   - vitals/series   指定区间的体征趋势序列
 *
 * 会诊编号（consult_no）是唯一入口：会诊单 → 患者 → 住院/病历/体征。
 * 体征异常判定在本服务完成（阈值与 NEWS2 一致），会诊室只按结论展示。
 */
class ConsultVideoDataService
{
    /** 监护数据项与单位对齐会诊室契约（data_item 字典） */
    private const ITEM_UNITS = [
        'HR' => 'bpm',
        'RR' => '次/分',
        'NIBP_SYS' => 'mmHg',
        'NIBP_DIA' => 'mmHg',
        'SPO2' => '%',
        'TEMP' => '℃',
        'GCS' => '分',
    ];

    /**
     * 正常区间与异常判定：[正常下限, 正常上限]，
     * 低于下限取 LOW（再低一档取 CRITICAL），高于上限取 HIGH（再高一档取 CRITICAL）。
     */
    private const NORMAL_RANGE = [
        'HR' => [50, 100],
        'RR' => [12, 20],
        'SPO2' => [96, 100],
        'NIBP_SYS' => [100, 139],
        'NIBP_DIA' => [60, 89],
        'TEMP' => [36.1, 37.2],
    ];

    /** 会诊单不存在 */
    private const NOT_FOUND = '会诊单不存在';

    /**
     * 患者上下文。
     *
     * @return array<string, mixed>
     */
    public function patient(string $consultNo): array
    {
        $consultation = $this->consultation($consultNo);

        /** @var PatPatient|null $patient */
        $patient = $consultation->patient_id === null
            ? null
            : PatPatient::query()->find($consultation->patient_id);

        $admission = $this->admission($consultation->patient_id);
        $summary = $this->summary($consultation, $admission);

        return [
            'consultId' => $consultation->consult_no,
            'eventId' => $consultation->event_id === null ? null : (string) $consultation->event_id,
            'patient' => $patient === null ? null : $this->patientProfile($patient, $admission, $summary),
            'authScope' => [
                'packageId' => null,
                'fields' => $patient === null ? [] : array_keys($this->patientProfile($patient, $admission, $summary)),
                'expireAt' => null,
                'viewLimit' => null,
                'viewCount' => null,
                'masked' => false,
            ],
            'dataQuality' => [
                'flag' => $patient === null ? 'Q5' : 'Q0',
                'sourceSystem' => 'MAIN_SYSTEM',
                'updatedAt' => $this->isoTime(now()),
            ],
            'unavailableReason' => $patient === null ? 'NOT_FOUND' : null,
        ];
    }

    /**
     * 最新体征快照。
     *
     * @return array<string, mixed>
     */
    public function vitals(string $consultNo): array
    {
        $consultation = $this->consultation($consultNo);

        /** @var ClinVital|null $vital */
        $vital = $consultation->patient_id === null
            ? null
            : ClinVital::query()
                ->where('patient_id', $consultation->patient_id)
                ->orderByDesc('measured_at')
                ->first();

        $admission = $this->admission($consultation->patient_id);

        if ($vital === null) {
            return [
                'consultId' => $consultation->consult_no,
                'device' => [
                    'deviceId' => '',
                    'deviceName' => '',
                    'deviceType' => 'MONITOR',
                    'status' => 'OFFLINE',
                    'boundBedNo' => $admission?->bed_no,
                ],
                'collectedAt' => null,
                'receivedAt' => null,
                'latencySeconds' => null,
                'qualityFlag' => 'Q5',
                'sourceSystem' => 'MAIN_SYSTEM',
                'items' => [],
            ];
        }

        return [
            'consultId' => $consultation->consult_no,
            'device' => [
                'deviceId' => (string) ($vital->source_id ?? ''),
                'deviceName' => (string) ($vital->source ?? ''),
                'deviceType' => 'MONITOR',
                'status' => 'ONLINE',
                'boundBedNo' => $admission?->bed_no,
            ],
            'collectedAt' => $this->isoTime($vital->measured_at),
            'receivedAt' => $this->isoTime($vital->created_at),
            'latencySeconds' => $this->latencySeconds($vital),
            'qualityFlag' => 'Q0',
            'sourceSystem' => 'MAIN_SYSTEM',
            'items' => $this->items($vital),
        ];
    }

    /**
     * 体征趋势序列。
     *
     * @return array<string, mixed>
     */
    public function vitalsSeries(string $consultNo, ?string $from, ?string $to, int $intervalSeconds): array
    {
        $consultation = $this->consultation($consultNo);

        if ($consultation->patient_id === null) {
            return $this->emptySeries($consultation->consult_no, $intervalSeconds);
        }

        $toTime = $this->parseTime($to) ?? now();
        $fromTime = $this->parseTime($from) ?? $toTime->copy()->subMinutes(5);

        $rows = ClinVital::query()
            ->where('patient_id', $consultation->patient_id)
            ->where('measured_at', '>=', $fromTime)
            ->where('measured_at', '<=', $toTime)
            ->orderBy('measured_at')
            ->get();

        $points = $rows->map(function (ClinVital $vital) {
            $values = [];

            foreach ($this->items($vital) as $item) {
                $values[$item['item']] = $item['value'];
            }

            return [
                'at' => $this->isoTime($vital->measured_at),
                'values' => $values,
            ];
        })->values()->all();

        $codes = [];
        foreach ($rows as $row) {
            foreach ($this->items($row) as $item) {
                $codes[$item['item']] = true;
            }
        }

        return [
            'consultId' => $consultation->consult_no,
            'intervalSeconds' => $intervalSeconds,
            'items' => array_keys($codes),
            'points' => $points,
            'truncated' => false,
        ];
    }

    /**
     * 会诊单：按编号取（含软删外的正常数据）。
     */
    private function consultation(string $consultNo): CstConsultation
    {
        /** @var CstConsultation|null $consultation */
        $consultation = CstConsultation::query()
            ->where('consult_no', $consultNo)
            ->first();

        if ($consultation === null) {
            throw new BusinessException(self::NOT_FOUND, ResponseCode::DATA_NOT_FOUND, null, 404);
        }

        return $consultation;
    }

    /**
     * 在院记录：优先取未离院的一条。
     */
    private function admission(mixed $patientId): ?BedAdmission
    {
        if ($patientId === null) {
            return null;
        }

        /** @var BedAdmission|null $admission */
        $admission = BedAdmission::query()
            ->where('patient_id', $patientId)
            ->orderByRaw("case when status = 'ACTIVE' then 0 else 1 end")
            ->orderByDesc('admitted_at')
            ->first();

        return $admission;
    }

    /**
     * 患者身份与住院信息。
     *
     * @param  array<string, mixed>  $summary
     * @return array<string, mixed>
     */
    private function patientProfile(PatPatient $patient, ?BedAdmission $admission, array $summary): array
    {
        $deptName = $patient->dept_id === null
            ? null
            : OrgDepartment::query()->where('id', $patient->dept_id)->value('name');

        return [
            'patientId' => (string) $patient->id,
            'patientType' => $patient->patient_type,
            'name' => $patient->name,
            'nameMasked' => false,
            'gender' => match ($patient->gender) {
                'MALE' => 'M',
                'FEMALE' => 'F',
                default => 'U',
            },
            'age' => $patient->age === null ? -1 : (int) $patient->age,
            'ageUnit' => match ($patient->age_unit) {
                'MONTH' => 'M',
                'DAY' => 'D',
                default => 'Y',
            },
            'hospitalNo' => $patient->patient_no,
            'inpatientNo' => $admission?->admission_no,
            'visitNo' => $admission?->healthcare_record_no,
            'dept' => $deptName ?? ($admission?->dept_id === null ? null : OrgDepartment::query()->where('id', $admission->dept_id)->value('name')),
            'ward' => null,
            'bedNo' => $admission?->bed_no,
            'visitStatus' => $admission?->status,
            'admissionTime' => $this->isoTime($admission?->admitted_at),
            'summary' => $summary,
        ];
    }

    /**
     * 临床摘要：主诉/诊断/过敏/风险。
     *
     * @return array<string, mixed>
     */
    private function summary(CstConsultation $consultation, ?BedAdmission $admission): array
    {
        $chiefComplaint = $consultation->patient_id === null
            ? null
            : ClinRecord::query()
                ->where('patient_id', $consultation->patient_id)
                ->when($consultation->event_id !== null, fn ($q) => $q->where('event_id', $consultation->event_id))
                ->whereNotNull('chief_complaint')
                ->orderByDesc('occurred_at')
                ->value('chief_complaint');

        $diagnosis = $admission?->diagnosis;

        if ($diagnosis === null && $consultation->patient_id !== null) {
            $diagnosis = ClinRecord::query()
                ->where('patient_id', $consultation->patient_id)
                ->when($consultation->event_id !== null, fn ($q) => $q->where('event_id', $consultation->event_id))
                ->whereNotNull('diagnosis')
                ->orderByDesc('occurred_at')
                ->value('diagnosis');
        }

        $allergy = $admission?->allergy_history;

        if ($allergy === null && $consultation->patient_id !== null) {
            $allergy = PatPatient::query()
                ->where('id', $consultation->patient_id)
                ->value('allergy_history');
        }

        return [
            'diagnosis' => $diagnosis,
            'chiefComplaint' => $chiefComplaint,
            'allergy' => $allergy,
            'riskLevel' => $admission?->severity,
            'statusNote' => $consultation->status,
        ];
    }

    /**
     * 一条体征记录拆成契约数据项。
     *
     * @return array<int, array<string, mixed>>
     */
    private function items(ClinVital $vital): array
    {
        $raw = [
            'HR' => $vital->hr,
            'RR' => $vital->rr,
            'NIBP_SYS' => $vital->sbp,
            'NIBP_DIA' => $vital->dbp,
            'SPO2' => $vital->spo2,
            'TEMP' => $vital->temp === null ? null : (float) $vital->temp,
            'GCS' => $vital->consciousness,
        ];

        $items = [];

        foreach ($raw as $code => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $numeric = is_numeric($value) ? (float) $value : null;
            [$abnormal, $abnormalType] = $this->judge($code, $value, $numeric);

            $items[] = [
                'item' => $code,
                'value' => $numeric,
                'unit' => self::ITEM_UNITS[$code] ?? '',
                'abnormal' => $abnormal,
                'abnormalType' => $abnormalType,
            ];
        }

        return $items;
    }

    /**
     * 异常判定：数值项按正常区间，意识项按是否清醒。
     *
     * @return array{0: bool, 1: ?string}
     */
    private function judge(string $code, mixed $value, ?float $numeric): array
    {
        if ($code === 'GCS') {
            return $value === 'ALERT' ? [false, null] : [true, 'CRITICAL'];
        }

        if ($numeric === null || ! isset(self::NORMAL_RANGE[$code])) {
            return [false, null];
        }

        [$low, $high] = self::NORMAL_RANGE[$code];

        if ($numeric < $low) {
            return [true, $numeric < $low * 0.8 ? 'CRITICAL' : 'LOW'];
        }

        if ($numeric > $high) {
            return [true, $numeric > $high * 1.2 ? 'CRITICAL' : 'HIGH'];
        }

        return [false, null];
    }

    /**
     * 采集到入库的延迟秒数。
     */
    private function latencySeconds(ClinVital $vital): ?int
    {
        if ($vital->measured_at === null || $vital->created_at === null) {
            return null;
        }

        return (int) $vital->measured_at->diffInSeconds($vital->created_at);
    }

    /**
     * @return array<string, mixed>
     */
    private function emptySeries(string $consultNo, int $intervalSeconds): array
    {
        return [
            'consultId' => $consultNo,
            'intervalSeconds' => $intervalSeconds,
            'items' => [],
            'points' => [],
            'truncated' => false,
        ];
    }

    private function parseTime(?string $value): ?Carbon
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * 时间统一输出 ISO-8601 带时区，会诊室按此解析。
     */
    private function isoTime(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return Carbon::parse($value)->format('Y-m-d\TH:i:sP');
    }
}
