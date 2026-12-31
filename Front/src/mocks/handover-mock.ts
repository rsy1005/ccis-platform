import type {
  ExportFilter,
  ExportTask,
  TemplateCheckIssue,
  TemplateCheckResult,
  UnitSummaryRow,
} from '@/features/handover-center/types/handover-export'
import type {
  LedgerPatient,
  PatientEvent,
  PatientHandoverRecord,
  PatientTag,
  PendingAdmitAction,
  UnitStats,
  WorkbenchHighlight,
} from '@/features/handover-center/types/handover-patient'
import type { HandoverSettings } from '@/features/handover-center/types/handover-settings'
import type {
  CellFlag,
  HandoverSheet,
  HandoverTodo,
  SectionValue,
  SheetActionResult,
  ShiftMatrixRow,
} from '@/features/handover-center/types/handover-sheet'
import type {
  HandoverUnit,
  ShiftCode,
  ShiftWindow,
} from '@/features/handover-center/types/handover-unit'
import type {
  SpecialCandidate,
  SpecialPatientCard,
} from '@/features/handover-center/types/special-patient'
import {
  computeAutoSections,
  computeUnitStats,
  firstLeaveAt,
  restoreAutoField,
} from '@/composables/useAutoDraft'
import {
  businessDateOf,
  currentShiftWindow,
  getShiftWindow,
  SHIFT_LABELS,
} from '@/composables/useShiftWindow'
import {
  buildDefaultFieldTemplates,
  getUnitTemplate,
  resolveUnitTemplate,
} from '@/features/handover-center/constants/handover-templates'
import { configureShift } from '@/features/handover-center/constants/shift-config'
import {
  evaluateCustomRules,
  NARRATIVE_TEMPLATE,
  SPECIAL_PATIENT_RULES,
  SPECIAL_TAG_LABELS,
} from '@/features/handover-center/constants/special-patient-rules'
import {
  DEFAULT_REVIEW_FLOW,
  DEFAULT_ROLE_PERMISSIONS,
  DEFAULT_SIGNATURE_CONFIG,
} from '@/features/handover-center/types/handover-settings'
import { DEFAULT_SHIFT_TEMPLATES } from '@/features/handover-center/types/handover-unit'
import { mockDelay } from '@/mocks/mock-delay'

export const HANDOVER_BUSINESS_DATE = businessDateOf(new Date())

const MORNING = getShiftWindow(HANDOVER_BUSINESS_DATE, 'MORNING')
const AFTERNOON = getShiftWindow(HANDOVER_BUSINESS_DATE, 'AFTERNOON')

function addDays(dateKey: string, delta: number): string {
  const [year, month, day] = dateKey.split('-').map(Number)
  const date = new Date(year, month - 1, day + delta)
  const m = String(date.getMonth() + 1).padStart(2, '0')
  const d = String(date.getDate()).padStart(2, '0')
  return `${date.getFullYear()}-${m}-${d}`
}

function shiftStart(dateKey: string, shift: ShiftCode): Date {
  return new Date(getShiftWindow(dateKey, shift).startAt)
}

function plusHours(date: Date, hours: number): string {
  return new Date(date.getTime() + hours * 3600_000).toISOString()
}

function makePatient(
  index: number,
  unit: HandoverUnit,
  input: {
    name: string
    gender: 'male' | 'female'
    age: number
    bedNo: string
    zone?: string
    source: string
    admittedAt: string
    tags?: PatientTag[]
    careTags?: LedgerPatient['careTags']
    allergy?: string
    severity?: LedgerPatient['severity']
    status?: LedgerPatient['status']
    pendingState?: LedgerPatient['pendingState']
    diagnosis?: string[]
    patientId?: number | null
    patientNo?: string | null
    lastShiftNote?: string
  },
): LedgerPatient {
  return {
    id: `hp-${String(index).padStart(2, '0')}`,
    patientId: input.patientId ?? null,
    patientNo: input.patientNo ?? null,
    regNo: `00452${String(9000 + index).slice(-4)}`,
    unit,
    zone: input.zone,
    bedNo: input.bedNo,
    name: input.name,
    gender: input.gender,
    age: input.age,
    admittedAt: input.admittedAt,
    source: input.source,
    diagnosis: input.diagnosis ?? ['待明确'],
    tags: input.tags ?? [],
    careTags: input.careTags ?? [],
    allergy: input.allergy,
    severity: input.severity ?? 'GENERAL',
    status: input.status ?? 'IN_UNIT',
    pendingState: input.pendingState,
    lastShiftNote: input.lastShiftNote,
    narrative: '',
  }
}

const PREV = addDays(HANDOVER_BUSINESS_DATE, -1)
const prevMorning = shiftStart(PREV, 'MORNING')

