<?php

namespace App\Services\EmergencyDispatch\Patient;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\PatPatient;
use App\Support\Context\RequestContext;
use App\Support\Security\Masker;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 患者信息修改（PUT /api/v1/patients/{id}，接口文档 01 §4.4.3）。
 *
 * 字段白名单，仅更新传入字段；不允许修改临床字段；
 * 已关联正式档案的临时患者身份字段只读（差异清单 04）；
 * 证件号变更重新查重；写审计日志。
 */
class PatientUpdateService
{
    /** 身份字段：关联正式档案后转只读 */
    private const IDENTITY_FIELDS = ['name', 'gender', 'birthDate', 'idCardNo'];

    /**
     * @param  array<string, mixed>  $data  已校验入参（含路径 id）
     * @return array<string, mixed>
     */
    public function update(array $data): array
    {
        return DB::transaction(function () use ($data) {
            /** @var PatPatient $patient */
            $patient = PatPatient::query()->lockForUpdate()->find($data['id']);

            if ($patient === null) {
                throw new BusinessException('患者不存在', ResponseCode::DATA_NOT_FOUND);
            }

            // 乐观锁：传入 version 与当前不一致时拒绝
            if (isset($data['version']) && (int) $data['version'] !== (int) $patient->version) {
                throw new BusinessException('数据已被他人修改，请刷新后重试', ResponseCode::DATA_VERSION_CONFLICT);
            }

            if ($patient->identity_status === 'LINKED') {
                $touched = array_values(array_intersect(
                    $this->presentKeys($data),
                    self::IDENTITY_FIELDS
                ));

                if ($touched !== []) {
                    throw new BusinessException(
                        '身份已关联正式档案，如需修改请在正式档案更正后重新同步',
                        ResponseCode::DATA_VALIDATION_FAILED
                    );
                }
            }

            $updates = $this->buildUpdates($data, $patient);

            if ($updates !== []) {
                // 证件号变更：重新查重
                if (array_key_exists('id_card_no', $updates)) {
                    $this->assertIdCardAvailable($updates['id_card_no'], $patient->id);
                }

                $updates['version'] = (int) $patient->version + 1;
                $updates['updated_by'] = RequestContext::userId();

                $patient->fill($updates)->save();
            }

            Log::channel('business')->info('患者信息修改', [
                'patient_id' => $patient->id,
                'fields' => array_keys($updates),
            ]);

            return $this->present($patient->refresh());
        });
    }

    /**
     * 只取本次传入的字段（present 键 → 列名）。
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function buildUpdates(array $data, PatPatient $patient): array
    {
        $map = [
            'name' => 'name',
            'gender' => 'gender',
            'birthDate' => 'birth_date',
            'age' => 'age',
            'ageUnit' => 'age_unit',
            'phone' => 'phone',
            'idCardNo' => 'id_card_no',
            'address' => 'address',
            'contactName' => 'contact_name',
            'contactPhone' => 'contact_phone',
            'focus' => 'focus',
            'remark' => 'remark',
        ];

        $updates = [];

        foreach ($map as $key => $column) {
            if (array_key_exists($key, $data)) {
                $updates[$column] = $data[$key];
            }
        }

        if (array_key_exists('id_card_no', $updates)) {
            $value = trim((string) $updates['id_card_no']);
            $updates['id_card_no'] = $value === '' ? null : $value;
            $updates['id_card_last4'] = $value === '' ? null : mb_substr($value, -4);
        }

        return $updates;
    }

    private function assertIdCardAvailable(?string $idCardNo, int $patientId): void
    {
        $idCardNo = trim((string) $idCardNo);

        if ($idCardNo === '') {
            return;
        }

        $exists = PatPatient::query()
            ->where('id_card_no', $idCardNo)
            ->where('id', '!=', $patientId)
            ->exists();

        if ($exists) {
            throw new BusinessException('该证件号已存在其他患者档案', ResponseCode::DATA_DUPLICATED);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function present(PatPatient $patient): array
    {
        return [
            'id' => (string) $patient->id,
            'patientNo' => $patient->patient_no,
            'name' => $patient->name,
            'gender' => $patient->gender,
            'age' => $patient->age,
            'ageUnit' => $patient->age_unit,
            'phone' => Masker::phone($patient->phone),
            'idCardLast4' => $patient->id_card_last4,
            'address' => $patient->address,
            'focus' => (bool) $patient->focus,
            'version' => (int) $patient->version,
            'updatedAt' => $patient->updated_at?->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * 本次请求实际传入的驼峰键（排除路径 id 与 version）。
     *
     * @param  array<string, mixed>  $data
     * @return array<int, string>
     */
    private function presentKeys(array $data): array
    {
        return array_values(array_diff(array_keys($data), ['id', 'version']));
    }
}
