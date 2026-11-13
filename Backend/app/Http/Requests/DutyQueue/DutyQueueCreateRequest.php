<?php

namespace App\Http\Requests\DutyQueue;

use App\Enums\Consultation\ConsultationSource;
use App\Http\Requests\BaseRequest;
use App\Rules\Id;
use Illuminate\Validation\Rule;

/**
 * 新增值班队列（接口文档 4.3.27）。
 *
 * name / orgId 必填；deptId 选填（机构级队列为空）；
 * source 默认 ALL；confirmLimitMinutes 默认 30；
 * shifts 为班次快照，创建时整体写入。
 */
class DutyQueueCreateRequest extends BaseRequest
{
    /**
     * 班次时间格式。
     */
    public const AT_FORMAT = 'Y-m-d H:i:s';

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:128'],
            'orgId' => ['required', new Id],
            'deptId' => ['nullable', new Id],
            'source' => ['nullable', Rule::in([...ConsultationSource::values(), 'ALL'])],
            'confirmLimitMinutes' => ['nullable', 'integer', 'min:1', 'max:1440'],
            'fallbackDoctorId' => ['nullable', new Id],
            'adminUserIds' => ['nullable', 'array'],
            'adminUserIds.*' => [new Id],
            'shifts' => ['nullable', 'array'],
            'shifts.*.shiftType' => ['required_with:shifts', Rule::in(['DAY', 'NIGHT', 'MIDDLE', 'FULL'])],
            'shifts.*.startAt' => ['required_with:shifts', 'string', 'date_format:'.self::AT_FORMAT],
            'shifts.*.endAt' => ['required_with:shifts', 'string', 'date_format:'.self::AT_FORMAT],
            'shifts.*.userIds' => ['required_with:shifts', 'array', 'min:1'],
            'shifts.*.userIds.*' => [new Id],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => '队列名称不能为空',
            'name.max' => '队列名称最多 128 个字符',
            'orgId.required' => '机构 ID 不能为空',
            'source.in' => '承接来源范围取值非法',
            'confirmLimitMinutes.min' => '应接单时限不能小于 1 分钟',
            'confirmLimitMinutes.max' => '应接单时限不能超过 1440 分钟',
            'shifts.*.shiftType.in' => '班次类型取值非法',
            'shifts.*.startAt.date_format' => '班次开始时间格式应为 YYYY-MM-DD HH:mm:ss',
            'shifts.*.endAt.date_format' => '班次结束时间格式应为 YYYY-MM-DD HH:mm:ss',
            'shifts.*.endAt.after' => '班次结束时间必须晚于开始时间',
            'shifts.*.userIds.min' => '班次至少需要一名当班人员',
        ];
    }

    /**
     * 传给 Service 的入参（snake_case 列名口径）。
     *
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        return [
            'name' => trim((string) $this->validated('name')),
            'org_id' => (int) $this->validated('orgId'),
            'dept_id' => $this->id($this->validated('deptId')),
            'source' => $this->validated('source') ?? 'ALL',
            'confirm_limit_minutes' => (int) ($this->validated('confirmLimitMinutes') ?? 30),
            'fallback_doctor_id' => $this->id($this->validated('fallbackDoctorId')),
            'admin_user_ids' => $this->adminUserIds(),
            'shifts' => $this->shifts(),
        ];
    }

    /**
     * 管理员 ID 数组（去重）。
     *
     * @return array<int, int>
     */
    public function adminUserIds(): array
    {
        $ids = $this->validated('adminUserIds') ?? [];

        return array_values(array_unique(array_map('intval', $ids)));
    }

    /**
     * 班次快照。
     *
     * @return array<int, array{shift_type: string, start_at: string, end_at: string, user_ids: array<int, int>}>
     */
    public function shifts(): array
    {
        $shifts = $this->validated('shifts') ?? [];

        return array_map(fn (array $shift) => [
            'shift_type' => (string) $shift['shiftType'],
            'start_at' => (string) $shift['startAt'],
            'end_at' => (string) $shift['endAt'],
            'user_ids' => array_values(array_unique(array_map('intval', $shift['userIds'] ?? []))),
        ], $shifts);
    }

    private function id(mixed $value): ?int
    {
        return $value === null || $value === '' ? null : (int) $value;
    }
}
