/** 交班单元：抢救区 / 观察区（三抢） / 发热监护单元 / EICU */
export type HandoverUnit = 'RESCUE' | 'OBSERVE' | 'FEVER' | 'EICU'

/** 班次：早 08-16、中 16-24、夜 00-08（归属前一交班日） */
export type ShiftCode = 'MORNING' | 'AFTERNOON' | 'NIGHT'

/** 交班单状态机：草稿 → 提交 → 审核 → 接班医师签收 → 锁定（可退回） */
export type SheetStatus = 'DRAFT' | 'SUBMITTED' | 'REVIEWED' | 'RECEIVED' | 'LOCKED'

/** 填报角色：医生 / 护理 */
export type FillRole = 'doctor' | 'nurse'

/** 权限角色：医生 / 护理 / 护士长 / 接班医师 */
export type RoleKey = 'doctor' | 'nurse' | 'headNurse' | 'receiverDoctor'

/** 班次模板：可配置起止时间与启用状态 */
export interface ShiftTemplate {
  code: ShiftCode
  label: string
  /** HH:mm */
  start: string
  /** HH:mm，24:00 表示次日零点；小于 start 视为跨日 */
  end: string
  enabled: boolean
}

/** 按交班日覆盖的班次模板（弹性排班） */
export interface ShiftOverride {
  businessDate: string
  templates: ShiftTemplate[]
}

export interface ShiftWindow {
  /** 交班日 YYYY-MM-DD，切日点可配 */
  businessDate: string
  shiftCode: ShiftCode
  startAt: string
  endAt: string
}

export const HANDOVER_UNITS: HandoverUnit[] = ['RESCUE', 'OBSERVE', 'FEVER', 'EICU']

export const SHIFT_CODES: ShiftCode[] = ['MORNING', 'AFTERNOON', 'NIGHT']

/** 各班次起始小时（夜班 0 点起，归属前一交班日） */
export const SHIFT_START_HOUR: Record<ShiftCode, number> = {
  MORNING: 8,
  AFTERNOON: 16,
  NIGHT: 0,
}

/** 默认班次模板（设置页可改，运行时通过 configureShift 生效） */
export const DEFAULT_SHIFT_TEMPLATES: ShiftTemplate[] = [
  { code: 'MORNING', label: '早班', start: '08:00', end: '16:00', enabled: true },
  { code: 'AFTERNOON', label: '中班', start: '16:00', end: '24:00', enabled: true },
  { code: 'NIGHT', label: '夜班', start: '00:00', end: '08:00', enabled: true },
]
