import type { ClinicalTag, PatientTag } from '@/features/handover-center/types/handover-patient'
import type {
  HandoverUnit,
  RoleKey,
  ShiftOverride,
  ShiftTemplate,
} from '@/features/handover-center/types/handover-unit'

export interface CandidateRuleConfig {
  tag: PatientTag
  enabled: boolean
  thresholdHours?: number
}

/** 自定义特殊患者规则：字段 + 操作符 + 阈值，可组合 AND / OR */
export type RuleField =
  | 'SEVERITY'
  | 'TAG'
  | 'AGE'
  | 'OVERSTAY_HOURS'
  | 'PENDING_TRANSFER_HOURS'
  | 'DIAGNOSIS'
  | 'CLINICAL_TAG'

export type RuleOperator = 'EQ' | 'GTE' | 'LTE' | 'CONTAINS'

export interface RuleCondition {
  field: RuleField
  op: RuleOperator
  /** 枚举字段存编码，数值字段存数字，文本字段存文本 */
  value: string | number
}

export interface CustomRule {
  id: string
  name: string
  logic: 'AND' | 'OR'
  enabled: boolean
  conditions: RuleCondition[]
}

/** 字段编辑器类型：数值 / 文本 / 多行文本 */
export type FieldEditorType = 'number' | 'text' | 'textarea'

export interface TemplateFieldOverride {
  key: string
  label: string
  enabled: boolean
  required: boolean
}

export interface TemplateSectionOverride {
  key: string
  title: string
  enabled: boolean
  fields: TemplateFieldOverride[]
}

/** 科室自定义字段，追加到「自定义字段」区块 */
export interface CustomFieldDef {
  key: string
  label: string
  type: FieldEditorType
  /** 固定为 custom，预留分组能力 */
  sectionKey: string
  /** 该单元 */
  unit: HandoverUnit
}

/** 交班字段模板配置（按单元） */
export interface FieldTemplateConfig {
  unit: HandoverUnit
  sections: TemplateSectionOverride[]
}

/** 权限矩阵：角色 × 能力 */
export interface RolePermission {
  role: RoleKey
  label: string
  view: boolean
  fillDoctor: boolean
  fillNurse: boolean
  review: boolean
  receive: boolean
  export: boolean
  settings: boolean
}

/** 审核流程配置 */
export interface ReviewFlowConfig {
  /** 是否必须护士长审核（关闭后提交即可签收） */
  requireHeadNurseReview: boolean
  /** 是否必须接班医师签收才能锁定 */
  requireReceiverDoctorSign: boolean
  /** 可执行审核的角色 */
  reviewerRoles: RoleKey[]
  /** 锁定后是否允许退回 */
  allowRejectAfterLock: boolean
}

/** 签名规则 */
export interface SignatureConfig {
  /** 提交前是否必须签名 */
  required: boolean
  /** 签名有效期（小时），超时需重新签名 */
  validityHours: number
  /** 锁定后是否允许退回 */
  allowRejectAfterLock: boolean
  /** 电子签章展示名称（真实签章需接入 CA，前端仅留痕） */
  stampName: string
}

export interface HandoverSettings {
  /** 交班日切点小时，默认 8 */
  cutHour: number
  /** 在区超时阈值（小时） */
  over72hHours: number
  /** 待转科阈值（小时） */
  pendingTransferHours: number
  /** 内置标签规则开关 */
  candidateRules: CandidateRuleConfig[]
  /** 自定义规则（条件组合） */
  customRules: CustomRule[]
  /** 字段模板（按单元） */
  fieldTemplates: FieldTemplateConfig[]
  /** 科室自定义字段 */
  customFields: CustomFieldDef[]
  /** 角色权限矩阵 */
  permissions: RolePermission[]
  /** 审核流程 */
  reviewFlow: ReviewFlowConfig
  /** 签名规则 */
  signature: SignatureConfig
  /** 班次模板 */
  shiftTemplates: ShiftTemplate[]
  /** 按交班日覆盖 */
  shiftOverrides: ShiftOverride[]
  nursingItems: string[]
  /** 各单元床位数，用于现有数交叉校验 */
  unitBeds: Record<HandoverUnit, number>
}

export interface ShiftConfigForm {
  cutHour: number
  over72hHours: number
  pendingTransferHours: number
}

/** 规则字段下拉选项 */
export const RULE_FIELD_OPTIONS: Array<{
  value: RuleField
  label: string
  kind: 'number' | 'text' | 'enum'
}> = [
  { value: 'SEVERITY', label: '病情等级', kind: 'enum' },
  { value: 'TAG', label: '护理/设备标签', kind: 'enum' },
  { value: 'CLINICAL_TAG', label: '交班关注标签', kind: 'enum' },
  { value: 'AGE', label: '年龄（岁）', kind: 'number' },
  { value: 'OVERSTAY_HOURS', label: '在区时长（小时）', kind: 'number' },
  { value: 'PENDING_TRANSFER_HOURS', label: '待转时长（小时）', kind: 'number' },
  { value: 'DIAGNOSIS', label: '诊断包含', kind: 'text' },
]

export const RULE_OPERATOR_OPTIONS: Array<{ value: RuleOperator; label: string }> = [
  { value: 'EQ', label: '等于' },
  { value: 'GTE', label: '大于等于' },
  { value: 'LTE', label: '小于等于' },
  { value: 'CONTAINS', label: '包含' },
]

export const RULE_FIELD_ENUM: Partial<Record<RuleField, string[]>> = {
  SEVERITY: ['CRITICAL', 'URGENT', 'GENERAL'],
}

export const ROLE_OPTIONS: Array<{ value: RoleKey; label: string }> = [
  { value: 'doctor', label: '医生' },
  { value: 'nurse', label: '护理' },
  { value: 'headNurse', label: '护士长' },
  { value: 'receiverDoctor', label: '接班医师' },
]

export const CLINICAL_TAG_VALUES: ClinicalTag[] = [
  'CONSULT_PENDING',
  'TRANSFER_PENDING',
  'SURGERY_PENDING',
  'EXAM_PENDING',
  'ALLERGY',
  'KEY_ORDER',
  'ISOLATION',
  'NEW_CHANGE',
  'OVERSTAY',
]

/** 默认角色权限矩阵（设置页可改） */
export const DEFAULT_ROLE_PERMISSIONS: RolePermission[] = [
  {
    role: 'doctor',
    label: '医生',
    view: true,
    fillDoctor: true,
    fillNurse: false,
    review: false,
    receive: false,
    export: true,
    settings: false,
  },
  {
    role: 'nurse',
    label: '护理',
    view: true,
    fillDoctor: false,
    fillNurse: true,
    review: false,
    receive: false,
    export: false,
    settings: false,
  },
  {
    role: 'headNurse',
    label: '护士长',
    view: true,
    fillDoctor: false,
    fillNurse: false,
    review: true,
    receive: false,
    export: true,
    settings: true,
  },
  {
    role: 'receiverDoctor',
    label: '接班医师',
    view: true,
    fillDoctor: false,
    fillNurse: false,
    review: false,
    receive: true,
    export: true,
    settings: false,
  },
]

export const DEFAULT_REVIEW_FLOW: ReviewFlowConfig = {
  requireHeadNurseReview: true,
  requireReceiverDoctorSign: true,
  reviewerRoles: ['headNurse'],
  allowRejectAfterLock: false,
}

export const DEFAULT_SIGNATURE_CONFIG: SignatureConfig = {
  required: true,
  validityHours: 12,
  allowRejectAfterLock: false,
  stampName: '四川大学华西医院急诊科',
}
