import type { WarningHandleStatus, WarningLevel, WarningType } from '../types/warning-records'

/** 预警级别展示配置（Tag 类型与文案） */
export const WARNING_LEVEL_META: Record<WarningLevel, { label: string; tag: 'danger' | 'warning' | 'primary' | 'info' }> = {
  1: { label: 'Ⅰ级 危重', tag: 'danger' },
  2: { label: 'Ⅱ级 重度', tag: 'warning' },
  3: { label: 'Ⅲ级 中度', tag: 'primary' },
  4: { label: 'Ⅳ级 轻度', tag: 'info' },
}

export const WARNING_LEVEL_OPTIONS: Array<{ value: WarningLevel; label: string }> = [
  { value: 1, label: 'Ⅰ级 危重' },
  { value: 2, label: 'Ⅱ级 重度' },
  { value: 3, label: 'Ⅲ级 中度' },
  { value: 4, label: 'Ⅳ级 轻度' },
]

/** 预警类型展示文案 */
export const WARNING_TYPE_META: Record<WarningType, string> = {
  CRITICAL: '危急值',
  EARLY: '早期预警',
  VITAL: '生命体征',
  MEDICATION: '用药安全',
}

/** 处理状态展示配置（对齐后端状态机：PENDING/PROCESSING/HANDLED/IGNORED） */
export const WARNING_STATUS_META: Record<WarningHandleStatus, { label: string; tag: 'danger' | 'warning' | 'success' | 'info' }> = {
  PENDING: { label: '待处理', tag: 'danger' },
  PROCESSING: { label: '处理中', tag: 'warning' },
  PROCESSED: { label: '已处理', tag: 'success' },
  IGNORED: { label: '已忽略', tag: 'info' },
}

export const WARNING_STATUS_OPTIONS: Array<{ value: WarningHandleStatus; label: string }> = [
  { value: 'PENDING', label: '待处理' },
  { value: 'PROCESSING', label: '处理中' },
  { value: 'PROCESSED', label: '已处理' },
  { value: 'IGNORED', label: '已忽略' },
]
