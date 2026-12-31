import type {
  DoctorQualityQuery,
  DoctorQualityStat,
  QualityDimensionData,
  QualityDimensionQuery,
  QualityDimensionRow,
  QualityExportRequest,
  QualityExportTask,
  QualityPeriod,
  QualityReportQuery,
  QualityReportRow,
  QualityStatisticsData,
  StandardComplianceData,
  StandardComplianceQuery,
  StandardComplianceRow,
} from '@/features/medical-quality/quality-statistics/types/quality-statistics'
import type { BackendStandardRow } from '@/shared/api/quality-standard-api'
import type { PageData } from '@/shared/types/page-result'
import {
  mockCreateQualityExport,
  mockDoctorQualityStats,
  mockQualityDimensionStats,
  mockQualityExportTask,
  mockQualityReports,
  mockQualityStatistics,
  mockStandardComplianceStats,
} from '@/mocks/quality-statistics-mock'
import { isMockEnabled } from '@/utils/env'
import { formatDate } from '@/utils/format-date'
import { httpBlob, httpGet } from '@/utils/request'

export type {
  DoctorQualityQuery,
  DoctorQualityStat,
  QualityDimensionData,
  QualityDimensionQuery,
  QualityDimensionRow,
  QualityExportRequest,
  QualityExportTask,
  QualityPeriod,
  QualityReportQuery,
  QualityReportRow,
  QualityStatisticsData,
  StandardComplianceData,
  StandardComplianceQuery,
  StandardComplianceRow,
}

/** 后端统计概览结构（GET /v1/quality/statistics/overview） */
interface BackendOverview {
  totalIssues: number
  openIssues: number
  resolvedIssues: number
  resolvedRatio: number
  overdueIssues: number
  ruleTriggered: number
  avgResolveMinutes: number
  ruleMatchCount: number
}

/** 后端科室统计行结构（GET /v1/quality/statistics/departments 行字段） */
interface BackendDeptStatRow {
  dept: string
  totalIssues: number
  resolvedIssues: number
  overdueIssues: number
  resolvedRatio: number
}

/** 后端医生统计行结构（GET /v1/quality/statistics/doctors 行字段） */
interface BackendDoctorStatRow {
  handler: string
  totalIssues: number
  resolvedIssues: number
  overdueIssues: number
  resolvedRatio: number
}

/** 统计日期范围 */
interface DateRange {
  startDate: string
  endDate: string
}

/** 统计周期 → 天数：日视图近 7 天、周视图近 8 周、月视图近 6 个月 */
const PERIOD_DAYS: Record<Exclude<QualityPeriod, 'custom'>, number> = {
  day: 7,
  week: 56,
  month: 180,
}

/** 全量拉取上限：达标率明细与维度合并统计需要全量数据 */
const FULL_FETCH_SIZE = 500

/** 统计周期换算为 startDate/endDate（YYYY-MM-DD）；自定义周期交由后端按缺省近 30 天统计 */
function resolveRange(period: QualityPeriod): DateRange | null {
  if (period === 'custom') {
    return null
  }
  const end = new Date()
  const start = new Date()
  start.setDate(start.getDate() - (PERIOD_DAYS[period] - 1))
  return {
    startDate: formatDate(start, 'YYYY-MM-DD'),
    endDate: formatDate(end, 'YYYY-MM-DD'),
  }
}

/** 比例字段归一为百分数：后端可能返回 0-1 小数或已乘 100 的百分数 */
function toPercent(value: number) {
  if (value <= 1) {
    return Number((value * 100).toFixed(1))
  }
  return Number(value.toFixed(1))
}

function paginateRows<T>(rows: T[], pageNum: number, pageSize: number) {
  return rows.slice((pageNum - 1) * pageSize, pageNum * pageSize)
}

