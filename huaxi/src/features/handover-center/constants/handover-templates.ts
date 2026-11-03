import type { PatientTag } from '@/features/handover-center/types/handover-patient'
import type {
  CustomFieldDef,
  FieldTemplateConfig,
} from '@/features/handover-center/types/handover-settings'
import type { FillRole, HandoverUnit } from '@/features/handover-center/types/handover-unit'

/** 模板字段：id 即区块 values 的键 */
export interface TemplateField {
  id: string
  label: string
  kind: 'number' | 'text'
  role: FillRole | 'both'
  /** true 表示由台账/标签自动汇总，可手改但需留原因 */
  auto?: boolean
  /** 单位提示，如 %、次 */
  suffix?: string
  /** 必填（由字段模板配置决定） */
  required?: boolean
  /** 多行文本（自定义字段） */
  multiline?: boolean
}

export interface TemplateSection {
  key: string
  title: string
  type: 'summary' | 'detail' | 'counts' | 'text'
  fields?: TemplateField[]
  /** detail 区块的可选来源/去向项 */
  items?: { id: string; label: string }[]
}

export interface UnitTemplate {
  unit: HandoverUnit
  label: string
  shortLabel: string
  /** 顶部提示语，来自院方表格原话 */
  tip?: string
  summaryFields: TemplateField[]
  sections: TemplateSection[]
}

const SUMMARY_FIELDS: TemplateField[] = [
  { id: 'existing', label: '原有人数', kind: 'number', role: 'both', auto: true },
  { id: 'admitted', label: '新入总数', kind: 'number', role: 'both', auto: true },
  { id: 'left', label: '离开总数', kind: 'number', role: 'both', auto: true },
  { id: 'current', label: '现有总人数', kind: 'number', role: 'both', auto: true },
]

const NURSING_FIELDS: TemplateField[] = [
  { id: 'NURSE_IV', label: '静脉输液', kind: 'number', role: 'nurse', auto: true },
  { id: 'NURSE_CATH', label: '导尿', kind: 'number', role: 'nurse', auto: true },
  { id: 'NURSE_GASTRIC', label: '胃管护理', kind: 'number', role: 'nurse', auto: true },
  { id: 'NURSE_SPUTUM', label: '吸痰', kind: 'number', role: 'nurse', auto: true },
  { id: 'NURSE_TURN', label: '翻身拍背', kind: 'number', role: 'nurse', auto: true },
  { id: 'NURSE_ORAL', label: '口腔护理', kind: 'number', role: 'nurse', auto: true },
  { id: 'NURSE_PRESSURE', label: '压疮护理', kind: 'number', role: 'nurse', auto: true },
  { id: 'NURSE_SPECIMEN', label: '标本采集', kind: 'number', role: 'nurse', auto: true },
]

const INFECTION_FIELDS: TemplateField[] = [
  { id: 'INF_MDRO', label: '多重耐药菌', kind: 'number', role: 'nurse', auto: true },
  { id: 'INF_NOSO', label: '院内感染', kind: 'number', role: 'nurse', auto: true },
  { id: 'INF_ISOLATION', label: '隔离患者', kind: 'number', role: 'nurse', auto: true },
  { id: 'INF_INFECTIOUS', label: '传染病', kind: 'number', role: 'nurse', auto: true },
]

function techFields(list: { id: PatientTag; label: string }[]): TemplateField[] {
  return list.map((item) => ({
    id: item.id,
    label: item.label,
    kind: 'number' as const,
    role: 'doctor' as const,
    auto: true,
  }))
}

const RESCUE_TECH = techFields([
  { id: 'INVASIVE', label: '有创机械通气' },
  { id: 'NIV', label: '无创通气' },
  { id: 'HIGH_FLOW', label: '高流量氧疗' },
  { id: 'CRRT', label: 'CRRT' },
  { id: 'ECMO', label: 'ECMO' },
  { id: 'INTUBATION', label: '气管插管' },
  { id: 'TRACHEOSTOMY', label: '气管切开' },
  { id: 'CPR', label: '心肺复苏' },
  { id: 'DEFIBRILLATION', label: '电除颤' },
  { id: 'PRONE', label: '俯卧位通气' },
  { id: 'BIS', label: 'BIS 监测' },
  { id: 'NICOM', label: 'NICOM 监测' },
  { id: 'TRANSFUSION', label: '输血' },
  { id: 'RESTRAINT', label: '保护性约束' },
  { id: 'THREE_PROTECT', label: '三防护理' },
])

