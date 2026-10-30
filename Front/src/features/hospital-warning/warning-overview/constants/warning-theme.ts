import type { WarningActionKey, WarningSeverity, WarningStatusKey } from '../types/warning-overview'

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

/** 时间范围快捷选项 */
export const WARNING_RANGE_OPTIONS = [
  { value: '7d', label: '近 7 天' },
  { value: '30d', label: '近 30 天' },
] as const

/** 处置状态文案 */
export const WARNING_STATUS_LABELS: Record<WarningStatusKey, string> = {
  pending: '待处置',
  processing: '处置中',
  closed: '已闭环',
  escalated: '已升级',
  ignored: '已忽略',
}

/** 处置状态色调，对应表格标签样式 */
export const WARNING_STATUS_TONES: Record<WarningStatusKey, string> = {
  pending: 'is-danger',
  processing: 'is-warning',
  closed: 'is-success',
  escalated: 'is-escalated',
  ignored: 'is-muted',
}

/** 处置动作文案 */
export const WARNING_ACTION_LABELS: Record<WarningActionKey, string> = {
  confirm: '确认',
  process: '处置',
  close: '闭环',
  escalate: '升级',
  ignore: '忽略',
}
