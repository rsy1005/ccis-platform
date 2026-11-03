import type { LedgerPatient, PatientTag } from '@/features/handover-center/types/handover-patient'
import type { CustomRule, RuleCondition } from '@/features/handover-center/types/handover-settings'

export interface SpecialPatientRule {
  tag: PatientTag
  label: string
  /** 规则阈值说明 */
  hint?: string
}

/** 命中任一规则即进入特殊患者候选（可配置） */
export const SPECIAL_PATIENT_RULES: SpecialPatientRule[] = [
  { tag: 'INVASIVE', label: '有创机械通气' },
  { tag: 'NIV', label: '无创通气' },
  { tag: 'HIGH_FLOW', label: '高流量氧疗' },
  { tag: 'CRRT', label: 'CRRT' },
  { tag: 'ECMO', label: 'ECMO' },
  { tag: 'INTUBATION', label: '气管插管' },
  { tag: 'TRACHEOSTOMY', label: '气管切开' },
  { tag: 'CPR', label: '心肺复苏' },
  { tag: 'DEFIBRILLATION', label: '电除颤' },
  { tag: 'MULTI_DRUG_RESISTANT', label: '多重耐药菌' },
  { tag: 'CRITICAL_ILL', label: '病危' },
  { tag: 'SPECIAL_NURSING', label: '特级护理' },
  { tag: 'FIRST_NURSING', label: '一级护理' },
  { tag: 'PENDING_TRANSFER', label: '待转科', hint: '待转科超过 24 小时' },
  { tag: 'OVER_72H', label: '在区超 72 小时', hint: '默认 72 小时，可在设置页调整' },
]

export const SPECIAL_TAG_LABELS: Record<string, string> = Object.fromEntries(
  SPECIAL_PATIENT_RULES.map((rule) => [rule.tag, rule.label]),
)

/** 规则模板：叙述草稿（AI 就绪后由网关替换，失败回落此模板） */
export const NARRATIVE_TEMPLATE =
  '病员因“{chiefComplaint}”于 {admittedAt} 入{unit}，来时{consciousness}，{pupil}，{oxygen}。' +
  '心电监护示：HR {hr} 次/分，R {rr} 次/分，BP {bp} mmHg，SpO2 {spo2}%。' +
  '遵医嘱急查{exam}，结果示{examResult}。予{treatment}。' +
  '{lastTime} 生命体征：HR {hr}，R {rr}，BP {bp}，SpO2 {spo2}%。'

/** 英文导出模板字段（用于右侧预览与后端模板映射） */
export interface EnglishTemplateField {
  key: string
  label: string
  required: boolean
  group: 'basic' | 'exam' | 'treatment' | 'concern'
}

export const ENGLISH_TEMPLATE_FIELDS: EnglishTemplateField[] = [
  { key: 'medicalTeam', label: 'Medical Team', required: true, group: 'basic' },
  { key: 'bedNo', label: 'BED No.', required: true, group: 'basic' },
  { key: 'name', label: 'Name', required: true, group: 'basic' },
  { key: 'gender', label: 'Gender', required: true, group: 'basic' },
  { key: 'age', label: 'Age', required: true, group: 'basic' },
  { key: 'chiefComplaint', label: 'Chief Complaint', required: true, group: 'basic' },
  { key: 'vitals', label: 'T / HR / BP / RR / SpO2', required: true, group: 'basic' },
  { key: 'diagnoses', label: 'Diagnoses 1-5', required: true, group: 'basic' },
  { key: 'exams', label: 'Special Exams (6)', required: true, group: 'exam' },
  { key: 'ecmo', label: 'ECMO', required: false, group: 'treatment' },
  { key: 'respiratorySupport', label: 'Respiratory Support', required: true, group: 'treatment' },
  { key: 'vasoactive', label: 'Vasoactive Drugs', required: false, group: 'treatment' },
  { key: 'antibiotics', label: 'Antibiotics', required: false, group: 'treatment' },
  { key: 'crrt', label: 'CRRT Mode / Ultrafiltration', required: false, group: 'treatment' },
  { key: 'otherDrugs', label: 'Other Special Drugs', required: false, group: 'treatment' },
  { key: 'concerns', label: 'Concerns 1-3', required: true, group: 'concern' },
]

/** 自定义规则命中结果 */
export interface RuleMatch {
  ruleId: string
  ruleName: string
  /** 命中条件描述，展示在候选中 */
  detail: string
}

/**
 * 自定义特殊患者规则引擎（AND / OR 条件组合）。
 * 支持病情等级、标签、年龄、在区时长、待转时长、诊断文本。
 */
export function evaluateCustomRules(
  patient: LedgerPatient,
  rules: CustomRule[],
  now: Date = new Date(),
): RuleMatch[] {
  const admittedHours = (now.getTime() - new Date(patient.admittedAt).getTime()) / 3600_000
  return rules
    .filter((rule) => rule.enabled && rule.conditions.length > 0)
    .map((rule) => {
      const results = rule.conditions.map((condition) => ({
        condition,
        hit: matchCondition(patient, condition, admittedHours),
      }))
      const hit =
        rule.logic === 'AND' ? results.every((item) => item.hit) : results.some((item) => item.hit)
      if (!hit) {
        return null
      }
      const text = results
        .filter((item) => item.hit)
        .map((item) => conditionText(item.condition))
        .join(rule.logic === 'AND' ? ' 且 ' : ' 或 ')
      return { ruleId: rule.id, ruleName: rule.name, detail: text }
    })
    .filter((item): item is RuleMatch => item !== null)
}

function matchCondition(
  patient: LedgerPatient,
  condition: RuleCondition,
  admittedHours: number,
): boolean {
  const numeric = Number(condition.value)
  switch (condition.field) {
    case 'SEVERITY':
      return patient.severity === String(condition.value)
    case 'TAG':
      return patient.tags.includes(String(condition.value) as PatientTag)
    case 'CLINICAL_TAG':
      return patient.careTags.includes(String(condition.value) as LedgerPatient['careTags'][number])
    case 'AGE':
      return compare(patient.age, numeric, condition.op)
    case 'OVERSTAY_HOURS':
      return compare(admittedHours, numeric, condition.op)
    case 'PENDING_TRANSFER_HOURS':
      return (
        patient.tags.includes('PENDING_TRANSFER') && compare(admittedHours, numeric, condition.op)
      )
    case 'DIAGNOSIS':
      return patient.diagnosis.some((item) => item.includes(String(condition.value)))
    default:
      return false
  }
}

function compare(value: number, target: number, op: RuleCondition['op']): boolean {
  if (op === 'GTE') {
    return value >= target
  }
  if (op === 'LTE') {
    return value <= target
  }
  return value === target
}

function conditionText(condition: RuleCondition): string {
  const labels: Record<string, string> = {
    SEVERITY: '病情等级',
    TAG: '标签',
    CLINICAL_TAG: '关注标签',
    AGE: '年龄',
    OVERSTAY_HOURS: '在区时长',
    PENDING_TRANSFER_HOURS: '待转时长',
    DIAGNOSIS: '诊断',
  }
  const ops: Record<RuleCondition['op'], string> = {
    EQ: '=',
    GTE: '≥',
    LTE: '≤',
    CONTAINS: '包含',
  }
  return `${labels[condition.field] ?? condition.field} ${ops[condition.op]} ${condition.value}`
}