const PATIENTS: LedgerPatient[] = [
  makePatient(1, 'RESCUE', {
    name: '李某某',
    gender: 'male',
    age: 67,
    bedNo: '抢01床',
    source: 'SRC_AMBULANCE',
    admittedAt: plusHours(prevMorning, 2),
    tags: ['INVASIVE', 'CRRT', 'CRITICAL_ILL', 'OVER_72H'],
    careTags: ['KEY_ORDER', 'ISOLATION'],
    severity: 'CRITICAL',
    diagnosis: ['重症肺炎', '呼吸衰竭'],
    lastShiftNote: '夜班 02:00 氧合下降，已上调 PEEP，待复查血气',
    patientId: 1,
    patientNo: 'PAT-20261018-012',
  }),
  makePatient(2, 'RESCUE', {
    name: '王某某',
    gender: 'female',
    age: 58,
    bedNo: '抢02床',
    source: 'SRC_TRIAGE',
    admittedAt: plusHours(prevMorning, 5),
    tags: ['NIV', 'HIGH_FLOW', 'SPECIAL_NURSING'],
    careTags: ['CONSULT_PENDING', 'KEY_ORDER'],
    severity: 'CRITICAL',
    diagnosis: ['急性上消化道出血'],
    allergy: '青霉素过敏',
    lastShiftNote: '输血 2U 后血压回升，消化内科会诊未到',
    patientId: 2,
    patientNo: 'PAT-20261018-009',
  }),
  makePatient(3, 'RESCUE', {
    name: '张某某',
    gender: 'male',
    age: 44,
    bedNo: '抢03床',
    source: 'SRC_CHEST_PAIN',
    admittedAt: plusHours(prevMorning, 7),
    tags: ['DEFIBRILLATION', 'BIS'],
    careTags: ['EXAM_PENDING', 'NEW_CHANGE'],
    severity: 'URGENT',
    diagnosis: ['急性心肌梗死'],
  }),
  makePatient(4, 'RESCUE', {
    name: '刘某某',
    gender: 'female',
    age: 31,
    bedNo: '抢04床',
    source: 'SRC_GENERAL',
    admittedAt: plusHours(prevMorning, 9),
    tags: ['TRANSFUSION'],
    severity: 'URGENT',
    diagnosis: ['多发伤'],
  }),
  makePatient(5, 'RESCUE', {
    name: '陈某某',
    gender: 'male',
    age: 52,
    bedNo: '抢05床',
    source: 'SRC_STROKE',
    admittedAt: plusHours(shiftStart(PREV, 'AFTERNOON'), 3),
    tags: ['INVASIVE', 'PENDING_TRANSFER'],
    careTags: ['TRANSFER_PENDING', 'SURGERY_PENDING'],
    severity: 'URGENT',
    diagnosis: ['脑卒中'],
  }),
  makePatient(6, 'RESCUE', {
    name: '周某某',
    gender: 'male',
    age: 71,
    bedNo: '抢06床',
    source: 'SRC_AMBULANCE',
    admittedAt: plusHours(new Date(MORNING.startAt), 1),
    tags: ['ECMO', 'CRITICAL_ILL', 'INTUBATION'],
    careTags: ['KEY_ORDER'],
    severity: 'CRITICAL',
    diagnosis: ['心源性休克'],
  }),
  makePatient(7, 'RESCUE', {
    name: '吴某某',
    gender: 'female',
    age: 39,
    bedNo: '抢07床',
    source: 'SRC_TRAUMA',
    admittedAt: plusHours(new Date(MORNING.startAt), 4),
    tags: ['CPR'],
    severity: 'CRITICAL',
    diagnosis: ['高处坠落伤'],
    status: 'DISCHARGED',
  }),
  makePatient(8, 'RESCUE', {
    name: '郑某某',
    gender: 'male',
    age: 60,
    bedNo: '抢08床',
    source: 'SRC_JINJIANG',
    admittedAt: plusHours(new Date(AFTERNOON.startAt), 1),
    tags: ['PRONE', 'MULTI_DRUG_RESISTANT'],
    careTags: ['ISOLATION', 'EXAM_PENDING'],
    severity: 'URGENT',
    diagnosis: ['重症肺炎'],
  }),
  makePatient(9, 'OBSERVE', {
    name: '孙某某',
    gender: 'female',
    age: 29,
    bedNo: '观A03床',
    zone: 'A',
    source: 'SRC_CHEST_PAIN_2',
    admittedAt: plusHours(prevMorning, 4),
    tags: ['NICOM'],
    severity: 'GENERAL',
    diagnosis: ['胸痛待查'],
  }),
  makePatient(10, 'OBSERVE', {
    name: '马某某',
    gender: 'male',
    age: 55,
    bedNo: '观D01床',
    zone: 'D',
    source: 'SRC_GENERAL',
    admittedAt: plusHours(prevMorning, 8),
    tags: ['THREE_PROTECT'],
    careTags: ['ALLERGY', 'EXAM_PENDING'],
    allergy: '头孢类过敏',
    severity: 'URGENT',
    diagnosis: ['腹痛待查'],
  }),
  makePatient(11, 'OBSERVE', {
    name: '朱某某',
    gender: 'female',
    age: 46,
    bedNo: '观E02床',
    zone: 'E',
    source: 'SRC_AMBULANCE',
    admittedAt: plusHours(shiftStart(PREV, 'AFTERNOON'), 2),
    tags: ['FIRST_NURSING'],
    severity: 'GENERAL',
    diagnosis: ['头晕待查'],
  }),
  makePatient(12, 'OBSERVE', {
    name: '胡某某',
    gender: 'male',
    age: 63,
    bedNo: '观A05床',
    zone: 'A',
    source: 'SRC_RESCUE',
    admittedAt: plusHours(new Date(MORNING.startAt), 2),
    tags: ['RESTRAINT'],
    careTags: ['NEW_CHANGE', 'CONSULT_PENDING'],
    severity: 'URGENT',
    diagnosis: ['意识障碍'],
  }),
  makePatient(13, 'OBSERVE', {
    name: '郭某某',
    gender: 'female',
    age: 35,
    bedNo: '观D06床',
    zone: 'D',
    source: 'SRC_GRASSROOTS',
    admittedAt: plusHours(new Date(MORNING.startAt), 6),
    tags: [],
    severity: 'GENERAL',
    diagnosis: ['发热待查'],
    status: 'TRANSFERRED',
  }),
  makePatient(14, 'FEVER', {
    name: '何某某',
    gender: 'male',
    age: 24,
    bedNo: '发12床',
    zone: 'CLINIC',
    source: 'SRC_DIRECT',
    admittedAt: plusHours(prevMorning, 10),
    tags: [],
    severity: 'GENERAL',
    diagnosis: ['上呼吸道感染'],
  }),
  makePatient(15, 'FEVER', {
    name: '林某某',
    gender: 'female',
    age: 32,
    bedNo: '三观02床',
    zone: '3',
    source: 'SRC_TRIAGE',
    admittedAt: plusHours(shiftStart(PREV, 'AFTERNOON'), 1),
    tags: ['TRANSFUSION'],
    careTags: ['ISOLATION'],
    severity: 'URGENT',
    diagnosis: ['脓毒症'],
  }),
  makePatient(16, 'FEVER', {
    name: '高某某',
    gender: 'male',
    age: 50,
    bedNo: '四观01床',
    zone: '4',
    source: 'SRC_RESCUE',
    admittedAt: plusHours(new Date(MORNING.startAt), 3),
    tags: ['HIGH_FLOW'],
    careTags: ['EXAM_PENDING'],
    severity: 'URGENT',
    diagnosis: ['肺炎'],
  }),
  makePatient(17, 'FEVER', {
    name: '罗某某',
    gender: 'female',
    age: 41,
    bedNo: '发08床',
    zone: 'CLINIC',
    source: 'SRC_GENERAL',
    admittedAt: plusHours(new Date(AFTERNOON.startAt), 2),
    tags: [],
    severity: 'GENERAL',
    diagnosis: ['发热待查'],
    status: 'DISCHARGED',
  }),
  makePatient(18, 'EICU', {
    name: '梁某某',
    gender: 'male',
    age: 76,
    bedNo: 'E01床',
    source: 'SRC_WARD',
    admittedAt: plusHours(prevMorning, 6),
    tags: ['INVASIVE', 'CRRT', 'CRITICAL_ILL'],
    severity: 'CRITICAL',
    diagnosis: ['多器官功能不全'],
  }),
  makePatient(19, 'EICU', {
    name: '宋某某',
    gender: 'female',
    age: 68,
    bedNo: 'E02床',
    source: 'SRC_RESCUE',
    admittedAt: plusHours(shiftStart(PREV, 'AFTERNOON'), 4),
    tags: ['BIS', 'TRACHEOSTOMY'],
    careTags: ['TRANSFER_PENDING', 'KEY_ORDER'],
    severity: 'CRITICAL',
    diagnosis: ['脑出血术后'],
  }),
  makePatient(20, 'EICU', {
    name: '唐某某',
    gender: 'male',
    age: 57,
    bedNo: 'E03床',
    source: 'SRC_OTHER_HOSPITAL',
    admittedAt: plusHours(new Date(MORNING.startAt), 5),
    tags: ['ECMO', 'CRITICAL_ILL'],
    careTags: ['NEW_CHANGE'],
    severity: 'CRITICAL',
    diagnosis: ['重症心肌炎'],
  }),
  makePatient(21, 'RESCUE', {
    name: '邓某某',
    gender: 'male',
    age: 48,
    bedNo: '待入区',
    source: 'SRC_AMBULANCE',
    admittedAt: new Date().toISOString(),
    tags: [],
    careTags: ['CONSULT_PENDING'],
    severity: 'URGENT',
    diagnosis: ['胸痛待查'],
    status: 'PENDING_ADMIT',
    pendingState: 'WAITING',
  }),
  makePatient(22, 'FEVER', {
    name: '许某某',
    gender: 'female',
    age: 26,
    bedNo: '待入区',
    zone: 'CLINIC',
    source: 'SRC_TRIAGE',
    admittedAt: new Date().toISOString(),
    tags: [],
    severity: 'GENERAL',
    diagnosis: ['发热待查'],
    status: 'PENDING_ADMIT',
    pendingState: 'WAITING',
  }),
]

const events: PatientEvent[] = []

function buildEvents(): PatientEvent[] {
  const list: PatientEvent[] = []
  let seq = 1
  for (const patient of PATIENTS) {
    if (patient.status === 'PENDING_ADMIT') {
      continue
    }
    list.push({
      id: `ev-${String(seq++).padStart(3, '0')}`,
      patientId: patient.id,
      type: 'ADMIT',
      at: patient.admittedAt,
      source: patient.source,
      targetUnit: patient.unit,
      operator: '预检分诊',
    })
  }
  const leave7 = plusHours(new Date(MORNING.startAt), 6)
  list.push({
    id: `ev-${String(seq++).padStart(3, '0')}`,
    patientId: 'hp-07',
    type: 'DISCHARGE',
    at: leave7,
    destination: 'DST_DISCHARGE',
    operator: '抢救区',
  })
  const leave13 = plusHours(new Date(MORNING.startAt), 7)
  list.push({
    id: `ev-${String(seq++).padStart(3, '0')}`,
    patientId: 'hp-13',
    type: 'TRANSFER_OUT',
    at: leave13,
    destination: 'DST_RESCUE',
    targetUnit: 'RESCUE',
    operator: '观察区',
  })
  const leave17 = plusHours(new Date(AFTERNOON.startAt), 3)
  list.push({
    id: `ev-${String(seq++).padStart(3, '0')}`,
    patientId: 'hp-17',
    type: 'DISCHARGE',
    at: leave17,
    destination: 'DST_DISCHARGE',
    operator: '发热单元',
  })
  const leave4 = plusHours(new Date(AFTERNOON.startAt), 4)
  list.push({
    id: `ev-${String(seq++).padStart(3, '0')}`,
    patientId: 'hp-04',
    type: 'TRANSFER_OUT',
    at: leave4,
    destination: 'DST_WARD',
    targetUnit: 'RESCUE',
    operator: '抢救区',
  })
  return list
}

