<?php

namespace App\Services\Consultation;

use App\Enums\Consultation\AssignmentStatus;
use App\Enums\Consultation\ConsultationSource;
use App\Enums\Consultation\ConsultationStatus;
use App\Enums\Consultation\MediaMode;
use App\Enums\Consultation\SlaStatus;
use App\Models\CstConsultation;
use App\Models\PatPatient;
use App\Models\User;
use App\Services\Consultation\Room\RoomClientInterface;
use App\Services\Message\ConsultationInviteNotifier;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 发起远程会诊（接口文档 4.3.2）。
 *
 * 编排顺序（顺序不能换）：
 *   1. 幂等判定：vehicle_id + event_id 命中未结束会诊 → 复用既有单，reused=true，
 *      并按同一 consultNo 重建房间（会诊室侧幂等），保证上次建房失败的会诊能恢复；
 *   2. 本地建单：先落库再调外部，会诊室按 consult_no 查不到会返回 404；
 *   3. 调会诊室建房：事务之外执行（HTTP 不进事务，避免长时间持锁）；
 *   4. 建房失败不回滚本地单：置 media_mode=PLACEHOLDER、rtc_sync_status=2 待重试，
 *      返回本地单并提示音视频未就绪。
 *
 * 房间字段唯一写入方是会诊室，本类只读回显，不回写。
 */
class ConsultationCreateService
{
    /**
     * 同车一键发起的复用时间窗（小时）。
     *
     * 复用语义是「同一次出车不重复建会诊」，而不是「这辆车永远只能有一个会诊」。
     * 没有时间窗时，一趟出车忘了结束会诊，这辆车此后每次一键发起都会命中旧单：
     * 现场表现是「换了专家发起，新专家收不到邀请」，实际邀请发给了旧单的目标医生。
     * 取 8 小时覆盖一个班次，跨班次即视为新的一次求助。
     */
    private const VEHICLE_REUSE_HOURS = 8;

    /**
     * 会诊编号唯一索引冲突时的重试次数（跨日回绕极小概率重号）
     */
    private const CONSULT_NO_MAX_ATTEMPTS = 3;

    public function __construct(
        private readonly ConsultationTargetResolver $targetResolver,
        private readonly ConsultNoGenerator $consultNoGenerator,
        private readonly RoomClientInterface $roomClient,
        private readonly ConsultationCreatePresenter $presenter,
        private readonly ConsultationInviteNotifier $inviteNotifier,
    ) {}

    /**
     * @param  array<string, mixed>  $input  已过校验的入参（snake_case）
     * @param  bool  $vehicleOnlyIdempotency  救护车一键发起：同车未结束即复用，不要求 event_id
     * @return array{data: array<string, mixed>, reused: bool, msg: string}
     */
    public function create(array $input, User $applicant, bool $vehicleOnlyIdempotency = false): array
    {
        $source = ConsultationSource::from((string) $input['source']);

        $reused = $this->findReusable($input, $vehicleOnlyIdempotency);

        if ($reused !== null) {
            Log::channel('business')->info('会诊发起命中幂等，复用未结束会诊', [
                'consultation_id' => $reused->id,
                'consult_no' => $reused->consult_no,
                'vehicle_id' => $reused->vehicle_id,
                'event_id' => $reused->event_id,
            ]);

            return $this->finish($reused, $this->openRoom($reused, $applicant, true));
        }

        $target = $this->targetResolver->resolve($input, $applicant, $source);
        $consultation = $this->persistOrReuse($input, $applicant, $source, $target, $vehicleOnlyIdempotency);

        if ($consultation['reused'] !== null) {
            return $this->finish(
                $consultation['reused'],
                $this->openRoom($consultation['reused'], $applicant, true)
            );
        }

        return $this->finish($consultation['created'], $this->openRoom($consultation['created'], $applicant));
    }

