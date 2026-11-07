<?php

namespace Tests\Support;

use App\Models\CstConsultation;
use App\Models\CstOpinion;
use App\Models\CstParticipant;
use App\Models\EmsAmbulance;
use App\Models\OrgDepartment;
use App\Models\OrgOrganization;
use App\Models\PatPatient;
use App\Models\SysDutyQueue;
use App\Models\SysDutyShift;
use App\Models\User;
use App\Services\Consultation\ConsultNoGenerator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * 会诊用例的数据夹具。
 *
 * 用例共用测试库中已由用户建好的表结构，这里只造业务数据，不建表、不改结构。
 * 机构/科室/用户/队列都按「最小必填」构造，避免用例里塞一堆无关字段。
 */
trait ConsultationFixtures
{
    private int $fixtureSeq = 0;

    protected function makeOrg(string $name = '华西医院'): OrgOrganization
    {
        $seq = ++$this->fixtureSeq;

        return OrgOrganization::query()->create([
            'org_code' => 'ORG'.str_pad((string) $seq, 5, '0', STR_PAD_LEFT),
            'name' => $name,
            'type' => 'HOSPITAL',
            'level' => 'CITY',
        ]);
    }

    protected function makeDept(OrgOrganization $org, string $name = '急诊科'): OrgDepartment
    {
        return OrgDepartment::query()->create([
            'org_id' => $org->id,
            'name' => $name,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function makeUser(array $attributes = []): User
    {
        $seq = ++$this->fixtureSeq;

        return User::query()->create(array_merge([
            'login_name' => 'user'.$seq,
            'password_hash' => 'not-used-in-tests',
            'name' => '医生'.$seq,
            'phone' => '13800138000',
            'status' => 'ENABLED',
        ], $attributes));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function makeQueue(OrgOrganization $org, ?OrgDepartment $dept, array $attributes = []): SysDutyQueue
    {
        $seq = ++$this->fixtureSeq;

        return SysDutyQueue::query()->create(array_merge([
            'name' => $org->name.'·调度队列'.$seq,
            'org_id' => $org->id,
            'dept_id' => $dept?->id,
            'source' => 'ALL',
            'confirm_limit_minutes' => 30,
            'enabled' => true,
        ], $attributes));
    }

    /**
     * 可接单的值班队列：带兜底值班医生。
     *
     * 队列既无兜底医生又无当班人员时视为不可用（接口文档 4.3.26），
     * 这种队列发起会诊直接 422 40020。用例要走到「未指定医生」分支时用这个。
     *
     * @param  array<string, mixed>  $attributes
     */
    protected function makeUsableQueue(
        OrgOrganization $org,
        ?OrgDepartment $dept,
        array $attributes = []
    ): SysDutyQueue {
        $fallback = $this->makeUser(['name' => '兜底值班医生']);

        return $this->makeQueue($org, $dept, array_merge([
            'fallback_doctor_id' => $fallback->id,
        ], $attributes));
    }

    /**
     * @param  array<int, int>  $userIds
     * @param  array<string, mixed>  $attributes  额外列（如 shift_type）
     */
    protected function makeShift(
        SysDutyQueue $queue,
        array $userIds,
        ?Carbon $startAt = null,
        ?Carbon $endAt = null,
        array $attributes = []
    ): SysDutyShift {
        return SysDutyShift::query()->create(array_merge([
            'queue_id' => $queue->id,
            'shift_type' => 'FULL',
            'start_at' => $startAt ?? Carbon::now()->subHour(),
            'end_at' => $endAt ?? Carbon::now()->addHour(),
            'user_ids' => $userIds,
        ], $attributes));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function makePatient(array $attributes = []): PatPatient
    {
        $seq = ++$this->fixtureSeq;

        return PatPatient::query()->create(array_merge([
            'patient_no' => 'PAT'.str_pad((string) $seq, 6, '0', STR_PAD_LEFT),
            'name' => '张三',
            'patient_type' => 'FORMAL',
            'gender' => 'MALE',
            'age' => 56,
            'stage' => 'CONSULTING',
        ], $attributes));
    }

    /**
     * 急救事件 ID：cst_consultation.event_id 有外键，幂等用例必须落在真实事件上。
     *
     * 事件模块尚未开发，这里直接用表写入最小必填字段，不引入 ems 模型。
     *
     * @param  array<string, mixed>  $attributes
     */
    protected function makeEventId(array $attributes = []): int
    {
        $seq = ++$this->fixtureSeq;

        return (int) DB::table('ems_event')->insertGetId(array_merge([
            'event_no' => 'EVT'.str_pad((string) $seq, 8, '0', STR_PAD_LEFT),
            'occurred_at' => Carbon::now()->subMinutes(10),
        ], $attributes));
    }

    /**
     * 救护车 ID：vehicle_id 当前无外键，但按真实车辆造数，避免后续补外键时用例失效。
     */
    protected function makeVehicleId(): int
    {
        $seq = ++$this->fixtureSeq;

        return (int) DB::table('ems_ambulance')->insertGetId([
            'vehicle_code' => 'V'.str_pad((string) $seq, 4, '0', STR_PAD_LEFT),
            'plate_no' => '川A'.str_pad((string) $seq, 4, '0', STR_PAD_LEFT),
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function makeConsultation(array $attributes = []): CstConsultation
    {
        // 会诊编号必须走生产同一个生成器（PostgreSQL 序列）。
        // 夹具自己拼 CNS{日期}{序号} 会与库中同日已有数据撞 uk_cst_consultation_no，
        // 测试库一旦有联调/演示数据，所有用到本夹具的用例都会报唯一键冲突。
        $consultNo = app(ConsultNoGenerator::class)->generate();

        return CstConsultation::query()->create(array_merge([
            'consult_no' => $consultNo,
            'title' => '急性胸痛远程会诊',
            'status' => 'WAITING',
            'source' => 'AMBULANCE',
            'biz_category' => 'CONSULT',
            'assignment_status' => 'PENDING',
            'media_mode' => 'PLACEHOLDER',
            'rtc_sync_status' => 0,
            'version' => 0,
        ], $attributes));
    }

    /**
     * 会诊参与人：会诊室写入行用 source=EXTERNAL，主系统补录用 LOCAL。
     *
     * @param  array<string, mixed>  $attributes
     */
    protected function makeParticipant(CstConsultation $consultation, array $attributes = []): CstParticipant
    {
        $seq = ++$this->fixtureSeq;

        return CstParticipant::query()->create(array_merge([
            'consultation_id' => $consultation->id,
            'role' => 3,
            'role_name' => '参与方',
            'name' => '参与人'.$seq,
            'source' => 'LOCAL',
            'online' => false,
        ], $attributes));
    }

    /**
     * 过程意见：表内只有 created_at，recorded_at 由调用方指定或取当前时间。
     *
     * @param  array<string, mixed>  $attributes
     */
    protected function makeOpinion(CstConsultation $consultation, array $attributes = []): CstOpinion
    {
        $seq = ++$this->fixtureSeq;

        return CstOpinion::query()->create(array_merge([
            'consultation_id' => $consultation->id,
            'content' => '意见'.$seq,
            'recorder_name' => '记录人'.$seq,
            'recorded_at' => Carbon::now(),
        ], $attributes));
    }

    /**
     * 救护车台账：车辆会诊状态接口需要真实车辆行。
     *
     * @param  array<string, mixed>  $attributes
     */
    protected function makeAmbulance(array $attributes = []): EmsAmbulance
    {
        $seq = ++$this->fixtureSeq;

        return EmsAmbulance::query()->create(array_merge([
            'vehicle_code' => 'AMB'.str_pad((string) $seq, 3, '0', STR_PAD_LEFT),
            'plate_no' => '川A'.str_pad((string) $seq, 4, '0', STR_PAD_LEFT),
        ], $attributes));
    }

    /**
     * 把会诊的创建时间往前挪，用于验证等待时长与超时判定。
     */
    protected function ageConsultation(CstConsultation $consultation, int $minutes): CstConsultation
    {
        $consultation->forceFill(['created_at' => Carbon::now()->subMinutes($minutes)])->saveQuietly();

        return $consultation->refresh();
    }
}