events.push(...buildEvents())

const specialCards: Record<string, SpecialPatientCard> = {
  'hp-01': {
    patientId: 'hp-01',
    confirmed: true,
    chiefComplaint: '发热伴呼吸困难 3 天',
    vitals: { t: 38.6, hr: 118, bp: '96/58', rr: 26, spo2: 92 },
    diagnoses: ['重症肺炎', '呼吸衰竭', '脓毒症'],
    exams: ['胸部 CT', '血气分析', '血培养', 'PCT'],
    treatment: {
      ecmo: '',
      respiratorySupport: ['有创机械通气（SIMV）'],
      vasoactive: '去甲肾上腺素 0.12 μg/kg/min',
      antibiotics: '美罗培南 + 万古霉素',
      crrt: { mode: 'CVVH', ultrafiltration: 35 },
      otherDrugs: '丙种球蛋白',
    },
    concerns: ['氧合持续下降，必要时评估 ECMO', '继发多耐感染风险', '家属沟通待完成'],
    narrative:
      '病员因“发热伴呼吸困难 3 天”于 2026-10-28 入抢救区，来时神志清楚，双侧瞳孔等大等圆、对光反射灵敏，予气管插管接呼吸机辅助通气。' +
      '心电监护示：HR 118 次/分，R 26 次/分，BP 96/58 mmHg，SpO2 92%。' +
      '急查胸部 CT、血气分析、血培养，予美罗培南 + 万古霉素抗感染、去甲肾上腺素维持血压、CVVH 超滤 35 ml/h。' +
      '本班最后一次生命体征：HR 118，R 26，BP 96/58，SpO2 92%。',
    updatedAt: MORNING.startAt,
  },
  'hp-02': {
    patientId: 'hp-02',
    confirmed: true,
    chiefComplaint: '呕血 10 小时',
    vitals: { t: 36.5, hr: 108, bp: '88/54', rr: 22, spo2: 96 },
    diagnoses: ['急性上消化道出血', '失血性休克'],
    exams: ['胃镜', '血常规', '凝血功能'],
    treatment: {
      respiratorySupport: ['高流量氧疗（40 L/min）'],
      vasoactive: '去甲肾上腺素 0.08 μg/kg/min',
      antibiotics: '头孢哌酮舒巴坦',
      otherDrugs: '生长抑素',
    },
    concerns: ['再出血风险', '输血指征动态评估', '待消化内科会诊'],
    narrative:
      '病员因“呕血 10 小时”于 2026-10-28 入抢救区，来时神志清楚，瞳孔等大等圆、对光反射灵敏，予高流量氧疗。' +
      '心电监护示：HR 108 次/分，R 22 次/分，BP 88/54 mmHg，SpO2 96%。' +
      '急查胃镜、血常规、凝血功能，予生长抑素、头孢哌酮舒巴坦，去甲肾上腺素维持血压。' +
      '本班最后一次生命体征：HR 108，R 22，BP 88/54，SpO2 96%。',
    updatedAt: MORNING.startAt,
  },
}

function buildSheet(
  unit: HandoverUnit,
  shiftCode: ShiftCode,
  status: HandoverSheet['status'],
): HandoverSheet {
  const window = getShiftWindow(HANDOVER_BUSINESS_DATE, shiftCode)
  const auto = computeAutoSections(unit, window, PATIENTS, events)
  const sheet: HandoverSheet = {
    id: sheetId(unit, shiftCode),
    unit,
    businessDate: HANDOVER_BUSINESS_DATE,
    shiftCode,
    status,
    autoGeneratedAt: window.startAt,
    version: 1,
    sections: auto.sections,
    specialPatientIds: unit === 'RESCUE' && shiftCode === 'MORNING' ? ['hp-01', 'hp-02'] : [],
    validationIssues: auto.issues,
  }
  if (status !== 'DRAFT') {
    sheet.doctorSignature = '急诊医生'
    sheet.nurseSignature = '责任护士'
    sheet.signatureAt = window.endAt
    sheet.submittedBy = '急诊医生'
    sheet.submittedAt = window.endAt
  }
  if (status === 'REVIEWED' || status === 'RECEIVED' || status === 'LOCKED') {
    sheet.reviewedBy = '护士长'
    sheet.reviewedAt = window.endAt
  }
  if (status === 'RECEIVED' || status === 'LOCKED') {
    sheet.receivedBy = '接班医师'
    sheet.receivedAt = window.endAt
  }
  return sheet
}

function sheetId(unit: HandoverUnit, shiftCode: ShiftCode): string {
  return `${HANDOVER_BUSINESS_DATE}-${unit}-${shiftCode}`
}

const sheets: HandoverSheet[] = [
  buildSheet('RESCUE', 'MORNING', 'SUBMITTED'),
  buildSheet('RESCUE', 'AFTERNOON', 'DRAFT'),
  buildSheet('OBSERVE', 'MORNING', 'REVIEWED'),
  buildSheet('OBSERVE', 'AFTERNOON', 'DRAFT'),
  buildSheet('FEVER', 'MORNING', 'SUBMITTED'),
  buildSheet('FEVER', 'AFTERNOON', 'DRAFT'),
  buildSheet('EICU', 'MORNING', 'LOCKED'),
  buildSheet('EICU', 'AFTERNOON', 'DRAFT'),
]

const exportTasks: ExportTask[] = [
  {
    id: 'exp-001',
    createdAt: plusHours(new Date(MORNING.startAt), 10),
    operator: '急诊 EICU 医生',
    filter: {
      dateFrom: addDays(HANDOVER_BUSINESS_DATE, -1),
      dateTo: HANDOVER_BUSINESS_DATE,
      units: ['RESCUE', 'EICU'],
      shifts: ['MORNING', 'AFTERNOON', 'NIGHT'],
      templateId: 'rescue-daily',
    },
    fileName: '交班本_抢救区_EICU.xlsx',
    status: 'SUCCESS',
    watermark: false,
  },
]

let settings: HandoverSettings = {
  cutHour: 8,
  over72hHours: 72,
  pendingTransferHours: 24,
  candidateRules: SPECIAL_PATIENT_RULES.map((rule) => ({ tag: rule.tag, enabled: true })),
  customRules: [
    {
      id: 'rule-sepsis',
      name: '脓毒症快速通道',
      logic: 'AND',
      enabled: true,
      conditions: [
        { field: 'DIAGNOSIS', op: 'CONTAINS', value: '脓毒症' },
        { field: 'OVERSTAY_HOURS', op: 'GTE', value: 6 },
      ],
    },
  ],
  fieldTemplates: buildDefaultFieldTemplates(),
  customFields: [],
  permissions: DEFAULT_ROLE_PERMISSIONS.map((item) => ({ ...item })),
  reviewFlow: { ...DEFAULT_REVIEW_FLOW },
  signature: { ...DEFAULT_SIGNATURE_CONFIG },
  shiftTemplates: DEFAULT_SHIFT_TEMPLATES.map((item) => ({ ...item })),
  shiftOverrides: [],
  nursingItems: [
    '静脉输液',
    '导尿',
    '胃管护理',
    '吸痰',
    '翻身拍背',
    '口腔护理',
    '压疮护理',
    '标本采集',
  ],
  unitBeds: { RESCUE: 12, OBSERVE: 24, FEVER: 30, EICU: 6 },
}

configureShift({
  templates: settings.shiftTemplates,
  overrides: settings.shiftOverrides,
  cutHour: settings.cutHour,
})

function findSheet(id: string): HandoverSheet {
  const sheet = sheets.find((item) => item.id === id)
  if (!sheet) {
    throw new Error(`交班单不存在：${id}`)
  }
  return sheet
}

