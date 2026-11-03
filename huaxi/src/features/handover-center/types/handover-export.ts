import type { HandoverUnit, ShiftCode } from '@/features/handover-center/types/handover-unit'

export interface ExportFilter {
  dateFrom: string
  dateTo: string
  units: HandoverUnit[]
  shifts: ShiftCode[]
  templateId: string
}

export type ExportTaskStatus = 'GENERATING' | 'SUCCESS' | 'FAILED'

export interface ExportTask {
  id: string
  createdAt: string
  operator: string
  filter: ExportFilter
  fileName: string
  status: ExportTaskStatus
  /** 未锁定单导出时为预览水印版 */
  watermark: boolean
}

/** 校验问题粒度：定位到单元/班次/患者/字段 */
export type TemplateCheckKind =
  'SHEET_UNLOCKED' | 'SECTION_MISSING' | 'FIELD_MISSING' | 'SPECIAL_EMPTY'

export interface TemplateCheckIssue {
  id: string
  kind: TemplateCheckKind
  message: string
  unit: HandoverUnit
  shiftCode: ShiftCode
  sheetId: string
  /** 患者级问题才带 */
  patientId?: string
  patientName?: string
  sectionKey?: string
  sectionTitle?: string
  /** 可否跳转到对应交班单修改 */
  jumpable: boolean
}

/** 导出前置校验结果 */
export interface TemplateCheckResult {
  /** 兼容旧版：单元 · 区块 文案 */
  missingCells: string[]
  unlockedSheets: string[]
  emptySpecialPatients: string[]
  /** 新增：患者级 / 字段级定位 */
  issues: TemplateCheckIssue[]
  passed: boolean
}

/** 单元汇总行（对齐视频中 项目 × 早/中/夜/24h 表） */
export interface UnitSummaryRow {
  label: string
  morning: number
  afternoon: number
  night: number
  total: number
}

/** 导出模板 */
export interface ExportTemplate {
  id: string
  label: string
  description: string
  /** 表格结构：列标题，用于模板缩略预览 */
  columns: string[]
  /** 适用于哪些单元 */
  units: HandoverUnit[]
}
