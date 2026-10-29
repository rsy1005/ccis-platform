// 预警总览页面类型。
// 仅服务于预警总览页面，不扩散到 src/types 或 src/shared/types。

/** 预警等级 */
export type WarningSeverity = 'critical' | 'major' | 'minor'

/** 预警处置状态 */
export type WarningStatus = 'pending' | 'processing' | 'handled' | 'ignored'

/** 趋势统计的时间粒度 */
export type WarningTrendGranularity = 'day' | 'week'

export interface WarningKpiItem {
  /** 指标唯一键 */
  key: string
  /** 指标名称 */
  label: string
  /** 当前值 */
  value: number
  /** 单位，如「条」「人」 */
  unit: string
  /** 环比昨日，正数为上升 */
  delta: number
  /** 指标语义色调 */
  tone: 'danger' | 'warning' | 'primary' | 'success' | 'info'
  /** 指标说明 */
  hint: string
}

export interface WarningTrendPoint {
  /** 日期标签，形如 10-22 */
  label: string
  /** 当日新增预警数 */
  total: number
  /** 当日高危预警数 */
  critical: number
  /** 当日已处置数 */
  handled: number
}

export interface WarningDeptItem {
  /** 科室唯一键 */
  key: string
  /** 科室名称 */
  name: string
  /** 预警总数 */
  total: number
  /** 未处置数 */
  pending: number
  /** 高危数 */
  critical: number
  /** 处置率，0-100 */
  handledRate: number
}

export interface WarningScreeningItem {
  /** 筛查项唯一键 */
  key: string
  /** 筛查项目名称 */
  name: string
  /** 命中人次 */
  hits: number
  /** 已确认人数 */
  confirmed: number
  /** 命中率，0-100 */
  hitRate: number
}

export interface WarningFocusRow {
  /** 记录唯一键 */
  id: number
  /** 患者档案路由 id，用于跳转患者详情 */
  patientId: number
  /** 患者编号 */
  patientNo: string
  /** 患者姓名 */
  patientName: string
  /** 性别 */
  gender: 'male' | 'female'
  /** 年龄 */
  age: number
  /** 所属科室 */
  departmentName: string
  /** 床号 */
  bedNo: string | null
  /** 命中的预警项目 */
  warningName: string
  /** 预警等级 */
  severity: WarningSeverity
  /** 预警描述 */
  description: string
  /** 触发时间 */
  triggeredAt: string
  /** 是否仍在处理中 */
  processing: boolean
}

export interface WarningLedgerRow {
  /** 台账记录唯一键 */
  id: number
  /** 预警流水号 */
  warningNo: string
  /** 预警等级 */
  severity: WarningSeverity
  /** 预警来源科室 */
  departmentName: string
  /** 预警项目 */
  warningName: string
  /** 处置状态 */
  status: WarningStatus
  /** 处置人 */
  handlerName: string
  /** 触发时间 */
  triggeredAt: string
  /** 处置完成时间，未处置为 null */
  handledAt: string | null
}

export interface WarningScreeningOverview {
  /** 在院监测人数 */
  monitoredCount: number
  /** 当日触发预警数 */
  triggeredCount: number
  /** 累计确认人次 */
  confirmedCount: number
  /** 筛查项明细 */
  items: WarningScreeningItem[]
}

export interface WarningFilterState {
  /** 时间范围快捷选项 */
  range: '7d' | '30d'
  /** 科室筛选，空表示全部 */
  department: string
  /** 等级筛选，空表示全部 */
  severity: '' | WarningSeverity
}

/** 等级到中文文案的映射键 */
export type WarningSeverityLabelKey = Record<WarningSeverity, string>
