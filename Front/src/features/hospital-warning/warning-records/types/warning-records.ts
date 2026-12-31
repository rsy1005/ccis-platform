/** 预警级别：1=Ⅰ级 危重 / 2=Ⅱ级 重度 / 3=Ⅲ级 中度 / 4=Ⅳ级 轻度 */
export type WarningLevel = 1 | 2 | 3 | 4

/** 预警来源：SYSTEM=系统自动触发 / MANUAL=人工上报 */
export type WarningSource = 'SYSTEM' | 'MANUAL'

/** 预警类型：CRITICAL=危急值 / EARLY=早期预警 / VITAL=生命体征 / MEDICATION=用药安全 */
export type WarningType = 'CRITICAL' | 'EARLY' | 'VITAL' | 'MEDICATION'

/** 处理状态（对齐后端状态机）：PENDING=待处理 / PROCESSING=处理中 / PROCESSED=已处理(HANDLED) / IGNORED=已忽略 */
export type WarningHandleStatus = 'PENDING' | 'PROCESSING' | 'PROCESSED' | 'IGNORED'

export interface WarningRecordRow {
  id: number
  /** 预警编号，如 WRN-2026-0112 */
  recordNo: string
  patientName: string
  patientCode: string
  department: string
  bedNo: string
  warningType: WarningType
  level: WarningLevel
  /** 预警内容摘要 */
  message: string
  source: WarningSource
  status: WarningHandleStatus
  /** 发生时间 */
  occurredAt: string
  /** 处理人（已处理/已忽略时非空） */
  handler: string | null
  /** 处理时间 */
  handledAt: string | null
}

export interface WarningRecordQuery {
  keyword: string
  level: WarningLevel | ''
  status: WarningHandleStatus | ''
}