const DISEASE_FIELDS: TemplateField[] = [
  { id: 'DISEASE_AMI', label: '急性心肌梗死', kind: 'number', role: 'doctor' },
  { id: 'DISEASE_STROKE', label: '脑卒中', kind: 'number', role: 'doctor' },
  { id: 'DISEASE_PNEUMONIA', label: '重症肺炎', kind: 'number', role: 'doctor' },
  { id: 'DISEASE_SEPSIS', label: '脓毒症', kind: 'number', role: 'doctor' },
  { id: 'DISEASE_PANCREATITIS', label: '急性胰腺炎', kind: 'number', role: 'doctor' },
  { id: 'DISEASE_GI_BLEED', label: '消化道出血', kind: 'number', role: 'doctor' },
]

const RESCUE_SOURCES = [
  { id: 'SRC_TRAUMA', label: '创伤护理单元' },
  { id: 'SRC_STROKE', label: '卒中护理单元' },
  { id: 'SRC_TRIAGE', label: '预检候诊区护理单元' },
  { id: 'SRC_FEVER', label: '发热门诊转入' },
  { id: 'SRC_CHEST_PAIN', label: '胸痛中心转入' },
  { id: 'SRC_OBSERVE', label: '观察区转入' },
  { id: 'SRC_GENERAL', label: '普诊转入' },
  { id: 'SRC_AMBULANCE', label: '出诊转入' },
  { id: 'SRC_SUTURE', label: '清创间转入' },
  { id: 'SRC_JINJIANG', label: '锦江急诊转入' },
]

const RESCUE_DESTINATIONS = [
  { id: 'DST_WARD', label: '入院（华西院区，不含 EICU）' },
  { id: 'DST_EICU', label: '入院（EICU）' },
  { id: 'DST_JINJIANG', label: '入院（锦江区）' },
  { id: 'DST_TIANFU', label: '入院（天府院区）' },
  { id: 'DST_TRANSFER', label: '转诊' },
  { id: 'DST_OBSERVE', label: '转观察区' },
  { id: 'DST_DISCHARGE', label: '离院' },
  { id: 'DST_DEATH', label: '死亡' },
]

const OBSERVE_TECH = techFields([
  { id: 'NIV', label: '无创通气' },
  { id: 'HIGH_FLOW', label: '高流量氧疗' },
  { id: 'CRRT', label: 'CRRT' },
  { id: 'ECMO', label: 'ECMO' },
  { id: 'TRANSFUSION', label: '输血' },
  { id: 'DEFIBRILLATION', label: '电除颤' },
  { id: 'RESTRAINT', label: '保护性约束' },
  { id: 'THREE_PROTECT', label: '三防护理' },
])

const FEVER_TECH = techFields([
  { id: 'NIV', label: '无创通气' },
  { id: 'HIGH_FLOW', label: '高流量氧疗' },
  { id: 'CRRT', label: 'CRRT' },
  { id: 'ECMO', label: 'ECMO' },
  { id: 'TRANSFUSION', label: '输血' },
])

