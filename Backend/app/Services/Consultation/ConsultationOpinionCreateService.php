<?php

namespace App\Services\Consultation;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\CstConsultation;
use App\Models\CstOpinion;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * 提交过程意见（接口文档 4.3.13）。
 *
 * 只追加不修改：一条意见一行，记录人取当前登录用户并留姓名快照；
 * 外部会诊室不写本表。content 与 voiceUrl 至少一项非空，
 * 空白文本（trim 后为空）按未提交处理。
 */
class ConsultationOpinionCreateService
{
    public function __construct(
        private readonly ConsultationOpinionPresenter $presenter,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function create(int $consultationId, ?string $content, ?string $voiceUrl, User $operator): array
    {
        if (!$this->assertExists($consultationId)) {
            throw new BusinessException('会诊单不存在', ResponseCode::DATA_NOT_FOUND, null, 404);
        }

        if ($content === null && $voiceUrl === null) {
            throw new BusinessException('意见内容与语音至少提交一项', ResponseCode::PARAM_ERROR, null, 422);
        }

        $opinion = CstOpinion::query()->create([
            'consultation_id' => $consultationId,
            'content' => $content,
            'voice_url' => $voiceUrl,
            'recorder_id' => (int) $operator->id,
            'recorder_name' => $operator->name,
            'recorded_at' => Carbon::now(),
        ]);

        Log::channel('business')->info('会诊过程意见已提交', [
            'consultation_id' => $consultationId,
            'opinion_id' => $opinion->id,
            'has_content' => $content !== null,
            'has_voice' => $voiceUrl !== null,
        ]);

        return $this->presenter->present($opinion);
    }

    private function assertExists(int $consultationId): bool
    {
        return CstConsultation::query()->whereKey($consultationId)->exists();
    }
}