function windowOf(sheet: HandoverSheet): ShiftWindow {
  return getShiftWindow(sheet.businessDate, sheet.shiftCode)
}

export async function mockShiftMatrix(businessDate: string): Promise<ShiftMatrixRow[]> {
  await mockDelay(200)
  const units: HandoverUnit[] = ['RESCUE', 'OBSERVE', 'FEVER', 'EICU']
  const shifts: ShiftCode[] = ['MORNING', 'AFTERNOON', 'NIGHT']
  return units.map((unit) => ({
    unit,
    cells: shifts.map((shiftCode) => {
      const sheet = sheets.find(
        (item) =>
          item.unit === unit && item.shiftCode === shiftCode && item.businessDate === businessDate,
      )
      if (!sheet) {
        return {
          sheetId: '',
          unit,
          shiftCode,
          status: 'NONE' as const,
          autoGeneratedAt: null,
          issueCount: 0,
          issueSummary: [],
          flags: [],
          manualFieldCount: 0,
          signed: false,
        }
      }
      return {
        sheetId: sheet.id,
        unit,
        shiftCode,
        status: sheet.status,
        autoGeneratedAt: sheet.autoGeneratedAt,
        submittedBy: sheet.submittedBy,
        issueCount: sheet.validationIssues.length,
        issueSummary: sheet.validationIssues.map((issue) => issue.message).slice(0, 4),
        flags: buildCellFlags(unit, businessDate, shiftCode, sheet),
        manualFieldCount: Object.values(sheet.sections)
          .flatMap((section) => Object.values(section.values))
          .filter((field) => field.manual)
          .length,
        signed: Boolean(sheet.doctorSignature),
        receivedBy: sheet.receivedBy,
      }
    }),
  }))
}

/** 矩阵角标：本班新入、待会诊、待检查、滞留超时、特殊患者 */
function buildCellFlags(
  unit: HandoverUnit,
  businessDate: string,
  shiftCode: ShiftCode,
  sheet: HandoverSheet,
): CellFlag[] {
  const window = getShiftWindow(businessDate, shiftCode)
  const end = new Date(window.endAt).getTime()
  const inUnit = PATIENTS.filter((patient) => {
    if (patient.unit !== unit || patient.status === 'PENDING_ADMIT') {
      return false
    }
    const admitted = new Date(patient.admittedAt).getTime()
    const leftAt = firstLeaveAt(events, patient.id)
    return admitted < end && (!leftAt || new Date(leftAt).getTime() >= end)
  })
  const stats = computeUnitStats(unit, window, PATIENTS, events)
  const consult = inUnit.filter((patient) => patient.careTags.includes('CONSULT_PENDING')).length
  const exam = inUnit.filter((patient) => patient.careTags.includes('EXAM_PENDING')).length
  const overstay = inUnit.filter(
    (patient) =>
      patient.tags.includes('OVER_72H') ||
      (end - new Date(patient.admittedAt).getTime()) / 3600_000 > settings.over72hHours,
  ).length
  const special = sheet.specialPatientIds.length
  const flags: CellFlag[] = []
  if (stats.admitted > 0) {
    flags.push({ key: 'NEW_ADMIT', label: '新入', count: stats.admitted, tone: 'primary' })
  }
  if (consult > 0) {
    flags.push({ key: 'CONSULT', label: '待会诊', count: consult, tone: 'warning' })
  }
  if (exam > 0) {
    flags.push({ key: 'EXAM', label: '待检查', count: exam, tone: 'warning' })
  }
  if (overstay > 0) {
    flags.push({ key: 'OVERSTAY', label: '滞留超时', count: overstay, tone: 'danger' })
  }
  if (special > 0) {
    flags.push({ key: 'SPECIAL', label: '特殊患者', count: special, tone: 'danger' })
  }
  return flags
}

export async function mockHandoverTodos(businessDate: string): Promise<HandoverTodo[]> {
  await mockDelay(150)
  const today = sheets.filter((sheet) => sheet.businessDate === businessDate)
  const rejected = today.filter((sheet) => sheet.rejectReason)
  const drafts = today.filter((sheet) => sheet.status === 'DRAFT')
  const unconfirmedNurse = today.filter((sheet) => !sheet.nurseSignature)
  const takeOver = today.filter(
    (sheet) => sheet.status === 'REVIEWED' && settings.reviewFlow.requireReceiverDoctorSign,
  )
  const overstay = PATIENTS.filter(
    (patient) =>
      patient.status !== 'PENDING_ADMIT' &&
      (Date.now() - new Date(patient.admittedAt).getTime()) / 3600_000 > settings.over72hHours,
  )
  const todos: HandoverTodo[] = []
  if (drafts.length) {
    todos.push({
      id: 'todo-confirm',
      type: 'CONFIRM_DRAFT',
      title: '本班待确认',
      description: `${drafts.length} 张草稿等待医生确认`,
      sheetId: drafts[0].id,
      count: drafts.length,
      audience: 'doctor',
      priority: 'normal',
    })
  }
  const narrativeMissing = today
    .flatMap((sheet) => sheet.specialPatientIds)
    .filter((id) => !specialCards[id]?.concerns.length)
  if (narrativeMissing.length) {
    todos.push({
      id: 'todo-special',
      type: 'SPECIAL_NARRATIVE',
      title: '特殊患者待补叙述',
      description: `${narrativeMissing.length} 位特殊患者叙述为空`,
      sheetId: 'special',
      count: narrativeMissing.length,
      audience: 'doctor',
      priority: 'high',
    })
  }
  if (rejected.length) {
    todos.push({
      id: 'todo-rejected',
      type: 'REJECTED',
      title: '被退回',
      description: rejected[0].rejectReason ?? '存在退回的交班单',
      sheetId: rejected[0].id,
      count: rejected.length,
      audience: 'doctor',
      priority: 'high',
    })
  }
  if (unconfirmedNurse.length) {
    todos.push({
      id: 'todo-nurse',
      type: 'NURSE_UNCONFIRMED',
      title: '护理指标未确认',
      description: `${unconfirmedNurse.length} 张单缺少护理签名`,
      sheetId: unconfirmedNurse[0].id,
      count: unconfirmedNurse.length,
      audience: 'nurse',
      priority: 'normal',
    })
  }
  if (takeOver.length) {
    todos.push({
      id: 'todo-takeover',
      type: 'TAKE_OVER',
      title: '待接班医师签收',
      description: `${takeOver.length} 张单已审核，等待接班医师确认`,
      sheetId: takeOver[0].id,
      count: takeOver.length,
      audience: 'receiverDoctor',
      priority: 'high',
    })
  }
  if (overstay.length) {
    todos.push({
      id: 'todo-overstay',
      type: 'OVERSTAY',
      title: '滞留超时患者',
      description: `${overstay.length} 位患者在区超过 ${settings.over72hHours} 小时`,
      sheetId: 'board',
      count: overstay.length,
      audience: 'all',
      priority: 'normal',
    })
  }
  return todos
}

export async function mockHandoverSheet(id: string): Promise<HandoverSheet> {
  await mockDelay(150)
  return JSON.parse(JSON.stringify(findSheet(id))) as HandoverSheet
}

export async function mockGenerateSheetDraft(id: string): Promise<HandoverSheet> {
  await mockDelay(300)
  const sheet = findSheet(id)
  const auto = computeAutoSections(sheet.unit, windowOf(sheet), PATIENTS, events)
  const merged: Record<string, SectionValue> = {}
  for (const [key, section] of Object.entries(auto.sections)) {
    const current = sheet.sections[key]
    const values = { ...section.values }
    if (current) {
      for (const [fieldId, field] of Object.entries(current.values)) {
        if (field.manual) {
          values[fieldId] = field
        }
      }
    }
    merged[key] = { key, values }
  }
  sheet.sections = merged
  sheet.validationIssues = auto.issues
  sheet.autoGeneratedAt = new Date().toISOString()
  sheet.version += 1
  return JSON.parse(JSON.stringify(sheet)) as HandoverSheet
}