export const HANDOVER_TEMPLATES: Record<HandoverUnit, UnitTemplate> = {
  RESCUE: {
    unit: 'RESCUE',
    label: '抢救区',
    shortLabel: '抢',
    tip: '子项合计须与离区总数一致',
    summaryFields: SUMMARY_FIELDS,
    sections: [
      { key: 'admitDetail', title: '新入明细', type: 'detail', items: RESCUE_SOURCES },
      { key: 'leaveDetail', title: '离抢明细', type: 'detail', items: RESCUE_DESTINATIONS },
      { key: 'tech', title: '抢救技术', type: 'counts', fields: RESCUE_TECH },
      { key: 'disease', title: '重点病种', type: 'counts', fields: DISEASE_FIELDS },
      { key: 'infection', title: '感染相关', type: 'counts', fields: INFECTION_FIELDS },
      { key: 'nursing', title: '护理指标', type: 'counts', fields: NURSING_FIELDS },
    ],
  },
  OBSERVE: {
    unit: 'OBSERVE',
    label: '观察区（三抢）',
    shortLabel: '观',
    tip: '按 A / D / E 三组分别统计，合计与现有一致',
    summaryFields: [
      ...SUMMARY_FIELDS,
      { id: 'zoneA', label: 'A 组现有', kind: 'number', role: 'both', auto: true },
      { id: 'zoneD', label: 'D 组现有', kind: 'number', role: 'both', auto: true },
      { id: 'zoneE', label: 'E 组现有', kind: 'number', role: 'both', auto: true },
    ],
    sections: [
      {
        key: 'admitDetail',
        title: '新入明细',
        type: 'detail',
        items: [
          { id: 'SRC_CHEST_PAIN_2', label: '胸痛（二级）' },
          { id: 'SRC_CHEST_PAIN_3', label: '胸痛（三级）' },
          { id: 'SRC_RESCUE', label: '抢救区转入' },
          { id: 'SRC_GENERAL', label: '普诊转入' },
          { id: 'SRC_AMBULANCE', label: '出诊转入' },
          { id: 'SRC_GRASSROOTS', label: '基层转入' },
          { id: 'SRC_OTHER', label: '其他转入' },
        ],
      },
      {
        key: 'leaveDetail',
        title: '离开明细',
        type: 'detail',
        items: [
          { id: 'DST_RESCUE', label: '转抢救区' },
          { id: 'DST_EICU', label: '转 EICU' },
          { id: 'DST_WARD', label: '入院' },
          { id: 'DST_TRANSFER', label: '转诊' },
          { id: 'DST_DISCHARGE', label: '离院' },
          { id: 'DST_DEATH', label: '死亡' },
        ],
      },
      { key: 'tech', title: '抢救技术', type: 'counts', fields: OBSERVE_TECH },
      { key: 'infection', title: '感染相关', type: 'counts', fields: INFECTION_FIELDS },
      { key: 'nursing', title: '护理指标', type: 'counts', fields: NURSING_FIELDS },
    ],
  },
  FEVER: {
    unit: 'FEVER',
    label: '发热监护单元',
    shortLabel: '发',
    tip: '子区（发热门诊 / 三观 / 四观）分别统计后自动合计',
    summaryFields: [
      ...SUMMARY_FIELDS,
      { id: 'zoneClinic', label: '发热门诊现有', kind: 'number', role: 'both', auto: true },
      { id: 'zone3', label: '三观现有', kind: 'number', role: 'both', auto: true },
      { id: 'zone4', label: '四观现有', kind: 'number', role: 'both', auto: true },
    ],
    sections: [
      {
        key: 'admitDetail',
        title: '新入明细',
        type: 'detail',
        items: [
          { id: 'SRC_TRIAGE', label: '预检分诊转入' },
          { id: 'SRC_GENERAL', label: '普诊转入' },
          { id: 'SRC_RESCUE', label: '抢救区转入' },
          { id: 'SRC_OBSERVE', label: '观察区转入' },
          { id: 'SRC_DIRECT', label: '直接就诊' },
        ],
      },
      { key: 'leaveDetail', title: '离开明细', type: 'detail', items: RESCUE_DESTINATIONS },
      { key: 'tech', title: '治疗与抢救', type: 'counts', fields: FEVER_TECH },
      { key: 'infection', title: '感染相关', type: 'counts', fields: INFECTION_FIELDS },
      { key: 'nursing', title: '护理指标', type: 'counts', fields: NURSING_FIELDS },
    ],
  },
  EICU: {
    unit: 'EICU',
    label: 'EICU',
    shortLabel: 'E',
    tip: '危重技术按人次统计，现有按床位数统计',
    summaryFields: SUMMARY_FIELDS,
    sections: [
      {
        key: 'admitDetail',
        title: '新入明细',
        type: 'detail',
        items: [
          { id: 'SRC_RESCUE', label: '抢救区转入' },
          { id: 'SRC_OBSERVE', label: '观察区转入' },
          { id: 'SRC_WARD', label: '院内科室转入' },
          { id: 'SRC_OTHER_HOSPITAL', label: '外院转入' },
        ],
      },
      {
        key: 'leaveDetail',
        title: '离开明细',
        type: 'detail',
        items: [
          { id: 'DST_WARD', label: '转回普通病房' },
          { id: 'DST_TRANSFER', label: '转院' },
          { id: 'DST_DEATH', label: '死亡' },
          { id: 'DST_DISCHARGE', label: '离院' },
        ],
      },
      { key: 'tech', title: '危重技术', type: 'counts', fields: RESCUE_TECH },
      { key: 'infection', title: '感染相关', type: 'counts', fields: INFECTION_FIELDS },
      { key: 'nursing', title: '护理指标', type: 'counts', fields: NURSING_FIELDS },
    ],
  },
}

