/**
 * 值班排班演示数据（规格 11 · 步骤 1）。
 * 纯常量，不做增删改。后续步骤引用此字段表时直接从此文件取。
 */

export interface DutyRoster {
  /** 机构 */
  hospital: string
  /** 科室 */
  department: string
  /** 值班时段 label */
  shiftLabel: string
  /** 值班人员列表 */
  dutyDoctors: string[]
  /** 兜底联系人（总值班 / 护士长） */
  fallbackContact: string
  /** 兜底联系人电话 */
  fallbackPhone: string
}

/** 超时阈值：超过此秒数未接单即视为超时 */
export const CONSULTATION_WAITING_TIMEOUT_SECONDS = 2 * 60 * 60 // 2 小时

/** 华西固定值班排班（演示用，按科室匹配 targetDepartmentName） */
export const DUTY_ROSTERS: DutyRoster[] = [
  {
    hospital: '四川大学华西医院',
    department: '急诊科',
    shiftLabel: '08:00 - 20:00',
    dutyDoctors: ['梁鹏', '康焰', '周杰'],
    fallbackContact: '急诊科护士长',
    fallbackPhone: '028-8542-3305',
  },
  {
    hospital: '四川大学华西医院',
    department: '重症医学科',
    shiftLabel: '08:00 - 20:00',
    dutyDoctors: ['康焰', '张佳美'],
    fallbackContact: 'ICU 总值班',
    fallbackPhone: '028-8542-3310',
  },
  {
    hospital: '四川大学华西医院',
    department: '神经内科',
    shiftLabel: '08:00 - 20:00',
    dutyDoctors: ['陈静', '李建平', '邓勇'],
    fallbackContact: '神经内科护士长',
    fallbackPhone: '028-8542-3320',
  },
  {
    hospital: '四川大学华西医院',
    department: '心脏大血管外科',
    shiftLabel: '08:00 - 20:00',
    dutyDoctors: ['王建华', '陈茂', '刘洋'],
    fallbackContact: '心外总值班',
    fallbackPhone: '028-8542-3330',
  },
  {
    hospital: '四川大学华西医院',
    department: '产科',
    shiftLabel: '08:00 - 20:00',
    dutyDoctors: ['周雯', '赵铁军'],
    fallbackContact: '产科护士长',
    fallbackPhone: '028-8542-3340',
  },
  {
    hospital: '四川大学华西医院',
    department: '呼吸内科',
    shiftLabel: '08:00 - 20:00',
    dutyDoctors: ['刘洋', '张佳美'],
    fallbackContact: '呼吸科护士长',
    fallbackPhone: '028-8542-3350',
  },
]

/** 按 targetDepartmentName 查值班排班（找不到返回 undefined） */
export function findDutyRoster(targetDepartment: string): DutyRoster | undefined {
  return DUTY_ROSTERS.find((r) => r.department === targetDepartment)
}