export async function mockSaveSheetSections(
  id: string,
  sections: Record<string, SectionValue>,
  signature?: { role: 'doctor' | 'nurse'; name: string },
): Promise<HandoverSheet> {
  await mockDelay(200)
  const sheet = findSheet(id)
  sheet.sections = sections
  if (signature?.role === 'doctor') {
    sheet.doctorSignature = signature.name
    sheet.signatureAt = new Date().toISOString()
  }
  if (signature?.role === 'nurse') {
    sheet.nurseSignature = signature.name
  }
  const window = windowOf(sheet)
  const auto = computeAutoSections(sheet.unit, window, PATIENTS, events)
  sheet.validationIssues = auto.issues
  sheet.version += 1
  return JSON.parse(JSON.stringify(sheet)) as HandoverSheet
}

export async function mockRestoreAutoValue(
  id: string,
  sectionKey: string,
  fieldId: string,
): Promise<HandoverSheet> {
  await mockDelay(120)
  const sheet = findSheet(id)
  const value = restoreAutoField(sheet.unit, windowOf(sheet), PATIENTS, events, sectionKey, fieldId)
  const section = sheet.sections[sectionKey]
  if (section) {
    section.values[fieldId] = value
  }
  sheet.version += 1
  return JSON.parse(JSON.stringify(sheet)) as HandoverSheet
}

function assertIssues(sheet: HandoverSheet): SheetActionResult {
  const auto = computeAutoSections(sheet.unit, windowOf(sheet), PATIENTS, events)
  const issues = [...auto.issues]
  for (const patientId of sheet.specialPatientIds) {
    const card = specialCards[patientId]
    if (!card || card.concerns.length === 0) {
      issues.push({
        code: 'SPECIAL_EMPTY',
        message: '特殊患者关注问题为空，无法提交',
        severity: 'error',
      })
    }
  }
  const signIssue = signatureIssue(sheet)
  if (signIssue) {
    issues.push(signIssue)
  }
  if (issues.some((issue) => issue.severity === 'error')) {
    sheet.validationIssues = issues
    return { ok: false, message: '存在未通过的校验项，请先处理', issues }
  }
  sheet.validationIssues = issues
  return { ok: true, issues }
}

/** 签名规则校验：必签 + 时效 */
function signatureIssue(sheet: HandoverSheet) {
  if (!settings.signature.required) {
    return null
  }
  if (!sheet.doctorSignature) {
    return {
      code: 'SIGN_MISSING' as const,
      message: '医生签名缺失，提交前请先签名',
      severity: 'error' as const,
    }
  }
  if (sheet.signatureAt) {
    const hours = (Date.now() - new Date(sheet.signatureAt).getTime()) / 3600_000
    if (hours > settings.signature.validityHours) {
      return {
        code: 'SIGN_EXPIRED' as const,
        message: `签名已超过 ${settings.signature.validityHours} 小时，请重新签名后提交`,
        severity: 'error' as const,
      }
    }
  }
  return null
}

export async function mockSubmitSheet(id: string): Promise<SheetActionResult> {
  await mockDelay(300)
  const sheet = findSheet(id)
  const result = assertIssues(sheet)
  if (result.ok) {
    sheet.status = 'SUBMITTED'
    sheet.submittedAt = new Date().toISOString()
    sheet.submittedBy = sheet.doctorSignature ?? '急诊医生'
  }
  return result
}

export async function mockReviewSheet(id: string): Promise<SheetActionResult> {
  await mockDelay(200)
  const sheet = findSheet(id)
  if (sheet.status !== 'SUBMITTED') {
    return { ok: false, message: '仅已提交的交班单可审核', issues: sheet.validationIssues }
  }
  if (settings.reviewFlow.requireHeadNurseReview) {
    sheet.status = 'REVIEWED'
    sheet.reviewedAt = new Date().toISOString()
    sheet.reviewedBy = '护士长'
    return { ok: true, issues: sheet.validationIssues }
  }
  sheet.status = 'RECEIVED'
  sheet.reviewedAt = new Date().toISOString()
  sheet.reviewedBy = '护士长（流程已关闭，直接进入签收）'
  sheet.receivedAt = new Date().toISOString()
  sheet.receivedBy = '接班医师'
  return { ok: true, issues: sheet.validationIssues }
}

/** 接班医师签收：护士长审核后的责任闭环节点 */
export async function mockReceiveSheet(id: string): Promise<SheetActionResult> {
  await mockDelay(200)
  const sheet = findSheet(id)
  const from: HandoverSheet['status'] = settings.reviewFlow.requireHeadNurseReview
    ? 'REVIEWED'
    : 'SUBMITTED'
  if (sheet.status !== from) {
    return {
      ok: false,
      message: settings.reviewFlow.requireHeadNurseReview
        ? '仅已审核的交班单可由接班医师签收'
        : '仅已提交的交班单可签收',
      issues: sheet.validationIssues,
    }
  }
  sheet.status = 'RECEIVED'
  sheet.receivedBy = '接班医师'
  sheet.receivedAt = new Date().toISOString()
  return { ok: true, issues: sheet.validationIssues }
}

export async function mockRejectSheet(id: string, reason: string): Promise<SheetActionResult> {
  await mockDelay(200)
  const sheet = findSheet(id)
  if (!reason.trim()) {
    return { ok: false, message: '退回必须填写原因', issues: sheet.validationIssues }
  }
  if (sheet.status === 'DRAFT') {
    return { ok: false, message: '草稿无需退回', issues: sheet.validationIssues }
  }
  const allowAfterLock =
    settings.reviewFlow.allowRejectAfterLock || settings.signature.allowRejectAfterLock
  if (sheet.status === 'LOCKED' && !allowAfterLock) {
    return {
      ok: false,
      message: '已锁定的交班单不允许退回，可在设置页开启「锁定后允许退回」',
      issues: sheet.validationIssues,
    }
  }
  sheet.status = 'DRAFT'
  sheet.rejectReason = reason
  sheet.reviewedBy = undefined
  sheet.reviewedAt = undefined
  sheet.receivedBy = undefined
  sheet.receivedAt = undefined
  return { ok: true, issues: sheet.validationIssues }
}

export async function mockLockSheet(id: string): Promise<SheetActionResult> {
  await mockDelay(200)
  const sheet = findSheet(id)
  const requiredStatus: HandoverSheet['status'] = settings.reviewFlow.requireReceiverDoctorSign
    ? 'RECEIVED'
    : 'REVIEWED'
  const statusHint = settings.reviewFlow.requireReceiverDoctorSign
    ? '仅已签收的交班单可锁定，请先由接班医师签收'
    : '仅已审核的交班单可锁定'
  if (sheet.status !== requiredStatus) {
    return { ok: false, message: statusHint, issues: sheet.validationIssues }
  }
  const signIssue = signatureIssue(sheet)
  if (signIssue) {
    return { ok: false, message: signIssue.message, issues: [...sheet.validationIssues, signIssue] }
  }
  sheet.status = 'LOCKED'
  return { ok: true, issues: sheet.validationIssues }
}

export async function mockLedgerPatients(
  unit: HandoverUnit,
  businessDate?: string,
  shiftCode?: ShiftCode,
): Promise<LedgerPatient[]> {
  await mockDelay(200)
  let list = PATIENTS.filter(
    (patient) => patient.unit === unit && patient.status !== 'PENDING_ADMIT',
  )
  if (businessDate && shiftCode) {
    const window = getShiftWindow(businessDate, shiftCode)
    const end = new Date(window.endAt).getTime()
    list = list
      .filter((patient) => new Date(patient.admittedAt).getTime() < end)
      .filter((patient) => {
        const leftAt = firstLeaveAt(events, patient.id)
        return !leftAt || new Date(leftAt).getTime() >= end
      })
  }
  return list.map((patient) => JSON.parse(JSON.stringify(patient)) as LedgerPatient)
}

export async function mockLedgerStats(
  unit: HandoverUnit,
  businessDate: string,
  shiftCode: ShiftCode,
): Promise<UnitStats> {
  await mockDelay(120)
  return computeUnitStats(unit, getShiftWindow(businessDate, shiftCode), PATIENTS, events)
}

export interface AdmitInput {
  patientId?: number | null
  patientNo?: string | null
  name: string
  gender: 'male' | 'female'
  age: number
  bedNo: string
  chiefComplaint?: string
}

