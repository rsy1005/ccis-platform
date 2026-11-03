<?php

namespace App\Http\Requests\Consultation;

use App\Enums\Consultation\AssignmentStatus;
use App\Enums\Consultation\ConsultationSource;
use App\Enums\Consultation\ConsultationStatus;
use App\Http\Requests\BaseRequest;
use App\Rules\Id;
use Illuminate\Validation\Rule;

/**
 * 会诊单列表查询（接口文档 4.3.1）。
 *
 * 只做参数校验与取值归一，不做任何查询；筛选列名转换（camel → snake）
 * 也放在这里，Service 收原始列名、不再关心入参风格。
 */
class ConsultationListRequest extends BaseRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return array_merge($this->paginationRules(), [
            'status' => ['nullable', Rule::enum(ConsultationStatus::class)],
            'source' => ['nullable', Rule::enum(ConsultationSource::class)],
            'assignmentStatus' => ['nullable', Rule::enum(AssignmentStatus::class)],
            'scope' => ['nullable', Rule::in(['PENDING', 'MINE', 'ALL'])],
            'hospitalId' => ['nullable', new Id],
            'deptId' => ['nullable', new Id],
            'patientId' => ['nullable', new Id],
            'queueId' => ['nullable', new Id],
            'keyword' => ['nullable', 'string', 'max:100'],
            'waitingOver' => ['nullable'],
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge($this->paginationMessages(), [
            'status.Illuminate\Validation\Rules\Enum' => '会诊状态取值非法',
            'source.Illuminate\Validation\Rules\Enum' => '会诊来源取值非法',
            'assignmentStatus.Illuminate\Validation\Rules\Enum' => '承接状态取值非法',
            'scope.in' => 'scope 仅支持 PENDING / MINE / ALL',
            'keyword.max' => '关键字最多 100 个字符',
        ]);
    }

    /**
     * 传给 Service 的筛选条件（snake_case 列名口径）。
     *
     * @return array<string, mixed>
     */
    public function filters(): array
    {
        return [
            'status' => $this->input('status'),
            'source' => $this->input('source'),
            'assignment_status' => $this->input('assignmentStatus'),
            'scope' => $this->input('scope') ?: 'PENDING',
            'hospital_id' => $this->input('hospitalId'),
            'dept_id' => $this->input('deptId'),
            'patient_id' => $this->input('patientId'),
            'queue_id' => $this->input('queueId'),
            'keyword' => $this->keyword(),
            // 前端传 "true" / true / 1 都要认，交给 Request::boolean 统一转换
            'waiting_over' => $this->boolean('waitingOver'),
        ];
    }
}
