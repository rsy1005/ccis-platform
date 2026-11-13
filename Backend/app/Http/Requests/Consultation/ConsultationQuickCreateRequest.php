<?php

namespace App\Http\Requests\Consultation;

use App\Http\Requests\BaseRequest;
use App\Rules\Id;

/**
 * 救护车一键发起远程会诊。
 *
 * 只收车辆与专家两个必填项：来源固定 AMBULANCE，事件/患者由服务端按车辆补全。
 * 申请人三要素一律取当前登录用户，不在本 Request 中出现。
 */
class ConsultationQuickCreateRequest extends BaseRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'vehicleId' => ['required', new Id('车辆ID格式不正确')],
            'targetDoctorId' => ['required', new Id('会诊专家ID格式不正确')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'vehicleId.required' => '车辆不能为空',
            'targetDoctorId.required' => '会诊专家不能为空',
        ];
    }
}
