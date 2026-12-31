import type {
  IndicatorCategory,
  RuleLevel,
  RuleOperator,
  RuleStatus,
  RuleWindow,
  RunStatus,
  RunTrigger,
} from '../types/quality-rule'

export const RULE_LEVEL_OPTIONS: Array<{ value: RuleLevel; label: string }> = [
  { value: 'level1', label: '1 级 严重' },
  { value: 'level2', label: '2 级 一般' },
  { value: 'level3', label: '3 级 轻微' },
]

export const RULE_LEVEL_LABELS: Record<RuleLevel, string> = {
  level1: '1 级 严重',
  level2: '2 级 一般',
  level3: '3 级 轻微',
}

export const RULE_LEVEL_TAG_TYPES: Record<RuleLevel, 'danger' | 'warning' | 'info'> = {
  level1: 'danger',
  level2: 'warning',
  level3: 'info',
}

export const RULE_OPERATOR_OPTIONS: Array<{ value: RuleOperator; label: string }> = [
  { value: 'gt', label: '大于' },
  { value: 'gte', label: '大于等于' },
  { value: 'lt', label: '小于' },
  { value: 'lte', label: '小于等于' },
  { value: 'eq', label: '等于' },
  { value: 'neq', label: '不等于' },
]

export const RULE_OPERATOR_LABELS: Record<RuleOperator, string> = {
  gt: '大于',
  gte: '大于等于',
  lt: '小于',
  lte: '小于等于',
  eq: '等于',
  neq: '不等于',
}

export const RULE_OPERATOR_SYMBOLS: Record<RuleOperator, string> = {
  gt: '>',
  gte: '≥',
  lt: '<',
  lte: '≤',
  eq: '=',
  neq: '≠',
}

export const RULE_WINDOW_OPTIONS: Array<{ value: RuleWindow; label: string }> = [
  { value: '24h', label: '最近 24 小时' },
  { value: '7d', label: '最近 7 天' },
  { value: '30d', label: '最近 30 天' },
  { value: 'cycle', label: '当前统计周期' },
]

export const RULE_WINDOW_LABELS: Record<RuleWindow, string> = {
  '24h': '最近 24 小时',
  '7d': '最近 7 天',
  '30d': '最近 30 天',
  cycle: '当前统计周期',
}

export const RULE_STATUS_LABELS: Record<RuleStatus, string> = {
  enabled: '启用中',
  disabled: '已停用',
}

export const RUN_TRIGGER_LABELS: Record<RunTrigger, string> = {
  manual: '手动执行',
  schedule: '定时执行',
}

export const RUN_STATUS_LABELS: Record<RunStatus, string> = {
  success: '成功',
  partial: '部分成功',
  failed: '失败',
}

export const RUN_STATUS_TAG_TYPES: Record<RunStatus, 'success' | 'warning' | 'danger'> = {
  success: 'success',
  partial: 'warning',
  failed: 'danger',
}

export const INDICATOR_CATEGORY_OPTIONS: Array<{
  value: IndicatorCategory
  label: string
}> = [
  { value: 'timeliness', label: '时效' },
  { value: 'safety', label: '安全' },
  { value: 'completeness', label: '完整性' },
  { value: 'efficiency', label: '效率' },
]

export const INDICATOR_CATEGORY_LABELS: Record<IndicatorCategory, string> = {
  timeliness: '时效',
  safety: '安全',
  completeness: '完整性',
  efficiency: '效率',
  other: '其他',
}