/** 业务统计概览 · GET /v1/quality/statistics/overview + /departments（状态分布与走势后端未提供） */
export async function fetchQualityStatistics(period: QualityPeriod): Promise<QualityStatisticsData> {
  if (!isMockEnabled()) {
    const range = resolveRange(period)
    const [overview, departments] = await Promise.all([
      httpGet<BackendOverview>('/v1/quality/statistics/overview', { params: { ...range } }),
      httpGet<BackendDeptStatRow[]>('/v1/quality/statistics/departments', {
        params: { ...range },
      }),
    ])
    return {
      periodLabel: range ? `${range.startDate} 至 ${range.endDate}` : '近 30 天',
      kpis: [
        {
          key: 'closedRate',
          label: '问题闭环率',
          value: toPercent(overview.resolvedRatio),
          suffix: '%',
          hint: '已闭环问题数 / 问题总数',
        },
        {
          key: 'weekFound',
          label: '发现问题数',
          value: overview.totalIssues,
          suffix: '项',
          hint: '统计周期内登记问题总数',
        },
      ],
      statusSlices: [],
      trend: [],
      doctorDepartmentOptions: ['全部科室', ...departments.map((row) => row.dept)],
    }
  }
  return mockQualityStatistics(period)
}

/** 报表目录 · 后端暂未提供目录接口，真实模式下返回空目录 */
export function fetchQualityReports(query: QualityReportQuery): Promise<PageData<QualityReportRow>> {
  if (!isMockEnabled()) {
    return Promise.resolve({ list: [], total: 0 })
  }
  return mockQualityReports(query)
}

function toComplianceRow(row: BackendStandardRow): StandardComplianceRow {
  return {
    id: row.id,
    code: row.code,
    name: row.name,
    applicableScope: '全院',
    targetRate: 0,
    actualRate: 0,
    checkItemCount: 0,
    passedItemCount: 0,
    updatedAt: row.createdAt,
  }
}

/** 标准达标率 · 后端未提供检查项达标数据，基于启用标准列表返回明细骨架 */
export async function fetchStandardComplianceStats(
  query: StandardComplianceQuery,
): Promise<StandardComplianceData> {
  if (!isMockEnabled()) {
    const page = await httpGet<PageData<BackendStandardRow>>('/v1/quality/standards', {
      params: { pageNum: 1, pageSize: FULL_FETCH_SIZE, enabled: 1 },
    })
    const keyword = query.keyword.trim().toLowerCase()
    const rows = page.list
      .filter((row) => row.enabled === 1)
      .map(toComplianceRow)
      .filter(
        (row) =>
          !keyword || `${row.code} ${row.name} ${row.applicableScope}`.toLowerCase().includes(keyword),
      )
    return {
      list: paginateRows(rows, query.pageNum, query.pageSize),
      total: rows.length,
      overallRate: 0,
    }
  }
  return mockStandardComplianceStats(query)
}

function buildDoctorParams(
  query: DoctorQualityQuery,
  range: DateRange | null,
): Record<string, string | number> {
  const params: Record<string, string | number> = {
    pageNum: query.pageNum,
    pageSize: query.pageSize,
    ...range,
  }
  if (query.department && query.department !== '全部科室') {
    params.dept = query.department
  }
  const keyword = query.keyword.trim()
  if (keyword) {
    params.keyword = keyword
  }
  return params
}

/** 医生质控统计 · GET /v1/quality/statistics/doctors（仅问题数与销号率有后端口径，其余置 0） */
export async function fetchDoctorQualityStats(
  query: DoctorQualityQuery,
): Promise<PageData<DoctorQualityStat>> {
  if (!isMockEnabled()) {
    const page = await httpGet<PageData<BackendDoctorStatRow>>(
      '/v1/quality/statistics/doctors',
      { params: buildDoctorParams(query, resolveRange(query.period ?? 'custom')) },
    )
    return {
      list: page.list.map((row, index) => ({
        id: index + 1,
        doctor: row.handler ?? '',
        department: query.department === '全部科室' ? '' : query.department,
        issueCount: row.totalIssues,
        severeIssueCount: 0,
        onTimeRate: 0,
        reworkRate: 0,
        standardRate: toPercent(row.resolvedRatio),
        avgRectifyHours: 0,
        updatedAt: '',
      })),
      total: page.total,
    }
  }
  return mockDoctorQualityStats(query)
}

