<?php

namespace App\Http\Requests\GrassrootsMonitor;

use App\Http\Requests\BaseRequest;
use App\Http\Requests\Concerns\StandardPagination;

/**
 * 分类记录查询参数（接口文档 02 §4.6.4）。
 */
class GrassrootsMonitorAdmissionRecordsRequest extends BaseRequest
{
    use StandardPagination;

    /** 记录类型全集（接口文档：床位监护页与患者档案页页签的并集） */
    public const TYPES = [
        'NURSING', 'POSITION', 'MEDICATION', 'TRANSFUSION',
        'EXAM', 'TREATMENT', 'CATHETER', 'ASSIST',
    ];

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return array_merge($this->paginationRules(), [
            'type' => ['required', 'string', 'in:'.implode(',', self::TYPES)],
            'startAt' => ['nullable', 'date_format:Y-m-d H:i:s'],
            'endAt' => ['nullable', 'date_format:Y-m-d H:i:s'],
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge($this->paginationMessages(), [
            'type.required' => '记录类型必填',
            'type.in' => '记录类型取值不正确',
            'startAt.date_format' => 'startAt 格式须为 YYYY-MM-DD HH:MM:SS',
            'endAt.date_format' => 'endAt 格式须为 YYYY-MM-DD HH:MM:SS',
        ]);
    }
}