    /**
     * 收尾：投递会诊邀请站内消息后原样返回建房结果。
     *
     * 三个分支（新建 / 幂等复用 / 指定与未指定专家）都要走这里：
     * 建房失败也照发邀请 —— 房间可以重建，邀请晚到一步就等于没人接单。
     * 重复投递由 MessageDispatcher 的幂等挡住，此处不做判断。
     *
     * @param  array{data: array<string, mixed>, reused: bool, msg: string}  $result
     * @return array{data: array<string, mixed>, reused: bool, msg: string}
     */
    private function finish(CstConsultation $consultation, array $result): array
    {
        $this->inviteNotifier->notifyInvite($consultation, $this->targetDoctor($consultation));

        return $result;
    }

    /**
     * 取该会诊指定的专家（未指定返回 null，由通知类决定不投递）。
     */
    private function targetDoctor(CstConsultation $consultation): ?User
    {
        $doctorId = $consultation->target_doctor_id;

        if ($doctorId === null) {
            return null;
        }

        return User::query()->select(['id', 'name'])->find((int) $doctorId);
    }

    /**
     * 建房并回读会诊室写入的房间字段。
     *
     * 幂等复用分支同样要走这里：会诊室按 consultNo 幂等，重建是安全的；
     * 不重建的话，上次建房失败的会诊会永远停在 PLACEHOLDER。
     *
     * @return array{data: array<string, mixed>, reused: bool, msg: string}
     */
    private function openRoom(CstConsultation $consultation, User $applicant, bool $reused = false): array
    {
        $room = $this->roomClient->createRoom(
            (string) $consultation->consult_no,
            (string) $applicant->id,
            (string) $applicant->name,
            (string) $consultation->title
        );

        if (($room['ok'] ?? false) !== true) {
            $consultation->forceFill([
                'media_mode' => MediaMode::PLACEHOLDER->value,
                'rtc_sync_status' => 2,
            ])->save();

            Log::channel('business')->warning('会诊已建单但音视频未就绪', [
                'consultation_id' => $consultation->id,
                'consult_no' => $consultation->consult_no,
                'reason' => $room['error'] ?? null,
            ]);

            return [
                'data' => $this->presenter->present($this->reload($consultation), null, $reused),
                'reused' => $reused,
                'msg' => $reused
                    ? '同车同事件已有未结束的会诊，音视频未就绪，稍后可重新发起'
                    : '会诊单已创建，音视频未就绪，稍后可重新发起',
            ];
        }

        Log::channel('business')->info($reused ? '会诊发起命中幂等并复用房间' : '会诊发起成功', [
            'consultation_id' => $consultation->id,
            'consult_no' => $consultation->consult_no,
            'source' => $consultation->source,
        ]);

        return [
            'data' => $this->presenter->present($this->reload($consultation), $room['data'] ?? [], $reused),
            'reused' => $reused,
            'msg' => $reused ? '同车同事件已有未结束的会诊，已返回该会诊单' : '发起成功',
        ];
    }

