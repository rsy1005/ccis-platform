<?php

namespace App\Services\Org;

use App\Enums\Consultation\ConsultationStatus;
use App\Enums\ResponseCode;
use App\Enums\Sys\EmploymentStatus;
use App\Exceptions\BusinessException;
use App\Models\OrgDepartment;
use Illuminate\Support\Facades\DB;

/**
 * 科室停用前置校验（接口文档 06 §4.13.2 / 03 §4.5.5）。
 *
 * 有在职成员、在用床位或进行中业务时不允许停用，统一返回 409 40002。
 * 抢救、留观等表在本库结构（public.sql）中尚未落表，暂不纳入校验；
 * 新增相关表后在此补充，避免沿用不一致的口径。
 */
class DepartmentDisableGuard
{
    /** 视为进行中的会诊状态 */
    private const ACTIVE_CONSULTATION_STATUSES = [
        ConsultationStatus::WAITING->value,
        ConsultationStatus::ACCEPTED->value,
        ConsultationStatus::IN_PROGRESS->value,
    ];

    /** 视为进行中的转诊状态 */
    private const ACTIVE_TRANSFER_STATUSES = [
        'PENDING_RECEIVE',
        'RECEIVED',
        'IN_TRANSIT',
        'ARRIVED',
    ];

    /**
     * @throws BusinessException 409 —— 存在在职成员、在用床位或进行中业务
     */
    public function assertDisableable(OrgDepartment $dept): void
    {
        if ($this->hasActiveMembers((int) $dept->id)) {
            throw new BusinessException(
                '该科室仍有在职成员，请先转移成员后再停用',
                ResponseCode::BUSINESS_STATE_FORBIDDEN,
                null,
                409
            );
        }

        if ($this->hasOccupiedBeds((int) $dept->id)) {
            throw new BusinessException(
                '该科室仍有在用床位，请先转移床位后再停用',
                ResponseCode::BUSINESS_STATE_FORBIDDEN,
                null,
                409
            );
        }

        if ($this->hasActiveConsultations((int) $dept->id)) {
            throw new BusinessException(
                '该科室仍有进行中的会诊，请结束后再停用',
                ResponseCode::BUSINESS_STATE_FORBIDDEN,
                null,
                409
            );
        }

        if ($this->hasActiveTransfers((int) $dept->id)) {
            throw new BusinessException(
                '该科室仍有进行中的转诊，请结束后再停用',
                ResponseCode::BUSINESS_STATE_FORBIDDEN,
                null,
                409
            );
        }
    }

    /**
     * 在职成员：科室成员表与系统用户表任一命中即算有成员。
     */
    private function hasActiveMembers(int $deptId): bool
    {
        $member = DB::table('org_member')
            ->where('dept_id', $deptId)
            ->whereNull('deleted_at')
            ->where('employment_status', EmploymentStatus::ACTIVE->value)
            ->exists();

        if ($member) {
            return true;
        }

        return DB::table('sys_user')
            ->where('dept_id', $deptId)
            ->whereNull('deleted_at')
            ->where('employment_status', EmploymentStatus::ACTIVE->value)
            ->exists();
    }

    /**
     * 在用床位（bed_status=OCCUPIED）。
     */
    private function hasOccupiedBeds(int $deptId): bool
    {
        return DB::table('bed_bed')
            ->where('dept_id', $deptId)
            ->whereNull('deleted_at')
            ->where('bed_status', 'OCCUPIED')
            ->exists();
    }

    /**
     * 进行中的会诊：申请科室、目标科室、接诊科室任一命中。
     */
    private function hasActiveConsultations(int $deptId): bool
    {
        return DB::table('cst_consultation')
            ->whereNull('deleted_at')
            ->whereIn('status', self::ACTIVE_CONSULTATION_STATUSES)
            ->where(function ($query) use ($deptId) {
                $query->where('applicant_dept_id', $deptId)
                    ->orWhere('target_dept_id', $deptId)
                    ->orWhere('accepted_dept_id', $deptId);
            })
            ->exists();
    }

    /**
     * 进行中的转诊：转出科室或转入科室任一命中。
     */
    private function hasActiveTransfers(int $deptId): bool
    {
        return DB::table('trf_transfer')
            ->whereNull('deleted_at')
            ->whereIn('status', self::ACTIVE_TRANSFER_STATUSES)
            ->where(function ($query) use ($deptId) {
                $query->where('from_dept_id', $deptId)
                    ->orWhere('to_dept_id', $deptId);
            })
            ->exists();
    }
}