function toDimensionRow(row: BackendDeptStatRow | BackendDoctorStatRow): QualityDimensionRow {
  const name = 'dept' in row ? row.dept : row.handler
  return {
    key: name,
    name,
    found: row.totalIssues,
    closed: row.resolvedIssues,
    closedRate: toPercent(row.resolvedRatio),
    overdue: row.overdueIssues,
  }
}

/** 维度明细 · 科室/医生维度走后端统计接口，来源/级别维度后端未提供返回空列表 */
export async function fetchQualityDimensionStats(
  query: QualityDimensionQuery,
): Promise<QualityDimensionData> {
  if (!isMockEnabled()) {
    const range = resolveRange(query.period)
    if (query.dimension === 'department') {
      const rows = await httpGet<BackendDeptStatRow[]>('/v1/quality/statistics/departments', {
        params: { ...range },
      })
      const mapped = rows.map(toDimensionRow)
      return {
        dimension: query.dimension,
        list: paginateRows(mapped, query.pageNum, query.pageSize),
        total: mapped.length,
      }
    }
    if (query.dimension === 'doctor') {
      const page = await httpGet<PageData<BackendDoctorStatRow>>(
        '/v1/quality/statistics/doctors',
        { params: { pageNum: 1, pageSize: FULL_FETCH_SIZE, ...range } },
      )
      const mapped = page.list.map(toDimensionRow)
      return {
        dimension: query.dimension,
        list: paginateRows(mapped, query.pageNum, query.pageSize),
        total: mapped.length,
      }
    }
    return { dimension: query.dimension, list: [], total: 0 }
  }
  return mockQualityDimensionStats(query)
}

function saveBlobAsFile(blob: Blob, fileName: string) {
  const url = URL.createObjectURL(blob)
  const link = document.createElement('a')
  link.href = url
  link.download = fileName
  link.click()
  window.setTimeout(() => URL.revokeObjectURL(url), 1000)
}

/** 真实导出为同步 CSV 流式下载，下载完成后直接返回完成任务供进度弹窗展示 */
async function exportStatisticsCsv(request: QualityExportRequest): Promise<QualityExportTask> {
  const range = resolveRange(request.period ?? 'custom')
  const blob = await httpBlob('/v1/quality/statistics/export', { params: { ...range } })
  if (blob.type.includes('json')) {
    throw new Error('导出失败，请稍后重试')
  }
  const fileName = `${request.reportName}_${formatDate(new Date(), 'YYYYMMDD')}.csv`
  saveBlobAsFile(blob, fileName)
  return {
    taskId: `CSV-${Date.now()}`,
    name: request.reportName,
    format: 'CSV',
    status: 'completed',
    progress: 100,
    fileName,
    downloadUrl: '',
    createdAt: formatDate(new Date()),
  }
}

/** 创建导出任务 · mock 为异步任务模拟；真实分支直接触发 GET /v1/quality/statistics/export 下载 */
export function createQualityExportTask(request: QualityExportRequest): Promise<QualityExportTask> {
  if (!isMockEnabled()) {
    return exportStatisticsCsv(request)
  }
  return mockCreateQualityExport(request)
}

/** 导出任务进度 · 真实分支为同步下载，任务创建时已完成，轮询直接返回完成态 */
export function fetchQualityExportTask(taskId: string): Promise<QualityExportTask> {
  if (!isMockEnabled()) {
    return Promise.resolve({
      taskId,
      name: '',
      format: 'CSV',
      status: 'completed',
      progress: 100,
      fileName: '',
      downloadUrl: '',
      createdAt: '',
    })
  }
  return mockQualityExportTask(taskId)
}
