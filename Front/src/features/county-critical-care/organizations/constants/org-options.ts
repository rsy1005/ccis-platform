import type {
  CooperationType,
  DepartmentStatus,
  MemberStatus,
  OrgLevel,
  OrgVerifyStatus,
} from '../types/organizations'

export type OrgTagType = 'primary' | 'success' | 'warning' | 'info' | 'danger'

export const ORG_LEVEL_META: Record<OrgLevel, { label: string; tag: OrgTagType }> = {
  PRIMARY: { label: '一级机构', tag: 'info' },
  SECONDARY: { label: '二级机构', tag: 'primary' },
  TERTIARY: { label: '三级机构', tag: 'success' },
}

export const ORG_VERIFY_META: Record<OrgVerifyStatus, { label: string; tag: OrgTagType }> = {
  VERIFIED: { label: '已核实', tag: 'success' },
  PENDING: { label: '待核实', tag: 'warning' },
  REJECTED: { label: '已驳回', tag: 'danger' },
}

export const COOPERATION_TYPE_META: Record<CooperationType, { label: string }> = {
  CONSULTATION: { label: '远程会诊' },
  TRANSFER: { label: '双向转诊' },
  TRAINING: { label: '教学培训' },
  SUPPORT: { label: '专家巡诊' },
}

export const DEPARTMENT_STATUS_META: Record<DepartmentStatus, { label: string; tag: OrgTagType }> =
  {
    ENABLED: { label: '启用', tag: 'success' },
    DISABLED: { label: '已停用', tag: 'info' },
  }

export const MEMBER_STATUS_META: Record<MemberStatus, { label: string; tag: OrgTagType }> = {
  ACTIVE: { label: '在职', tag: 'success' },
  INACTIVE: { label: '离职', tag: 'info' },
}

/** 成员专家筛选下拉项（'' 全部由 clearable 承担） */
export const MEMBER_EXPERT_OPTIONS: Array<{ value: 'YES' | 'NO'; label: string }> = [
  { value: 'YES', label: '仅专家' },
  { value: 'NO', label: '非专家' },
]

function toOptions<T extends string>(meta: Record<T, { label: string }>) {
  return (Object.keys(meta) as T[]).map((value) => ({ value, label: meta[value].label }))
}

export const ORG_LEVEL_OPTIONS = toOptions(ORG_LEVEL_META)
export const ORG_VERIFY_OPTIONS = toOptions(ORG_VERIFY_META)
export const COOPERATION_TYPE_OPTIONS = toOptions(COOPERATION_TYPE_META)
export const DEPARTMENT_STATUS_OPTIONS = toOptions(DEPARTMENT_STATUS_META)
export const MEMBER_STATUS_OPTIONS = toOptions(MEMBER_STATUS_META)
