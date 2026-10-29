import type { WarningSeverity, WarningStatus } from '../types/warning-overview'

/** 等级文案 */
export const WARNING_SEVERITY_LABELS: Record<WarningSeverity, string> = {
  critical: '高危',
  major: '中危',
  minor: '低危',
}

/** 等级对应的 Element Plus 标签类型 */
export const WARNING_SEVERITY_TAG_TYPES: Record<WarningSeverity, 'danger' | 'warning' | 'info'> = {
  critical: 'danger',
  major: 'warning',
  minor: 'info',
}

/** 处置状态文案 */
export const WARNING_STATUS_LABELS: Record<WarningStatus, string> = {
  pending: '待处置',
  processing: '处置中',
  handled: '已处置',
  ignored: '已忽略',
}

/** 处置状态对应的 Element Plus 标签类型 */
export const WARNING_STATUS_TAG_TYPES: Record<
  WarningStatus,
  'danger' | 'warning' | 'success' | 'info'
> = {
  pending: 'danger',
  processing: 'warning',
  handled: 'success',
  ignored: 'info',
}

/** 性别文案 */
export const WARNING_GENDER_LABELS = {
  male: '男',
  female: '女',
} as const

/** 时间范围快捷选项 */
export const WARNING_RANGE_OPTIONS = [
  { value: '7d', label: '近 7 天' },
  { value: '30d', label: '近 30 天' },
] as const