export async function mockAdmitFromEmergency(
  input: AdmitInput,
  unit: HandoverUnit,
  source: string,
  zone?: string,
): Promise<LedgerPatient> {
  await mockDelay(250)
  const patient = makePatient(PATIENTS.length + 1, unit, {
    name: input.name,
    gender: input.gender,
    age: input.age,
    bedNo: input.bedNo,
    zone,
    source,
    admittedAt: new Date().toISOString(),
    diagnosis: input.chiefComplaint ? [input.chiefComplaint] : ['待明确'],
    patientId: input.patientId ?? null,
    patientNo: input.patientNo ?? null,
  })
  PATIENTS.push(patient)
  events.push({
    id: `ev-${String(events.length + 1).padStart(3, '0')}`,
    patientId: patient.id,
    type: 'ADMIT',
    at: patient.admittedAt,
    source,
    targetUnit: unit,
    operator: '预检分诊',
  })
  return patient
}

export interface PatientEventInput {
  type: PatientEvent['type']
  destination?: string
  targetUnit?: HandoverUnit
  tag?: PatientTag
  transferNo?: string
}

export async function mockAddPatientEvent(
  patientId: string,
  input: PatientEventInput,
): Promise<LedgerPatient> {
  await mockDelay(200)
  const patient = PATIENTS.find((item) => item.id === patientId)
  if (!patient) {
    throw new Error(`患者不存在：${patientId}`)
  }
  const at = new Date().toISOString()
  events.push({
    id: `ev-${String(events.length + 1).padStart(3, '0')}`,
    patientId,
    type: input.type,
    at,
    destination: input.destination,
    targetUnit: input.targetUnit,
    tag: input.tag,
    transferNo: input.transferNo,
  })
  if (input.type === 'TRANSFER_OUT') {
    patient.status = 'TRANSFERRED'
  } else if (input.type === 'ADMIT') {
    patient.status = 'IN_UNIT'
  } else if (input.type === 'DISCHARGE') {
    patient.status = 'DISCHARGED'
  } else if (input.type === 'DEATH') {
    patient.status = 'DECEASED'
  } else if (input.type === 'TRANSFER_DEPT') {
    patient.status = 'PENDING_TRANSFER'
  } else if (input.type === 'TRANSFER_IN' && input.targetUnit) {
    patient.unit = input.targetUnit
    patient.status = 'IN_UNIT'
  } else if (input.type === 'TAG_ADD' && input.tag) {
    patient.tags = [...new Set([...patient.tags, input.tag])]
  } else if (input.type === 'TAG_REMOVE' && input.tag) {
    patient.tags = patient.tags.filter((tag) => tag !== input.tag)
  }
  return patient
}

export interface ImportPatientRow {
  name: string
  gender: 'male' | 'female'
  age: number
  bedNo: string
  regNo: string
  chiefComplaint?: string
}

export async function mockImportPatients(
  rows: ImportPatientRow[],
  unit: HandoverUnit,
): Promise<{ imported: number; errors: string[] }> {
  await mockDelay(400)
  const errors: string[] = []
  let imported = 0
  rows.forEach((row, index) => {
    if (!row.name || !row.bedNo) {
      errors.push(`第 ${index + 1} 行：姓名或床号为空`)
      return
    }
    const patient = makePatient(PATIENTS.length + 1, unit, {
      name: row.name,
      gender: row.gender,
      age: row.age,
      bedNo: row.bedNo,
      source: 'SRC_OTHER',
      admittedAt: new Date().toISOString(),
      diagnosis: row.chiefComplaint ? [row.chiefComplaint] : ['待明确'],
    })
    patient.regNo = row.regNo
    PATIENTS.push(patient)
    events.push({
      id: `ev-${String(events.length + 1).padStart(3, '0')}`,
      patientId: patient.id,
      type: 'ADMIT',
      at: patient.admittedAt,
      source: 'SRC_OTHER',
      targetUnit: unit,
      operator: 'Excel 导入',
    })
    imported += 1
  })
  return { imported, errors }
}

export async function mockSpecialCandidates(unit: HandoverUnit): Promise<SpecialCandidate[]> {
  await mockDelay(200)
  const enabled = settings.candidateRules.filter((rule) => rule.enabled).map((rule) => rule.tag)
  return PATIENTS.filter((patient) => patient.unit === unit && patient.status === 'IN_UNIT')
    .map((patient) => {
      const matched = patient.tags.filter((tag) => enabled.includes(tag))
      const customMatches = evaluateCustomRules(patient, settings.customRules)
      const card = specialCards[patient.id]
      return {
        patientId: patient.id,
        name: patient.name,
        bedNo: patient.bedNo,
        unit: patient.unit,
        regNo: patient.regNo,
        matchedRules: [
          ...matched.map((tag) => SPECIAL_TAG_LABELS[tag] ?? tag),
          ...customMatches.map((match) => match.ruleName),
        ],
        severity: patient.severity,
        admittedAt: patient.admittedAt,
        confirmed: Boolean(card?.confirmed),
        narrativeReady: Boolean(card?.concerns.length),
      }
    })
    .filter((candidate) => candidate.matchedRules.length > 0 || candidate.confirmed)
    .sort((a, b) => b.matchedRules.length - a.matchedRules.length)
}

export async function mockSpecialCard(patientId: string): Promise<SpecialPatientCard> {
  await mockDelay(150)
  const patient = PATIENTS.find((item) => item.id === patientId)
  if (!patient) {
    throw new Error(`患者不存在：${patientId}`)
  }
  const existing = specialCards[patientId]
  if (existing) {
    return JSON.parse(JSON.stringify(existing)) as SpecialPatientCard
  }
  return {
    patientId,
    confirmed: false,
    chiefComplaint: patient.diagnosis[0] ?? '',
    vitals: { t: 36.8, hr: 92, bp: '118/72', rr: 20, spo2: 96 },
    diagnoses: [...patient.diagnosis],
    exams: [],
    treatment: { respiratorySupport: [] },
    concerns: [],
    narrative: '',
    updatedAt: new Date().toISOString(),
  }
}

export async function mockSaveSpecialCard(card: SpecialPatientCard): Promise<SpecialPatientCard> {
  await mockDelay(200)
  specialCards[card.patientId] = { ...card, updatedAt: new Date().toISOString() }
  return specialCards[card.patientId]
}

export async function mockGenerateNarrative(
  patientId: string,
  card: SpecialPatientCard,
): Promise<string> {
  await mockDelay(400)
  const patient = PATIENTS.find((item) => item.id === patientId)
  if (!patient) {
    throw new Error(`患者不存在：${patientId}`)
  }
  const text = NARRATIVE_TEMPLATE.replace(
    '{chiefComplaint}',
    card.chiefComplaint || patient.diagnosis[0] || '待补充',
  )
    .replace('{admittedAt}', patient.admittedAt.slice(0, 16).replace('T', ' '))
    .replace('{unit}', getUnitTemplate(patient.unit).label)
    .replace('{consciousness}', '神志清楚')
    .replace('{pupil}', '瞳孔等大等圆，对光反射灵敏')
    .replace('{oxygen}', card.treatment.respiratorySupport?.length ? '予呼吸支持' : '予鼻导管吸氧')
    .replaceAll('{hr}', String(card.vitals.hr ?? '【待补充】'))
    .replaceAll('{rr}', String(card.vitals.rr ?? '【待补充】'))
    .replaceAll('{bp}', card.vitals.bp ?? '【待补充】')
    .replaceAll('{spo2}', String(card.vitals.spo2 ?? '【待补充】'))
    .replace('{exam}', card.exams.join('、') || '【待补充】')
    .replace('{examResult}', '【待补充】')
    .replace('{treatment}', card.treatment.vasoactive || '【待补充】')
    .replace('{lastTime}', '本班最后一次')
  return text
}

