import type {
  QualityActionKey,
  QualityLevelKey,
  QualitySourceKey,
  QualityStatusKey,
} from '../types/quality-board'

/** 问题来源文案 */
export const QUALITY_SOURCE_LABELS: Record<QualitySourceKey, string> = {
  'rule-warning': '规则预警',
  'green-channel': '绿色通道超时',
  'qc-inspection': '质控检查',
  complaint: '投诉反馈',
  manual: '人工登记',
}

/** 问题级别文案 */
export const QUALITY_LEVEL_LABELS: Record<QualityLevelKey, string> = {
  severe: '1 级 严重',
  general: '2 级 一般',
  minor: '3 级 轻微',
}

/** 整改状态文案 */
export const QUALITY_STATUS_LABELS: Record<QualityStatusKey, string> = {
  pending: '待整改',
  rectifying: '整改中',
  reviewing: '待复评',
  closed: '已销号',
}

/** 整改状态标签色调 */
export const QUALITY_STATUS_TONES: Record<QualityStatusKey, string> = {
  pending: 'is-danger',
  rectifying: 'is-warning',
  reviewing: 'is-review',
  closed: 'is-success',
}

/** 问题级别标签色调 */
export const QUALITY_LEVEL_TONES: Record<QualityLevelKey, string> = {
  severe: 'is-danger',
  general: 'is-warning',
  minor: 'is-info',
}

/** 整改动作文案 */
export const QUALITY_ACTION_LABELS: Record<QualityActionKey, string> = {
  start: '开始整改',
  'submit-review': '提交复评',
  close: '确认销号',
}

/** 问题来源筛选选项 */
export const QUALITY_SOURCE_OPTIONS: { value: QualitySourceKey; label: string }[] = [
  { value: 'rule-warning', label: QUALITY_SOURCE_LABELS['rule-warning'] },
  { value: 'green-channel', label: QUALITY_SOURCE_LABELS['green-channel'] },
  { value: 'qc-inspection', label: QUALITY_SOURCE_LABELS['qc-inspection'] },
  { value: 'complaint', label: QUALITY_SOURCE_LABELS.complaint },
  { value: 'manual', label: QUALITY_SOURCE_LABELS.manual },
]

/** 问题级别筛选选项 */
export const QUALITY_LEVEL_OPTIONS: { value: QualityLevelKey; label: string }[] = [
  { value: 'severe', label: QUALITY_LEVEL_LABELS.severe },
  { value: 'general', label: QUALITY_LEVEL_LABELS.general },
  { value: 'minor', label: QUALITY_LEVEL_LABELS.minor },
]

/** 整改状态筛选选项 */
export const QUALITY_STATUS_OPTIONS: { value: QualityStatusKey; label: string }[] = [
  { value: 'pending', label: QUALITY_STATUS_LABELS.pending },
  { value: 'rectifying', label: QUALITY_STATUS_LABELS.rectifying },
  { value: 'reviewing', label: QUALITY_STATUS_LABELS.reviewing },
  { value: 'closed', label: QUALITY_STATUS_LABELS.closed },
]