export function getUnitTemplate(unit: HandoverUnit): UnitTemplate {
  return HANDOVER_TEMPLATES[unit]
}

/**
 * 按设置页的字段模板配置解析单元模板：
 * 关闭的区块/字段不渲染，必填标记保留，自定义字段追加到「自定义字段」区块。
 */
export function resolveUnitTemplate(
  unit: HandoverUnit,
  config?: FieldTemplateConfig,
  customFields?: CustomFieldDef[],
): UnitTemplate {
  const template = getUnitTemplate(unit)
  if (!config) {
    return template
  }
  const summaryConfig = config.sections.find((section) => section.key === 'summary')
  const summaryFields = template.summaryFields
    .filter((field) => fieldEnabled(summaryConfig, field.id))
    .map((field) => withOverride(field, summaryConfig, field.id))

  const sections: TemplateSection[] = template.sections
    .filter((section) => sectionConfig(config, section.key)?.enabled !== false)
    .map((section) => {
      const override = sectionConfig(config, section.key)
      const fields = section.fields
        ?.filter((field) => fieldEnabled(override, field.id))
        .map((field) => withOverride(field, override, field.id))
      return { ...section, fields }
    })

  const custom = config.sections.find((section) => section.key === 'custom')
  if (custom?.enabled !== false && custom?.fields.length) {
    sections.push({
      key: 'custom',
      title: '自定义字段',
      type: 'text',
      fields: custom.fields
        .filter((field) => field.enabled)
        .map((field) => ({
          id: field.key,
          label: field.label,
          kind: 'text',
          role: 'both',
          required: field.required,
          multiline: customFields?.find((item) => item.key === field.key)?.type === 'textarea',
        })),
    })
  }

  return { ...template, summaryFields, sections }
}

function sectionConfig(config: FieldTemplateConfig, key: string) {
  return config.sections.find((section) => section.key === key)
}

function fieldEnabled(
  override: { fields: Array<{ key: string; enabled: boolean }> } | undefined,
  fieldId: string,
) {
  if (!override) {
    return true
  }
  const field = override.fields.find((item) => item.key === fieldId)
  return field ? field.enabled : true
}

function withOverride(
  field: TemplateField,
  override: { fields: Array<{ key: string; required: boolean }> } | undefined,
  fieldId: string,
): TemplateField {
  const config = override?.fields.find((item) => item.key === fieldId)
  return config ? { ...field, required: config.required } : field
}

/** 生成默认字段模板配置（设置页初始化用） */
export function buildDefaultFieldTemplates(): FieldTemplateConfig[] {
  return (Object.keys(HANDOVER_TEMPLATES) as HandoverUnit[]).map((unit) => {
    const template = HANDOVER_TEMPLATES[unit]
    return {
      unit,
      sections: [
        {
          key: 'summary',
          title: '人数汇总',
          enabled: true,
          fields: template.summaryFields.map((field) => ({
            key: field.id,
            label: field.label,
            enabled: true,
            required: true,
          })),
        },
        ...template.sections.map((section) => ({
          key: section.key,
          title: section.title,
          enabled: true,
          fields: [
            ...(section.fields ?? []).map((field) => ({
              key: field.id,
              label: field.label,
              enabled: true,
              required: false,
            })),
            ...(section.items ?? []).map((item) => ({
              key: item.id,
              label: item.label,
              enabled: true,
              required: false,
            })),
          ],
        })),
        { key: 'custom', title: '自定义字段', enabled: true, fields: [] },
      ],
    }
  })
}
