// 预警总览页面类型。
// 仅服务于预警总览页面，不扩散到 src/types 或 src/shared/types。

/** 预警等级 */
export type WarningSeverity = 'critical' | 'major' | 'minor'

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

/* ---------- 预警台账与处置 ---------- */

/** 预警处置状态 */
export type WarningStatusKey = 'pending' | 'processing' | 'closed' | 'escalated' | 'ignored'

/** 预警处置动作，对应 POST /warnings/{id}/actions 的 action */
export type WarningActionKey = 'confirm' | 'process' | 'close' | 'escalate' | 'ignore'

/** 预警台账行 */
export interface WarningLedgerRow {
  /** 预警编号，如 W-20261028-014 */
  id: string
  patientId: number
  patientName: string
  /** 科室键，用于跳转科室监控 */
  departmentKey: string
  departmentName: string
  severity: WarningSeverity
  /** 触发指标 */
  indicator: string
  /** 触发说明 */
  summary: string
  status: WarningStatusKey
  /** 预警发生时间 */
  createdAt: string
  /** 当前处置人 */
  owner: string
  /** 处置完成时间，null 表示尚未处置 */
  handledAt: string | null
}

/** 预警台账查询筛选条件 */
export interface WarningLedgerFilter {
  /** 科室筛选，空表示全部 */
  department?: string
  /** 等级筛选，空表示全部 */
  severity?: '' | WarningSeverity
}

/** 预警详情时间线节点 */
export interface WarningTimelineItem {
  time: string
  text: string
  tone: 'default' | 'danger' | 'success'
}

/** 预警详情（GET /warnings/{id}） */
export interface WarningLedgerDetail extends WarningLedgerRow {
  /** NEWS 评分，未测评为 null */
  news: number | null
  vitals: WarningVitals
  timeline: WarningTimelineItem[]
}

/** 闭环漏斗阶段 */
export interface WarningFunnelStep {
  key: string
  name: string
  value: number
}

/** 处置动作返回结果 */
export interface WarningActionResponse {
  id: string
  status: WarningStatusKey
  handledAt: string | null
  owner: string
  /** 本次动作的中文名，用于提示 */
  actionLabel: string
  /** 动作发生时间 */
  time: string
}

/* ---------- 仪表盘区块 ---------- */

/** 每日筛查覆盖的科室 */
export interface WarningCoverageDepartment {
  /** 科室键，用于跳转科室监控 */
  key: string
  /** 科室名称 */
  name: string
}

/** 每日筛查覆盖的机构 */
export interface WarningCoverageOrganization {
  key: string
  name: string
  /** 机构类型，如「院内」「县域」 */
  level: string
}

/** 每日筛查覆盖的信息系统 */
export interface WarningCoverageSystem {
  key: string
  name: string
  desc: string
  /** 图标底色语义 */
  tone: 'blue' | 'green' | 'violet' | 'pink'
}

export interface WarningCoverage {
  departments: WarningCoverageDepartment[]
  organizations: WarningCoverageOrganization[]
  systems: WarningCoverageSystem[]
}

/** 今日筛查指标 */
export interface WarningTodayStat {
  key: string
  label: string
  value: string
  unit: string
  tone: 'primary' | 'info' | 'danger' | 'success' | 'warning'
}

/** 科室预警排行项 */
export interface WarningDeptRankItem {
  /** 科室键，用于跳转科室监控 */
  key: string
  name: string
  organization: string
  /** 预警人数 */
  count: number
}

/** 每日筛查分析中的预警类别 */
export interface WarningAnalysisCategory {
  key: string
  name: string
  /** 预警人数 */
  patients: number
  /** 待处置数 */
  pending: number
  tone: 'danger' | 'warning' | 'primary' | 'info'
}

/** 处置闭环阶段 */
export type WarningDisposalStageKey = 'high-risk' | 'nurse' | 'doctor' | 'review'

export interface WarningDisposalStage {
  key: WarningDisposalStageKey
  name: string
  hint: string
  /** 阶段内患者数 */
  count: number
  /** 阶段状态文案 */
  badge: string
  tone: 'danger' | 'warning' | 'primary' | 'success'
}

/** 患者五项生命体征，未采集为 null */
export interface WarningVitals {
  respiration: number | null
  spo2: number | null
  heartRate: number | null
  temperature: number | null
  systolic: number | null
}

/** 处置闭环中的患者卡 */
export interface WarningDisposalPatient {
  id: number
  /** 患者档案路由 id，用于跳转患者详情 */
  patientId: number
  name: string
  departmentName: string
  /** 科室键，用于跳转科室监控 */
  departmentKey: string
  /** NEWS 评分，未测评为 null */
  news: number | null
  /** 当前处置状态 */
  status: string
  severity: WarningSeverity
  stage: WarningDisposalStageKey
  vitals: WarningVitals
}

export interface WarningDisposalBoard {
  updatedAt: string
  stages: WarningDisposalStage[]
  patients: WarningDisposalPatient[]
}

/** 预警指标矩阵 */
export interface WarningMatrixRow {
  key: string
  name: string
  tone: 'danger' | 'warning' | 'primary' | 'info' | 'success'
  /** 与 dates 一一对应，缺数据为 null */
  values: Array<number | null>
}

export interface WarningIndicatorMatrix {
  dates: string[]
  rows: WarningMatrixRow[]
}

/** 近 30 日患者分析类别 */
export interface WarningPatientCategory {
  key: string
  name: string
  value: number
}

export interface WarningPatientAnalysis {
  total: number
  updatedAt: string
  categories: WarningPatientCategory[]
}

/** 危重患者年龄段分布 */
export interface WarningAgeBucket {
  label: string
  value: number
}

/** 全域数据范围说明 */
export interface WarningScope {
  organizations: number
  departments: number
  beds: number
  updatedAt: string
}

/** 仪表盘一次性返回的数据包 */
export interface WarningDashboardData {
  coverage: WarningCoverage
  todayStats: WarningTodayStat[]
  ranking: WarningDeptRankItem[]
  analysis: WarningAnalysisCategory[]
  disposal: WarningDisposalBoard
  matrix: WarningIndicatorMatrix
  patientAnalysis: WarningPatientAnalysis
  ages: WarningAgeBucket[]
  scope: WarningScope
}
