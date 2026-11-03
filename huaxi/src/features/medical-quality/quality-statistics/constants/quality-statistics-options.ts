import type {
  QualityPeriod,
  QualityReportCategory,
  QualityReportFilter,
} from '../types/quality-statistics'

/** 报表分类文案 */
export const QUALITY_REPORT_CATEGORY_LABELS: Record<QualityReportCategory, string> = {
  volume: '业务量',
  efficiency: '时效',
  diagnosis: '病种',
  organization: '机构',
  quality: '质控',
}

/** 报表筛选项文案 */
export const QUALITY_REPORT_FILTER_LABELS: Record<QualityReportFilter, string> = {
  all: '全部',
  ...QUALITY_REPORT_CATEGORY_LABELS,
}

/** 统计周期文案 */
export const QUALITY_PERIOD_LABELS: Record<QualityPeriod, string> = {
  day: '日',
  week: '周',
  month: '月',
  custom: '自定义',
}

/** 统计周期筛选项 */
export const QUALITY_PERIOD_OPTIONS: QualityPeriod[] = ['day', 'week', 'month', 'custom']