export async function mockUnitSummary(
  unit: HandoverUnit,
  businessDate: string,
): Promise<UnitSummaryRow[]> {
  await mockDelay(250)
  const shifts: ShiftCode[] = ['MORNING', 'AFTERNOON', 'NIGHT']
  const rows: UnitSummaryRow[] = []
  const labels: { id: string; label: string }[] = [
    { id: 'existing', label: '原有人数' },
    { id: 'admitted', label: '新入总数' },
    { id: 'left', label: '离开总数' },
    { id: 'current', label: '现有总人数' },
  ]
  const perShift = shifts.map((shift) =>
    computeUnitStats(unit, getShiftWindow(businessDate, shift), PATIENTS, events),
  )
  for (const row of labels) {
    const values = perShift.map((stats) => stats[row.id as keyof UnitStats])
    rows.push({
      label: row.label,
      morning: values[0],
      afternoon: values[1],
      night: values[2],
      total: values.reduce((sum, value) => sum + value, 0),
    })
  }
  return rows
}

export async function mockCheckTemplate(filter: ExportFilter): Promise<TemplateCheckResult> {
  await mockDelay(250)
  const scoped = sheets.filter(
    (sheet) =>
      sheet.businessDate >= filter.dateFrom &&
      sheet.businessDate <= filter.dateTo &&
      filter.units.includes(sheet.unit) &&
      filter.shifts.includes(sheet.shiftCode),
  )
  const issues: TemplateCheckIssue[] = []
  const missingCells: string[] = []
  const unlockedSheets: string[] = []
  const emptySpecialPatients: string[] = []

  for (const sheet of scoped) {
    const unitLabel = getUnitTemplate(sheet.unit).label
    const shiftLabel = SHIFT_LABELS[sheet.shiftCode]

    if (sheet.status !== 'LOCKED') {
      const label = `${unitLabel} · ${shiftLabel}`
      unlockedSheets.push(label)
      issues.push({
        id: `issue-unlock-${sheet.id}`,
        kind: 'SHEET_UNLOCKED',
        message: `${label} 交班单未锁定，导出将带预览水印`,
        unit: sheet.unit,
        shiftCode: sheet.shiftCode,
        sheetId: sheet.id,
        jumpable: true,
      })
    }

    const template = resolveUnitTemplate(
      sheet.unit,
      settings.fieldTemplates.find((item) => item.unit === sheet.unit),
      settings.customFields,
    )
    const blocks = [
      { key: 'summary', title: '人数汇总', type: 'summary', fields: template.summaryFields },
      ...template.sections,
    ]

    for (const block of blocks) {
      // 自定义文本区块按需填写，不参与缺失校验
      if (block.type === 'text') {
        continue
      }
      const values = sheet.sections[block.key]?.values
      if (!values) {
        missingCells.push(`${unitLabel} · ${block.title}`)
        issues.push({
          id: `issue-section-${sheet.id}-${block.key}`,
          kind: 'SECTION_MISSING',
          message: `${unitLabel} · ${shiftLabel} · ${block.title} 未填写`,
          unit: sheet.unit,
          shiftCode: sheet.shiftCode,
          sheetId: sheet.id,
          sectionKey: block.key,
          sectionTitle: block.title,
          jumpable: true,
        })
        continue
      }
      for (const field of block.fields ?? []) {
        if (!field.required || !fieldEmpty(values[field.id]?.value)) {
          continue
        }
        issues.push({
          id: `issue-field-${sheet.id}-${block.key}-${field.id}`,
          kind: 'FIELD_MISSING',
          message: `${unitLabel} · ${shiftLabel} · ${block.title} · ${field.label} 必填未填`,
          unit: sheet.unit,
          shiftCode: sheet.shiftCode,
          sheetId: sheet.id,
          sectionKey: block.key,
          sectionTitle: block.title,
          jumpable: true,
        })
      }
    }

    for (const patientId of sheet.specialPatientIds) {
      if (specialCards[patientId]?.concerns.length) {
        continue
      }
      const name = PATIENTS.find((patient) => patient.id === patientId)?.name ?? patientId
      emptySpecialPatients.push(name)
      issues.push({
        id: `issue-special-${sheet.id}-${patientId}`,
        kind: 'SPECIAL_EMPTY',
        message: `${unitLabel} · ${name} 特殊患者卡为空，请补充病情要点`,
        unit: sheet.unit,
        shiftCode: sheet.shiftCode,
        sheetId: sheet.id,
        patientId,
        patientName: name,
        jumpable: true,
      })
    }
  }

  return {
    missingCells,
    unlockedSheets,
    emptySpecialPatients,
    issues,
    passed: issues.every((issue) => issue.kind === 'SHEET_UNLOCKED'),
  }
}

function fieldEmpty(value: number | string | undefined): boolean {
  return value === undefined || value === '' || Number.isNaN(value)
}

export async function mockCreateExport(filter: ExportFilter): Promise<ExportTask> {
  await mockDelay(600)
  const check = await mockCheckTemplate(filter)
  const task: ExportTask = {
    id: `exp-${String(exportTasks.length + 1).padStart(3, '0')}`,
    createdAt: new Date().toISOString(),
    operator: '急诊医生',
    filter,
    fileName: `交班本_${filter.dateFrom}_${filter.templateId}.xlsx`,
    status: 'SUCCESS',
    watermark: check.unlockedSheets.length > 0,
  }
  exportTasks.unshift(task)
  return task
}

export async function mockExportTasks(filter?: {
  dateFrom?: string
  dateTo?: string
  units?: HandoverUnit[]
}): Promise<ExportTask[]> {
  await mockDelay(150)
  const scoped = exportTasks.filter((task) => {
    if (filter?.dateFrom && task.filter.dateTo < filter.dateFrom) {
      return false
    }
    if (filter?.dateTo && task.filter.dateFrom > filter.dateTo) {
      return false
    }
    if (filter?.units?.length) {
      return task.filter.units.some((unit) => filter.units?.includes(unit))
    }
    return true
  })
  return scoped.map((task) => JSON.parse(JSON.stringify(task)) as ExportTask)
}

export async function mockHandoverSettings(): Promise<HandoverSettings> {
  await mockDelay(120)
  return JSON.parse(JSON.stringify(settings)) as HandoverSettings
}

export async function mockSaveHandoverSettings(next: HandoverSettings): Promise<HandoverSettings> {
  await mockDelay(300)
  settings = JSON.parse(JSON.stringify(next)) as HandoverSettings
  // 班次模板 / 切日点改完立即生效，矩阵与填报按新窗口计算
  configureShift({
    templates: settings.shiftTemplates,
    overrides: settings.shiftOverrides,
    cutHour: settings.cutHour,
  })
  return JSON.parse(JSON.stringify(settings)) as HandoverSettings
}

/** 供联动使用：按患者 id 查台账患者 */
export function findLedgerPatientByEmergencyId(patientId: number): LedgerPatient | undefined {
  return PATIENTS.find((patient) => patient.patientId === patientId)
}

/** 按台账 id 查患者（特殊患者页与台账抽屉使用） */
export async function mockLedgerPatient(id: string): Promise<LedgerPatient | null> {
  await mockDelay(120)
  const patient = PATIENTS.find((item) => item.id === id)
  return patient ? (JSON.parse(JSON.stringify(patient)) as LedgerPatient) : null
}

/** 待入区池 */
export async function mockPendingAdmits(unit: HandoverUnit): Promise<LedgerPatient[]> {
  await mockDelay(150)
  return PATIENTS.filter(
    (patient) =>
      patient.unit === unit &&
      patient.status === 'PENDING_ADMIT' &&
      (patient.pendingState ?? 'WAITING') === 'WAITING',
  ).map((patient) => JSON.parse(JSON.stringify(patient)) as LedgerPatient)
}

