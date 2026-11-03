import type {
  StandardCategory,
  StandardDefaultLevel,
  StandardStatus,
} from '../types/quality-standard'

export const STANDARD_CATEGORY_OPTIONS: Array<{
  value: StandardCategory
  label: string
}> = [
  { value: 'core_system', label: '核心制度' },
  { value: 'medical_record', label: '病历质量' },
  { value: 'clinical_pathway', label: '诊疗规范' },
  { value: 'infection', label: '院感防控' },
  { value: 'nursing', label: '护理质量' },
]

export const STANDARD_CATEGORY_LABELS: Record<StandardCategory, string> = {
  core_system: '核心制度',
  medical_record: '病历质量',
  clinical_pathway: '诊疗规范',
  infection: '院感防控',
  nursing: '护理质量',
}

export const STANDARD_STATUS_OPTIONS: Array<{
  value: StandardStatus
  label: string
}> = [
  { value: 'enabled', label: '启用中' },
  { value: 'disabled', label: '已停用' },
  { value: 'archived', label: '已归档' },
]

export const STANDARD_STATUS_LABELS: Record<StandardStatus, string> = {
  enabled: '启用中',
  disabled: '已停用',
  archived: '已归档',
}

export const STANDARD_STATUS_TAG_TYPES: Record<StandardStatus, 'success' | 'info' | 'warning'> = {
  enabled: 'success',
  disabled: 'info',
  archived: 'warning',
}

export const STANDARD_DEFAULT_LEVEL_OPTIONS: Array<{
  value: StandardDefaultLevel
  label: string
}> = [
  { value: 'severe', label: '严重' },
  { value: 'general', label: '一般' },
  { value: 'minor', label: '轻微' },
]

export const STANDARD_DEFAULT_LEVEL_LABELS: Record<StandardDefaultLevel, string> = {
  severe: '严重',
  general: '一般',
  minor: '轻微',
}
