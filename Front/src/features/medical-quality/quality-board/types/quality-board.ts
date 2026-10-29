/** 问题来源 */
export type QualitySource = '规则预警' | '绿色通道超时' | '质控检查' | '投诉反馈' | '人工登记'

/** 问题级别 */
export type QualityLevel = '1 级 严重' | '2 级 一般' | '3 级 轻微'

/** 整改状态 */
export type QualityTaskStatus = '整改中' | '待整改' | '待复评'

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
  label: QualitySource
  value: number
}

/** 近 8 周发现问题与完成销号 */
export interface QualityBoardTrendPoint {
  label: string
  found: number
  closed: number
}

/** 整改任务 */
export interface QualityTaskRow {
  id: string
  title: string
  description: string
  source: QualitySource
  level: QualityLevel
  owner: string
  department: string
  foundAt: string
  dueAt: string
  status: QualityTaskStatus
  /** 是否已逾期 */
  overdue: boolean
}

/** 整改任务总览 */
export interface QualityBoardSummary {
  total: number
  closed: number
  overdueOpen: number
}

/** 质控整改看板页面数据 */
export interface QualityBoardData {
  summary: QualityBoardSummary
  kpis: QualityBoardKpi[]
  sources: QualitySourceSlice[]
  trend: QualityBoardTrendPoint[]
  tasks: QualityTaskRow[]
  sourceOptions: QualitySource[]
  levelOptions: QualityLevel[]
  statusOptions: QualityTaskStatus[]
}
