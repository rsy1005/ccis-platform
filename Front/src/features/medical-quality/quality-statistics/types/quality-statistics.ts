/** 报表分类 */
export type QualityReportCategory =
  'volume' | 'efficiency' | 'diagnosis' | 'organization' | 'quality'

/** 报表目录筛选项，all 表示全部 */
export type QualityReportFilter = 'all' | QualityReportCategory

/** 统计周期 */
export type QualityPeriod = 'day' | 'week' | 'month' | 'custom'

/** 报表导出格式 */
export type QualityExportFormat = 'XLSX' | 'CSV'

/** 导出任务状态 */
export type QualityExportStatus = 'running' | 'completed' | 'failed'

/** 顶部指标卡 */
export interface QualityKpiItem {
  key: 'closedRate' | 'onTimeRate' | 'weekFound' | 'standardRate'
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

/** 统计维度 */
export type QualityDimension = 'department' | 'doctor' | 'source' | 'level'

/** 维度明细行 */
export interface QualityDimensionRow {
  key: string
  name: string
  /** 发现问题数 */
  found: number
  /** 已销号数 */
  closed: number
  /** 闭环率，0-100 */
  closedRate: number
  /** 超期未销号数 */
  overdue: number
}

/** 维度明细查询 */
export interface QualityDimensionQuery {
  pageNum: number
  pageSize: number
  dimension: QualityDimension
  period: QualityPeriod
}

/** 维度明细响应 */
export interface QualityDimensionData {
  dimension: QualityDimension
  list: QualityDimensionRow[]
  total: number
}

/** 报表目录行 */
export interface QualityReportRow {
  id: number
  /** 报表编码，导出接口路径使用 */
  code: string
  name: string
  category: QualityReportCategory
  content: string
  dimension: string
  formats: QualityExportFormat[]
  /** 是否尚未接入数据 */
  pending?: boolean
}

/** 报表目录查询 */
export interface QualityReportQuery {
  pageNum: number
  pageSize: number
  category: QualityReportFilter
}

/** 医生质控统计行，对应 GET /qc/statistics/doctors */
export interface DoctorQualityStat {
  id: number
  doctor: string
  department: string
  /** 问题数 */
  issueCount: number
  /** 严重问题数 */
  severeIssueCount: number
  /** 按时完成率，0-100 */
  onTimeRate: number
  /** 复评退回率，0-100 */
  reworkRate: number
  /** 标准达标率，0-100 */
  standardRate: number
  /** 平均整改时长，单位小时 */
  avgRectifyHours: number
  updatedAt: string
}

/** 医生质控统计查询 */
export interface DoctorQualityQuery {
  pageNum: number
  pageSize: number
  keyword: string
  department: string
  /** 统计周期，真实接口据此换算 startDate/endDate */
  period?: QualityPeriod
}

/** 标准达标率行，对应 GET /qc/statistics/standards */
export interface StandardComplianceRow {
  id: number
  /** 标准编码 */
  code: string
  /** 标准名称 */
  name: string
  /** 适用范围 */
  applicableScope: string
  /** 目标达标率，0-100 */
  targetRate: number
  /** 实际达标率，0-100 */
  actualRate: number
  /** 检查项总数 */
  checkItemCount: number
  /** 达标检查项数 */
  passedItemCount: number
  updatedAt: string
}

/** 标准达标率查询 */
export interface StandardComplianceQuery {
  pageNum: number
  pageSize: number
  keyword: string
}

/** 标准达标率响应 */
export interface StandardComplianceData {
  list: StandardComplianceRow[]
  total: number
  /** 整体达标率，0-100 */
  overallRate: number
}

/** 导出任务 */
export interface QualityExportTask {
  taskId: string
  name: string
  format: QualityExportFormat
  status: QualityExportStatus
  /** 0-100 */
  progress: number
  fileName: string
  /** 导出完成后返回的下载地址 */
  downloadUrl: string
  createdAt: string
}

/** 导出请求 */
export interface QualityExportRequest {
  /** 报表编码，对应 POST /qc/reports/{code}/export */
  reportCode: string
  reportName: string
  format: QualityExportFormat
  /** 统计周期，真实导出接口据此换算 startDate/endDate */
  period?: QualityPeriod
}

/** 业务统计页面数据 */
export interface QualityStatisticsData {
  periodLabel: string
  kpis: QualityKpiItem[]
  statusSlices: QualityStatusSlice[]
  trend: QualityTrendPoint[]
  /** 医生统计科室筛选选项 */
  doctorDepartmentOptions: string[]
}
