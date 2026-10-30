/** 问题来源编码 */
export type QualitySourceKey =
  'rule-warning' | 'green-channel' | 'qc-inspection' | 'complaint' | 'manual'

/** 问题级别编码 */
export type QualityLevelKey = 'severe' | 'general' | 'minor'

/** 整改状态编码 */
export type QualityStatusKey = 'pending' | 'rectifying' | 'reviewing' | 'closed'

/** 整改动作编码 */
export type QualityActionKey = 'start' | 'submit-review' | 'close'

/** 顶部指标卡 */
export interface QualityBoardKpi {
  key: 'closedRate' | 'onTimeRate' | 'foundCount'
  label: string
  value: number
  suffix: string
  hint: string
}

/** 问题来源分布 */
export interface QualitySourceSlice {
  source: QualitySourceKey
  value: number
}

/** 近 8 周发现问题与完成销号 */
export interface QualityBoardTrendPoint {
  label: string
  found: number
  closed: number
}

/** 整改问题列表行，问题描述只在详情接口返回 */
export interface QualityIssueRow {
  id: string
  title: string
  source: QualitySourceKey
  level: QualityLevelKey
  status: QualityStatusKey
  owner: string
  department: string
  foundAt: string
  dueAt: string
  /** 是否已逾期（已销号恒为 false） */
  overdue: boolean
}

/** 整改问题时间线 */
export interface QualityIssueTimelineItem {
  time: string
  text: string
  tone: 'default' | 'success' | 'warning' | 'danger'
}

/** 整改问题详情 */
export interface QualityIssueDetail extends QualityIssueRow {
  description: string
  /** 当前状态下可执行的动作 */
  actions: QualityActionKey[]
  timeline: QualityIssueTimelineItem[]
}

/** 整改问题列表筛选条件 */
export interface QualityIssueFilter {
  keyword?: string
  source?: QualitySourceKey | ''
  level?: QualityLevelKey | ''
  status?: QualityStatusKey | ''
  overdueOnly?: boolean
}

/** 新增整改问题请求体 */
export interface QualityIssueCreatePayload {
  title: string
  description: string
  source: QualitySourceKey
  level: QualityLevelKey
  owner: string
  department: string
  dueAt: string
}

/** 整改动作响应 */
export interface QualityIssueActionResponse {
  id: string
  status: QualityStatusKey
  actionLabel: string
  time: string
}

/** 整改任务总览 */
export interface QualityBoardSummary {
  total: number
  closed: number
  overdueOpen: number
}

/** 质控整改看板概览数据 */
export interface QualityBoardData {
  /** 统计周期文案 */
  periodLabel: string
  /** 数据截取时间 */
  dataCutoffAt: string
  summary: QualityBoardSummary
  kpis: QualityBoardKpi[]
  sources: QualitySourceSlice[]
  trend: QualityBoardTrendPoint[]
}
