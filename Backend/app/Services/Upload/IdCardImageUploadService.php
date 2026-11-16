<?php

namespace App\Services\Upload;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\SysFile;
use App\Support\Context\RequestContext;
use App\Support\Storage\StorageKey;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * 证件图片上传（POST /api/v1/uploads/id-card）。
 *
 * 落 OSS（filesystems.oss，S3 兼容驱动）并登记 sys_file 主档；
 * 返回 imageUrl 直接作为 4.4.4 证件 OCR 识别的 imageUrl 请求参数。
 * 上传接口不做业务绑定，业务引用（sys_attachment）由后续业务接口登记。
 */
class IdCardImageUploadService
{
    /** 证件照业务类型（sys_file.biz_type / OSS 目录前缀） */
    private const BIZ_TYPE = 'ID_CARD';

    /**
     * 存储并登记证件图片。
     *
     * @return array<string, mixed>
     */
    public function store(UploadedFile $file): array
    {
        if ((string) config('filesystems.disks.oss.bucket', '') === '') {
            throw new BusinessException('对象存储未配置，请联系管理员', ResponseCode::CONFIG_ERROR);
        }

        $key = StorageKey::make(self::BIZ_TYPE, StorageKey::extensionOf($file->getClientOriginalName()));

        $stream = fopen((string) $file->getRealPath(), 'rb');

        if ($stream === false) {
            throw new BusinessException('证件图片读取失败，请重新上传', ResponseCode::OSS_UPLOAD_FAILED);
        }

        try {
            // public 可见性：OCR 服务需要经公网 URL 直接拉取图片
            Storage::disk('oss')->put($key, $stream, 'public');
            $url = Storage::disk('oss')->url($key);
        } catch (Throwable $e) {
            Log::channel('business')->error('证件图片上传 OSS 失败', [
                'trace_id' => RequestContext::traceId(),
                'original_name' => $file->getClientOriginalName(),
                'error' => $e->getMessage(),
            ]);

            throw new BusinessException('证件图片上传失败，请稍后重试', ResponseCode::OSS_UPLOAD_FAILED);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }

        try {
            $record = SysFile::query()->create([
                'biz_type' => self::BIZ_TYPE,
                'storage_key' => $key,
                'url' => $url,
                'original_name' => mb_substr($file->getClientOriginalName() ?? '', 0, 255),
                'size_bytes' => (int) $file->getSize(),
                'content_type' => (string) $file->getMimeType(),
                'uploader_id' => RequestContext::userId(),
                'org_id' => $this->operatorOrgId(),
                'created_at' => now(),
            ]);
        } catch (Throwable $e) {
            // 对象已写入但主档登记失败：回删对象，避免存储里留下无主文件
            try {
                Storage::disk('oss')->delete($key);
            } catch (Throwable) {
                // 回删失败不覆盖原始异常，交由异常日志追踪
            }

            Log::channel('exception')->error('证件图片登记失败', [
                'trace_id' => RequestContext::traceId(),
                'storage_key' => $key,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }

        Log::channel('business')->info('证件图片上传成功', [
            'trace_id' => RequestContext::traceId(),
            'file_id' => $record->id,
            'storage_key' => $key,
        ]);

        return [
            'imageUrl' => $url,
            'fileId' => (string) $record->id,
            'originalName' => $record->original_name,
            'sizeBytes' => (int) $record->size_bytes,
            'contentType' => $record->content_type,
        ];
    }

    /**
     * 上传人所属机构（用于按机构审计），取不到时留空。
     */
    private function operatorOrgId(): ?int
    {
        $userId = RequestContext::userId();

        if ($userId === null) {
            return null;
        }

        $orgId = DB::table('sys_user')
            ->where('id', $userId)
            ->whereNull('deleted_at')
            ->value('org_id');

        return $orgId !== null ? (int) $orgId : null;
    }
}
