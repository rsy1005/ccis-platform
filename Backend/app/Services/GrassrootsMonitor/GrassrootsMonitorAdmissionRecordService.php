<?php

namespace App\Services\GrassrootsMonitor;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Http\Requests\GrassrootsMonitor\GrassrootsMonitorAdmissionRecordsRequest;
use App\Models\BedAdmission;
use App\Models\SysAttachment;
use App\Support\PageResult;
use Illuminate\Support\Facades\DB;

/**
 * 分类记录查询服务（接口文档 02 §4.6.4）。
 *
 * 按类型分页查询住院记录（clin_record.record_type），按页签懒加载；
 * 附件取 sys_attachment（biz_type=CLIN_RECORD）的 OSS 公共读 URL。
 */
class GrassrootsMonitorAdmissionRecordService
{
    /** 记录附件的业务类型（sys_attachment.biz_type） */
    private const ATTACHMENT_BIZ_TYPE = 'CLIN_RECORD';

    /**
     * @return array<string, mixed>
     */
    public function list(string $admissionId, GrassrootsMonitorAdmissionRecordsRequest $request): array
    {
        $this->ensureAdmission($admissionId);

        $pagination = $request->paginationData();

        $paginator = DB::table('clin_record')
            ->where('admission_id', $admissionId)
            ->where('record_type', $request->input('type'))
            ->when($request->input('startAt') !== null, fn ($q) => $q->where('occurred_at', '>=', $request->input('startAt')))
            ->when($request->input('endAt') !== null, fn ($q) => $q->where('occurred_at', '<=', $request->input('endAt')))
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->paginate($pagination['pageSize'], ['*'], 'pageNum', $pagination['pageNum']);

        $result = PageResult::from($paginator);
        $result['list'] = collect($paginator->items())->map(fn (object $row): array => $this->item($row))->all();

        return $result;
    }

    /**
     * 校验住院记录存在，不存在走 404。
     */
    private function ensureAdmission(string $admissionId): void
    {
        $exists = BedAdmission::query()->whereKey($admissionId)->exists();

        if (! $exists) {
            // 构造器默认 httpStatus=400，数据不存在需显式传 404 映射
            throw new BusinessException('住院记录不存在', ResponseCode::DATA_NOT_FOUND, null, ResponseCode::DATA_NOT_FOUND->httpStatus());
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function item(object $row): array
    {
        return [
            'id' => (string) $row->id,
            'type' => $row->record_type,
            'time' => $row->occurred_at !== null ? date('Y-m-d H:i:s', strtotime($row->occurred_at)) : null,
            'content' => $row->content,
            'operator' => $row->operator_name,
            'unit' => $row->unit,
            'attachmentUrls' => $this->attachmentUrls((int) $row->id),
        ];
    }

    /**
     * 附件 OSS 公共读 URL 列表。
     *
     * @return array<int, string>
     */
    private function attachmentUrls(int $recordId): array
    {
        return SysAttachment::query()
            ->where('biz_type', self::ATTACHMENT_BIZ_TYPE)
            ->where('biz_id', $recordId)
            ->orderBy('created_at')
            ->orderBy('id')
            ->pluck('url')
            ->all();
    }
}
