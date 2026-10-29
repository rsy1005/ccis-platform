import type {
  QualityKpiItem,
  QualityPeriod,
  QualityReportRow,
  QualityStatisticsData,
  QualityStatusSlice,
  QualityTrendPoint,
} from '@/features/medical-quality/quality-statistics/types/quality-statistics'
import { mockDelay } from '@/mocks/mock-delay'

/** 演示指标：问题闭环率、按时完成率按状态分布推导 */
const KPIS: QualityKpiItem[] = [
  {
    key: 'closedRate',
    label: '问题闭环率',
    value: 35.7,
    suffix: '%',
    hint: '已闭环问题数 / 问题总数',
  },
  {
    key: 'onTimeRate',
    label: '整改按时完成率',
    value: 80,
    suffix: '%',
    hint: '按期限闭环问题数 / 已闭环问题数',
  },
  {
    key: 'weekFound',
    label: '本周发现问题数',
    value: 0,
    suffix: '项',
    hint: '本周一 00:00 起累计登记问题数',
  },
]

/** 问题状态分布：合计 14 条，已销号 5 条对应 35.7% 闭环率 */
const STATUS_SLICES: QualityStatusSlice[] = [
  { label: '已销号', value: 5 },
  { label: '整改中', value: 4 },
  { label: '待整改', value: 3 },
  { label: '待复评', value: 2 },
]

interface TrendPreset {
  periodLabel: string
  trend: QualityTrendPoint[]
}

const TREND_PRESETS: Record<Exclude<QualityPeriod, '自定义'>, TrendPreset> = {
  周: {
    periodLabel: '近 8 周（8/31 - 10/23）',
    trend: [
      { label: '8/31', found: 1, closed: 1 },
      { label: '9/7', found: 2, closed: 1 },
      { label: '9/14', found: 1, closed: 2 },
      { label: '9/21', found: 2, closed: 0 },
      { label: '9/28', found: 3, closed: 0 },
      { label: '10/5', found: 2, closed: 0 },
      { label: '10/12', found: 1, closed: 0 },
      { label: '10/19', found: 0, closed: 0 },
    ],
  },
  日: {
    periodLabel: '近 7 日（10/17 - 10/23）',
    trend: [
      { label: '10/17', found: 2, closed: 1 },
      { label: '10/18', found: 1, closed: 0 },
      { label: '10/19', found: 3, closed: 2 },
      { label: '10/20', found: 0, closed: 1 },
      { label: '10/21', found: 1, closed: 0 },
      { label: '10/22', found: 2, closed: 1 },
      { label: '10/23', found: 1, closed: 0 },
    ],
  },
  月: {
    periodLabel: '近 6 月（5/1 - 10/23）',
    trend: [
      { label: '5 月', found: 4, closed: 2 },
      { label: '6 月', found: 3, closed: 1 },
      { label: '7 月', found: 5, closed: 3 },
      { label: '8 月', found: 2, closed: 2 },
      { label: '9 月', found: 6, closed: 3 },
      { label: '10 月', found: 4, closed: 2 },
    ],
  },
}

/** 报表目录：仅保留原型中的两条，其余分类为空态 */
const REPORTS: QualityReportRow[] = [
  {
    id: 1,
    name: '质控整改台账',
    category: '质控',
    content: '全院质量问题的登记、整改、复评与销号记录',
    dimension: '不限',
    formats: ['Excel'],
  },
  {
    id: 2,
    name: '急救时效统计',
    category: '时效',
    content: '到院反应时长、现场处置时长、转运时长的分位统计',
    dimension: '日 / 周',
    formats: ['Excel', 'PDF'],
    pending: true,
  },
]

/**
 * 业务统计演示数据。
 * 内容按原型截图整理，切换周期时返回对应的周期文案与走势。
 */
export async function mockQualityStatistics(period: QualityPeriod): Promise<QualityStatisticsData> {
  await mockDelay(200)
  const preset = period === '自定义' ? TREND_PRESETS.周 : TREND_PRESETS[period]
  return {
    periodLabel: preset.periodLabel,
    kpis: KPIS,
    statusSlices: STATUS_SLICES,
    trend: preset.trend,
    reports: REPORTS,
  }
}