    /**
     * 建单（含编号冲突重试）与并发幂等兜底。
     *
     * @param  array<string, mixed>  $target
     * @return array{created: ?CstConsultation, reused: ?CstConsultation}
     */
    private function persistOrReuse(
        array $input,
        User $applicant,
        ConsultationSource $source,
        array $target,
        bool $vehicleOnlyIdempotency = false
    ): array {
        for ($attempt = 1; $attempt <= self::CONSULT_NO_MAX_ATTEMPTS; $attempt++) {
            try {
                return [
                    'created' => DB::transaction(fn () => $this->insert($input, $applicant, $source, $target)),
                    'reused' => null,
                ];
            } catch (QueryException $e) {
                $existing = $this->isVehicleEventConflict($e->getMessage())
                    ? $this->findReusable($input, $vehicleOnlyIdempotency)
                    : null;

                if ($existing !== null) {
                    return ['created' => null, 'reused' => $existing];
                }

                if (! ConsultNoGenerator::isConsultNoConflict($e->getMessage())
                    || $attempt >= self::CONSULT_NO_MAX_ATTEMPTS) {
                    throw $e;
                }

                Log::channel('business')->warning('会诊编号冲突，重新取号', [
                    'attempt' => $attempt,
                    'vehicle_id' => $input['vehicle_id'] ?? null,
                    'event_id' => $input['event_id'] ?? null,
                ]);
            }
        }

        throw new \RuntimeException('会诊建单失败：会诊编号重复次数超过上限');
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, mixed>  $target
     */
    private function insert(array $input, User $applicant, ConsultationSource $source, array $target): CstConsultation
    {
        return CstConsultation::query()->create([
            'consult_no' => $this->consultNoGenerator->generate(),
            'title' => $this->buildTitle($input['title'] ?? null, $source, $target['patient']),
            'status' => ConsultationStatus::WAITING->value,
            'source' => $source->value,
            'biz_category' => 'CONSULT',
            'patient_id' => $target['patient']?->id,
            'event_id' => $this->id($input['event_id'] ?? null),
            'vehicle_id' => $this->id($input['vehicle_id'] ?? null),
            'applicant_id' => (int) $applicant->id,
            'applicant_org_id' => $this->id($applicant->org_id),
            'applicant_dept_id' => $this->id($applicant->dept_id),
            'target_org_id' => $target['orgId'],
            'target_dept_id' => $target['deptId'],
            'target_doctor_id' => $target['doctorId'],
            'queue_id' => $target['queue']?->id,
            'assignment_status' => AssignmentStatus::PENDING->value,
            'sla_deadline' => $target['slaDeadline'],
            'sla_status' => SlaStatus::NORMAL->value,
            // 建房前先占位：会诊室成功后会把 media_mode 改回 RTC、rtc_sync_status 置 1
            'media_mode' => MediaMode::PLACEHOLDER->value,
            'rtc_sync_status' => 0,
            'remark' => $input['remark'] ?? null,
            'version' => 0,
            'created_by' => (int) $applicant->id,
            'updated_by' => (int) $applicant->id,
        ]);
    }

    /**
     * 幂等键：同一车辆 + 同一事件，且会诊未结束。
     *
     * 只传 eventId 不做幂等（同一事件允许多次会诊），因此 vehicleId 必须存在。
     * 救护车一键发起允许没有事件，此时按「同车未结束即复用」兜底，避免连点建出两张单。
     *
     * @param  array<string, mixed>  $input
     */
    private function findReusable(array $input, bool $vehicleOnlyIdempotency = false): ?CstConsultation
    {
        $vehicleId = $this->id($input['vehicle_id'] ?? null);
        $eventId = $this->id($input['event_id'] ?? null);

        if ($vehicleId === null) {
            return null;
        }

        if (! $vehicleOnlyIdempotency && $eventId === null) {
            return null;
        }

        $query = CstConsultation::query()
            ->open()
            ->with(['dutyQueue', 'assignee:id,name'])
            ->where('vehicle_id', $vehicleId);

        if ($vehicleOnlyIdempotency) {
            // 一键发起只看「同班次内的同车会诊」，跨班次的僵尸单不再阻塞新发起
            $query->where('created_at', '>=', Carbon::now()->subHours(self::VEHICLE_REUSE_HOURS));
        } else {
            $query->where('event_id', $eventId);
        }

        return $query->orderByDesc('id')->first();
    }

    private function reload(CstConsultation $consultation): CstConsultation
    {
        return $consultation->fresh(['dutyQueue', 'assignee:id,name']) ?? $consultation;
    }

    /**
     * 标题自动生成：{来源中文名}-{患者姓名或患者编号}。
     */
    private function buildTitle(mixed $title, ConsultationSource $source, ?PatPatient $patient): string
    {
        $title = trim((string) $title);

        if ($title !== '') {
            return $title;
        }

        $who = $patient?->name ?? $patient?->patient_no;

        return $who === null ? $source->label().'远程会诊' : $source->label().'-'.$who;
    }

    private function isVehicleEventConflict(string $message): bool
    {
        return str_contains($message, 'uk_cst_consultation_vehicle_event');
    }

    private function id(mixed $value): ?int
    {
        return $value === null || $value === '' ? null : (int) $value;
    }
}
