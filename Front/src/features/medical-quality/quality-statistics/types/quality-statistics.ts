/** 报表分类 */
export type QualityReportCategory = '业务量' | '时效' | '病种' | '机构' | '质控'

/** 报表目录筛选项 */
export type QualityReportFilter = '全部' | QualityReportCategory

/** 统计周期 */
export type QualityPeriod = '日' | '周' | '月' | '自定义'

/** 报表导出格式 */
export type QualityExportFormat = 'Excel' | 'PDF'

/** 顶部指标卡 */
export interface QualityKpiItem {
  key: 'closedRate' | 'onTimeRate' | 'weekFound'
  label: string
  value: number
  suffix: string
  hint: string
}

/** 问题状态分布 */
export interface QualityStatusSlice {
  label: '已销号' | '整改中' | '待整改' | '待复评'
  value: number
}

/** 走势图节点 */
export interface QualityTrendPoint {
  label: string
  found: number
  closed: number
}

/** 报表目录行 */
export interface QualityReportRow {
  id: number
  name: string
  category: QualityReportCategory
  content: string
  dimension: string
  formats: QualityExportFormat[]
  /** 是否尚未接入数据 */
  pending?: boolean
}

/** 业务统计页面数据 */
export interface QualityStatisticsData {
  periodLabel: string
  kpis: QualityKpiItem[]
  statusSlices: QualityStatusSlice[]
  trend: QualityTrendPoint[]
  reports: QualityReportRow[]
}
