<?php

namespace App\Http\Requests\Bed;

use App\Http\Requests\BaseRequest;
use App\Models\BedAlert;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

/**
 * 危重事件告警列表查询参数（接口文档 4.3.6）。
 *
 * 所有过滤条件均可选；status 只放开业务口径四值，
 * 真实库 CHECK 中的 ACCEPTED 等急救流程历史遗留值不作为筛选项。
 */
class BedAlertListRequest extends BaseRequest
{
    public function rules(): array
    {
        return array_merge([
            'deptId' => ['nullable', 'string', 'max:191'],
            'orgId' => ['nullable', 'string', 'max:191'],
            'level' => ['nullable', 'string', 'in:'.implode(',', [
                BedAlert::LEVEL_CRITICAL,
                BedAlert::LEVEL_MAJOR,
                BedAlert::LEVEL_MINOR,
            ])],
            'status' => ['nullable', 'string', 'in:'.implode(',', [
                BedAlert::STATUS_PENDING,
                BedAlert::STATUS_PROCESSING,
                BedAlert::STATUS_HANDLED,
                BedAlert::STATUS_IGNORED,
            ])],
            'startDate' => ['nullable', 'date_format:Y-m-d'],
            'endDate' => ['nullable', 'date_format:Y-m-d'],
        ], $this->paginationRules());
    }

    /**
     * endDate >= startDate 的关系校验放在 withValidator：
     * after_or_equal 在另一字段缺省时会误判失败，只有两端都传才比较。
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $startDate = $this->input('startDate');
            $endDate = $this->input('endDate');

            if ($startDate !== null && $endDate !== null
                && Carbon::parse($endDate)->lt(Carbon::parse($startDate))) {
                $validator->errors()->add('endDate', '结束日期不能早于开始日期');
            }
        });
    }

    public function messages(): array
    {
        return array_merge([
            'deptId.string' => '科室ID格式不正确',
            'deptId.max' => '科室ID长度不能超过191个字符',
            'orgId.string' => '机构ID格式不正确',
            'orgId.max' => '机构ID长度不能超过191个字符',
            'level.in' => '告警级别取值不正确',
            'status.in' => '告警状态取值不正确',
            'startDate.date_format' => '开始日期格式不正确，应为 YYYY-MM-DD',
            'endDate.date_format' => '结束日期格式不正确，应为 YYYY-MM-DD',
        ], $this->paginationMessages());
    }
}