/** 待入区处置：确认入区 / 暂缓 / 退回急诊 / 转其他单元 */
export async function mockPendingAdmitAction(
  patientId: string,
  action: PendingAdmitAction,
  payload?: {
    unit?: HandoverUnit
    bedNo?: string
    zone?: string
    reason?: string
    source?: string
  },
): Promise<LedgerPatient> {
  await mockDelay(200)
  const patient = PATIENTS.find((item) => item.id === patientId)
  if (!patient) {
    throw new Error(`患者不存在：${patientId}`)
  }
  if (action === 'CONFIRM') {
    patient.status = 'IN_UNIT'
    patient.pendingState = undefined
    patient.pendingRemark = undefined
    patient.admittedAt = new Date().toISOString()
    if (payload?.bedNo) {
      patient.bedNo = payload.bedNo
    }
    if (payload?.unit) {
      patient.unit = payload.unit
    }
    if (payload?.source) {
      patient.source = payload.source
    }
    if (payload?.zone) {
      patient.zone = payload.zone
    }
    events.push({
      id: `ev-${String(events.length + 1).padStart(3, '0')}`,
      patientId,
      type: 'ADMIT',
      at: patient.admittedAt,
      source: patient.source,
      targetUnit: patient.unit,
      operator: '待入区确认',
    })
  } else if (action === 'HOLD') {
    patient.pendingState = 'HELD'
    patient.pendingRemark = payload?.reason
  } else if (action === 'RETURN_ER') {
    patient.pendingState = 'RETURNED'
    patient.pendingRemark = payload?.reason
    events.push({
      id: `ev-${String(events.length + 1).padStart(3, '0')}`,
      patientId,
      type: 'TRANSFER_OUT',
      at: new Date().toISOString(),
      destination: 'DST_RETURN_ER',
      operator: '待入区退回',
    })
  } else {
    patient.pendingState = 'TRANSFERRED_OTHER'
    patient.pendingRemark = payload?.reason
    if (payload?.unit) {
      patient.unit = payload.unit
    }
  }
  return JSON.parse(JSON.stringify(patient)) as LedgerPatient
}

/** 患者交班记录：卡片/抽屉快捷查看签名与上一班交接 */
export async function mockPatientHandoverRecords(
  patientId: string,
): Promise<PatientHandoverRecord[]> {
  await mockDelay(150)
  const patient = PATIENTS.find((item) => item.id === patientId)
  if (!patient) {
    return []
  }
  const records: PatientHandoverRecord[] = []
  for (const sheet of sheets) {
    if (sheet.unit !== patient.unit || sheet.status === 'DRAFT') {
      continue
    }
    const window = getShiftWindow(sheet.businessDate, sheet.shiftCode)
    const admitted = new Date(patient.admittedAt).getTime()
    const leftAt = firstLeaveAt(events, patient.id)
    const left = leftAt ? new Date(leftAt).getTime() : null
    if (admitted >= new Date(window.endAt).getTime()) {
      continue
    }
    if (left !== null && left < new Date(window.startAt).getTime()) {
      continue
    }
    records.push({
      sheetId: sheet.id,
      unit: sheet.unit,
      shiftCode: sheet.shiftCode,
      businessDate: sheet.businessDate,
      status: sheet.status,
      doctorSignature: sheet.doctorSignature,
      nurseSignature: sheet.nurseSignature,
      receivedBy: sheet.receivedBy,
      submittedBy: sheet.submittedBy,
      note: patient.lastShiftNote,
      at: sheet.submittedAt ?? sheet.autoGeneratedAt ?? window.startAt,
    })
  }
  return records.sort((a, b) => new Date(b.at).getTime() - new Date(a.at).getTime())
}

/** 工作台危重 / 特殊患者置顶看板 */
export async function mockWorkbenchHighlights(businessDate: string): Promise<WorkbenchHighlight[]> {
  await mockDelay(200)
  const shiftCode: ShiftCode =
    businessDate === HANDOVER_BUSINESS_DATE ? currentShiftWindow().shiftCode : 'MORNING'
  const window = getShiftWindow(businessDate, shiftCode)
  const items: WorkbenchHighlight[] = []
  for (const patient of PATIENTS) {
    if (patient.status === 'PENDING_ADMIT') {
      continue
    }
    const admitted = new Date(patient.admittedAt).getTime()
    const leftAt = firstLeaveAt(events, patient.id)
    const left = leftAt ? new Date(leftAt).getTime() : null
    if (admitted >= new Date(window.endAt).getTime()) {
      continue
    }
    if (left !== null && left < new Date(window.startAt).getTime()) {
      continue
    }
    const unitSheet = sheets.find(
      (item) =>
        item.businessDate === businessDate &&
        item.shiftCode === shiftCode &&
        item.unit === patient.unit,
    )
    const card = specialCards[patient.id]
    const overstay =
      patient.tags.includes('OVER_72H') ||
      (new Date(window.endAt).getTime() - admitted) / 3600_000 > settings.over72hHours
    let reason = ''
    if (patient.severity === 'CRITICAL') {
      reason = '危重'
    } else if (card) {
      reason = '特殊患者'
    } else if (patient.careTags.includes('TRANSFER_PENDING')) {
      reason = '待转运'
    } else if (overstay) {
      reason = '超时滞留'
    } else if (patient.careTags.includes('CONSULT_PENDING')) {
      reason = '待会诊'
    } else {
      continue
    }
    items.push({
      patientId: patient.id,
      name: patient.name,
      bedNo: patient.bedNo,
      unit: patient.unit,
      zone: patient.zone,
      severity: patient.severity,
      careTags: [...patient.careTags],
      reason,
      sheetId: unitSheet?.id ?? '',
      sheetStatus: unitSheet?.status ?? 'NONE',
      shiftCode,
      narrativeReady: Boolean(card?.concerns.length),
      signature: unitSheet?.doctorSignature,
    })
  }
  const order = ['危重', '特殊患者', '待转运', '超时滞留', '待会诊']
  return items.sort(
    (a, b) => order.indexOf(a.reason) - order.indexOf(b.reason) || a.bedNo.localeCompare(b.bedNo),
  )
}

/** 批量将台账患者纳入本班特殊患者 */
export async function mockBatchSpecialPatients(
  patientIds: string[],
  unit: HandoverUnit,
  shiftCode?: ShiftCode,
): Promise<{ added: number; sheetId: string }> {
  await mockDelay(250)
  const code = shiftCode ?? currentShiftWindow().shiftCode
  const existing = sheets.find(
    (item) =>
      item.unit === unit && item.shiftCode === code && item.businessDate === HANDOVER_BUSINESS_DATE,
  )
  let sheet = existing
  if (!sheet) {
    const auto = computeAutoSections(
      unit,
      getShiftWindow(HANDOVER_BUSINESS_DATE, code),
      PATIENTS,
      events,
    )
    sheet = {
      id: `${HANDOVER_BUSINESS_DATE}-${unit}-${code}`,
      unit,
      businessDate: HANDOVER_BUSINESS_DATE,
      shiftCode: code,
      status: 'DRAFT',
      autoGeneratedAt: new Date().toISOString(),
      version: 1,
      sections: auto.sections,
      specialPatientIds: [],
      validationIssues: auto.issues,
    }
    sheets.push(sheet)
  }
  let added = 0
  for (const patientId of patientIds) {
    const patient = PATIENTS.find((item) => item.id === patientId)
    if (!patient) {
      continue
    }
    if (!sheet.specialPatientIds.includes(patientId)) {
      sheet.specialPatientIds.push(patientId)
      added += 1
    }
    if (!specialCards[patientId]) {
      specialCards[patientId] = {
        patientId,
        confirmed: false,
        chiefComplaint: patient.diagnosis[0] ?? '',
        vitals: {},
        diagnoses: [...patient.diagnosis],
        exams: [],
        treatment: { respiratorySupport: [] },
        concerns: [],
        narrative: '',
        updatedAt: new Date().toISOString(),
      }
    }
  }
  sheet.version += 1
  return { added, sheetId: sheet.id }
}

/** 未生成班次：点「立即生成」时补建草稿 */
export async function mockEnsureSheet(
  businessDate: string,
  unit: HandoverUnit,
  shiftCode: ShiftCode,
): Promise<HandoverSheet> {
  await mockDelay(250)
  const existing = sheets.find(
    (item) =>
      item.unit === unit && item.shiftCode === shiftCode && item.businessDate === businessDate,
  )
  if (existing) {
    return JSON.parse(JSON.stringify(existing)) as HandoverSheet
  }
  const auto = computeAutoSections(unit, getShiftWindow(businessDate, shiftCode), PATIENTS, events)
  const sheet: HandoverSheet = {
    id: `${businessDate}-${unit}-${shiftCode}`,
    unit,
    businessDate,
    shiftCode,
    status: 'DRAFT',
    autoGeneratedAt: new Date().toISOString(),
    version: 1,
    sections: auto.sections,
    specialPatientIds: [],
    validationIssues: auto.issues,
  }
  sheets.push(sheet)
  return JSON.parse(JSON.stringify(sheet)) as HandoverSheet
}
