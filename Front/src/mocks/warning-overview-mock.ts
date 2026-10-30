import type {
  WarningKpiItem,
  WarningTrendPoint,
} from '@/features/hospital-warning/warning-overview/types/warning-overview'
import { mockDelay } from '@/mocks/mock-delay'

/**
 * 预警总览演示数据。
 * 字段仅用于跑通页面，不能当作正式接口字段。
 */

/** 科室选项，供筛选栏使用 */
export const mockWarningDepartments = [
  '急诊科',
  '重症医学科',
  '心血管、内分泌内科',
  '呼吸内科',
  '神经内科',
  '普外科',
] as const

/** 等级选项，供筛选栏使用 */
export const mockWarningSeverityOptions = [
  { value: 'critical', label: '高危' },
  { value: 'major', label: '中危' },
  { value: 'minor', label: '低危' },
] as const

const kpiItems: WarningKpiItem[] = [
  {
    key: 'total',
    label: '预警总数',
    value: 328,
    unit: '条',
    delta: -12,
    tone: 'primary',
    hint: '近 30 日累计触发',
  },
  {
    key: 'critical',
    label: '高危预警',
    value: 46,
    unit: '条',
    delta: 9,
    tone: 'danger',
    hint: '需 30 分钟内响应',
  },
  {
    key: 'pending',
    label: '待处置',
    value: 37,
    unit: '条',
    delta: -5,
    tone: 'warning',
    hint: '超时未处置将自动升级',
  },
  {
    key: 'handled',
    label: '处置完成率',
    value: 88,
    unit: '%',
    delta: 3,
    tone: 'success',
    hint: '目标值 ≥ 90%',
  },
]

const trendPoints: WarningTrendPoint[] = [
  { label: '09-28', total: 42, critical: 6, handled: 34 },
  { label: '09-29', total: 38, critical: 5, handled: 31 },
  { label: '09-30', total: 45, critical: 7, handled: 38 },
  { label: '10-01', total: 51, critical: 9, handled: 43 },
  { label: '10-02', total: 47, critical: 8, handled: 40 },
  { label: '10-03', total: 39, critical: 6, handled: 33 },
  { label: '10-04', total: 44, critical: 7, handled: 37 },
  { label: '10-05', total: 52, critical: 10, handled: 44 },
  { label: '10-06', total: 58, critical: 12, handled: 49 },
  { label: '10-07', total: 49, critical: 9, handled: 42 },
  { label: '10-08', total: 46, critical: 8, handled: 39 },
  { label: '10-09', total: 41, critical: 7, handled: 35 },
  { label: '10-10', total: 37, critical: 6, handled: 31 },
  { label: '10-11', total: 43, critical: 7, handled: 36 },
  { label: '10-12', total: 50, critical: 9, handled: 42 },
  { label: '10-13', total: 56, critical: 11, handled: 47 },
  { label: '10-14', total: 61, critical: 13, handled: 52 },
  { label: '10-15', total: 54, critical: 10, handled: 46 },
  { label: '10-16', total: 48, critical: 8, handled: 41 },
  { label: '10-17', total: 42, critical: 7, handled: 36 },
  { label: '10-18', total: 39, critical: 6, handled: 33 },
  { label: '10-19', total: 45, critical: 8, handled: 38 },
  { label: '10-20', total: 53, critical: 10, handled: 45 },
  { label: '10-21', total: 59, critical: 12, handled: 50 },
  { label: '10-22', total: 64, critical: 14, handled: 55 },
  { label: '10-23', total: 57, critical: 11, handled: 49 },
  { label: '10-24', total: 50, critical: 9, handled: 43 },
  { label: '10-25', total: 46, critical: 8, handled: 39 },
  { label: '10-26', total: 52, critical: 10, handled: 44 },
  { label: '10-27', total: 48, critical: 9, handled: 41 },
]

/** 读取 KPI 指标卡数据 */
export async function mockWarningKpis() {
  await mockDelay(200)
  return kpiItems
}

/** 读取预警趋势数据，默认返回近 30 日 */
export async function mockWarningTrend() {
  await mockDelay(200)
  return trendPoints
}
