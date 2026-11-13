<?php

namespace App\Http\Requests\FiveCenters;

use App\Http\Requests\BaseRequest;
use App\Http\Requests\Concerns\ValidatesRouteId;
use App\Models\CtrCenter;
use App\Models\CtrReceiveConsultation;
use Illuminate\Validation\Rule;

/**
 * 获取接收会诊列表请求（接口文档 02 §4.5.3）。
 */
class FiveCentersReceiveConsultationListRequest extends BaseRequest
{
    use ValidatesRouteId;

    protected function prepareForValidation(): void
    {
        foreach (['status', 'source'] as $key) {
            $value = $this->input($key);

            if (is_string($value)) {
                $this->merge([$key => strtoupper($value)]);
            }
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return array_merge([
            'code' => ['required', Rule::in(CtrCenter::CENTER_CODES)],
            'status' => ['nullable', 'in:'.implode(',', [
                CtrReceiveConsultation::STATUS_PENDING,
                CtrReceiveConsultation::STATUS_PROCESSING,
                CtrReceiveConsultation::STATUS_PROCESSED,
            ])],
            'source' => ['nullable', 'in:'.implode(',', [
                CtrReceiveConsultation::SOURCE_AMBULANCE,
                CtrReceiveConsultation::SOURCE_GRASSROOTS,
            ])],
            'keyword' => ['nullable', 'string', 'max:191'],
            'startDate' => ['nullable', 'date_format:Y-m-d'],
            'endDate' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:startDate'],
        ], $this->paginationRules());
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge([
            'code.required' => '中心编码不能为空',
            'code.in' => '中心编码取值不正确',
            'status.in' => '会诊状态取值不正确',
            'source.in' => '会诊来源取值不正确',
            'keyword.string' => '关键字格式不正确',
            'keyword.max' => '关键字长度不能超过191个字符',
            'startDate.date_format' => '开始日期格式为 YYYY-MM-DD',
            'endDate.date_format' => '结束日期格式为 YYYY-MM-DD',
            'endDate.after_or_equal' => '结束日期不能早于开始日期',
        ], $this->paginationMessages());
    }
}