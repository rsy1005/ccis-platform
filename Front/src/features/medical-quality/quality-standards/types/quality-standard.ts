/** 标准分类 */
export type StandardCategory =
  'core_system' | 'medical_record' | 'clinical_pathway' | 'infection' | 'nursing'

/** 标准状态 */
export type StandardStatus = 'enabled' | 'disabled' | 'archived'

/** 质控标准默认级别 */
export type StandardDefaultLevel = 'severe' | 'general' | 'minor'

/** 检查项 */
export interface StandardCheckItem {
  id: number
  name: string
  requirement: string
}

/** 质控标准 */
export interface QualityStandard {
  id: number
  code: string
  name: string
  category: StandardCategory
  /** 适用范围，全院填「全院」 */
  applicableScope: string
  description: string
  /** 目标达标率，0-100 */
  targetRate: number
  /** 默认级别 */
  defaultLevel: StandardDefaultLevel
  /** 默认整改期限，单位天 */
  defaultDueDays: number
  items: StandardCheckItem[]
  status: StandardStatus
  /** 版本号 */
  versionNo: string
  updatedAt: string
  updatedBy: string
}

/** 标准版本记录 */
export interface StandardVersionRecord {
  version: string
  updatedAt: string
  updatedBy: string
  note: string
  itemCount: number
}

/** 标准列表查询 */
export interface StandardQuery {
  pageNum: number
  pageSize: number
  keyword?: string
  category?: StandardCategory | ''
  status?: StandardStatus | ''
}

/** 标准统计摘要 */
export interface StandardSummary {
  total: number
  enabled: number
  disabled: number
  archived: number
  departments: number
}

/** 标准列表响应 */
export interface StandardPageData {
  list: QualityStandard[]
  total: number
  summary: StandardSummary
}

/** 标准详情 */
export interface StandardDetail {
  standard: QualityStandard
  versions: StandardVersionRecord[]
}

/** 检查项入参 */
export interface StandardItemInput {
  id?: number
  name: string
  requirement: string
}

/** 新增 / 修改标准入参 */
export interface StandardPayload {
  /** 标准编码，编辑时由列表行携带；新增交由后端校验/生成 */
  code?: string
  name: string
  category: StandardCategory
  applicableScope: string
  description: string
  /** 目标达标率，0-100 */
  targetRate: number
  /** 默认级别 */
  defaultLevel: StandardDefaultLevel
  /** 默认整改期限，单位天 */
  defaultDueDays: number
  items: StandardItemInput[]
  /** 修改时必填，作为版本变更说明 */
  changeNote?: string
}
