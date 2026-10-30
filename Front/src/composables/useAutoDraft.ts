import type {
  LedgerPatient,
  PatientEvent,
  PatientEventType,
  PatientTag,
  UnitStats,
} from '@/features/handover-center/types/handover-patient'
import type {
  FieldValue,
  SectionValue,
  ValidationIssue,
} from '@/features/handover-center/types/handover-sheet'
import type { HandoverUnit, ShiftWindow } from '@/features/handover-center/types/handover-unit'
import { getUnitTemplate } from '@/features/handover-center/constants/handover-templates'

const ADMIT_TYPES: PatientEventType[] = ['ADMIT', 'TRANSFER_IN']
const LEAVE_TYPES: PatientEventType[] = ['TRANSFER_OUT', 'DISCHARGE', 'DEATH', 'TRANSFER_DEPT']

const TAG_IDS = new Set<string>([
  'INVASIVE',
  'NIV',
  'HIGH_FLOW',
  'CRRT',
  'ECMO',
  'INTUBATION',
  'TRACHEOSTOMY',
  'CPR',
  'DEFIBRILLATION',
  'PRONE',
  'BIS',
  'NICOM',
  'RESTRAINT',
  'THREE_PROTECT',
  'TRANSFUSION',
  'MULTI_DRUG_RESISTANT',
  'CRITICAL_ILL',
  'SPECIAL_NURSING',
  'FIRST_NURSING',
  'OVER_72H',
  'PENDING_TRANSFER',
])

function autoValue(value: number): FieldValue {
  return { value, manual: false }
}

function inWindow(at: string | undefined, window: ShiftWindow): boolean {
  if (!at) {
    return false
  }
  const time = new Date(at).getTime()
  return time >= new Date(window.startAt).getTime() && time < new Date(window.endAt).getTime()
}

function unitPatients(unit: HandoverUnit, patients: LedgerPatient[]): LedgerPatient[] {
  return patients.filter((patient) => patient.unit === unit)
}

/** 每个患者最早离开时间（用于原有/现有推算） */
export function firstLeaveAt(events: PatientEvent[], patientId: string): string | undefined {
  const leaveEvents = events
    .filter((event) => event.patientId === patientId && LEAVE_TYPES.includes(event.type))
    .sort((a, b) => new Date(a.at).getTime() - new Date(b.at).getTime())
  return leaveEvents[0]?.at
}

export function computeUnitStats(
  unit: HandoverUnit,
  window: ShiftWindow,
  patients: LedgerPatient[],
  events: PatientEvent[],
): UnitStats {
  const scoped = unitPatients(unit, patients)
  const start = new Date(window.startAt).getTime()
  const end = new Date(window.endAt).getTime()
  const existing = scoped.filter((patient) => {
    if (patient.status === 'PENDING_ADMIT') {
      return false
    }
    if (new Date(patient.admittedAt).getTime() >= start) {
      return false
    }
    const leftAt = firstLeaveAt(events, patient.id)
    return !leftAt || new Date(leftAt).getTime() >= start
  }).length

  const admitted = events.filter(
    (event) =>
      ADMIT_TYPES.includes(event.type) &&
      inWindow(event.at, window) &&
      (event.targetUnit === undefined || event.targetUnit === unit),
  ).length

  const left = events.filter(
    (event) =>
      LEAVE_TYPES.includes(event.type) &&
      inWindow(event.at, window) &&
      scoped.some((patient) => patient.id === event.patientId),
  ).length

  /** 现有按班次结束时点推算，保证「原有 + 新入 − 离开 = 现有」恒等 */
  const current = scoped.filter((patient) => {
    if (patient.status === 'PENDING_ADMIT') {
      return false
    }
    if (new Date(patient.admittedAt).getTime() >= end) {
      return false
    }
    const leftAt = firstLeaveAt(events, patient.id)
    return !leftAt || new Date(leftAt).getTime() >= end
  }).length

  return { existing, admitted, left, current }
}

function countTags(patients: LedgerPatient[], tag: PatientTag): number {
  return patients.filter((patient) => patient.tags.includes(tag)).length
}

/** 自动草稿：台账事件 + 标签 → 区块值；同时输出校验问题 */
export function computeAutoSections(
  unit: HandoverUnit,
  window: ShiftWindow,
  patients: LedgerPatient[],
  events: PatientEvent[],
): { sections: Record<string, SectionValue>; issues: ValidationIssue[]; stats: UnitStats } {
  const template = getUnitTemplate(unit)
  const scoped = unitPatients(unit, patients)
  const stats = computeUnitStats(unit, window, patients, events)
  const sections: Record<string, SectionValue> = {}

  const summaryValues: Record<string, FieldValue> = {
    existing: autoValue(stats.existing),
    admitted: autoValue(stats.admitted),
    left: autoValue(stats.left),
    current: autoValue(stats.current),
  }
  if (unit === 'OBSERVE') {
    summaryValues.zoneA = autoValue(scoped.filter((p) => p.zone === 'A').length)
    summaryValues.zoneD = autoValue(scoped.filter((p) => p.zone === 'D').length)
    summaryValues.zoneE = autoValue(scoped.filter((p) => p.zone === 'E').length)
  }
  if (unit === 'FEVER') {
    summaryValues.zoneClinic = autoValue(scoped.filter((p) => p.zone === 'CLINIC').length)
    summaryValues.zone3 = autoValue(scoped.filter((p) => p.zone === '3').length)
    summaryValues.zone4 = autoValue(scoped.filter((p) => p.zone === '4').length)
  }
  sections.summary = { key: 'summary', values: summaryValues }

  const inUnitEvents = events.filter(
    (event) =>
      inWindow(event.at, window) && scoped.some((patient) => patient.id === event.patientId),
  )
  const admitEvents = inUnitEvents.filter((event) => ADMIT_TYPES.includes(event.type))
  const leaveEvents = inUnitEvents.filter((event) => LEAVE_TYPES.includes(event.type))

  const admitValues: Record<string, FieldValue> = {}
  for (const item of template.sections.find((section) => section.key === 'admitDetail')?.items ??
    []) {
    admitValues[item.id] = autoValue(admitEvents.filter((event) => event.source === item.id).length)
  }
  sections.admitDetail = { key: 'admitDetail', values: admitValues }

  const leaveValues: Record<string, FieldValue> = {}
  for (const item of template.sections.find((section) => section.key === 'leaveDetail')?.items ??
    []) {
    leaveValues[item.id] = autoValue(
      leaveEvents.filter((event) => event.destination === item.id).length,
    )
  }
  sections.leaveDetail = { key: 'leaveDetail', values: leaveValues }

  for (const section of template.sections) {
    if (section.type !== 'counts' || !section.fields) {
      continue
    }
    const values: Record<string, FieldValue> = {}
    for (const field of section.fields) {
      values[field.id] = autoValue(
        TAG_IDS.has(field.id) ? countTags(scoped, field.id as PatientTag) : 0,
      )
    }
    sections[section.key] = { key: section.key, values }
  }

  const admitSum = Object.values(admitValues).reduce((sum, field) => sum + Number(field.value), 0)
  const leaveSum = Object.values(leaveValues).reduce((sum, field) => sum + Number(field.value), 0)
  const issues: ValidationIssue[] = []

  if (admitSum !== stats.admitted) {
    issues.push({
      code: 'ADMIT_MISMATCH',
      message: `新入明细合计 ${admitSum} ≠ 新入总数 ${stats.admitted}`,
      sectionKey: 'admitDetail',
      severity: 'error',
    })
  }
  if (leaveSum !== stats.left) {
    issues.push({
      code: 'LEAVE_MISMATCH',
      message: `离开明细合计 ${leaveSum} ≠ 离开总数 ${stats.left}`,
      sectionKey: 'leaveDetail',
      severity: 'error',
    })
  }
  if (stats.existing + stats.admitted - stats.left !== stats.current) {
    issues.push({
      code: 'CURRENT_MISMATCH',
      message: `原有 ${stats.existing} + 新入 ${stats.admitted} − 离开 ${stats.left} ≠ 现有 ${stats.current}`,
      sectionKey: 'summary',
      fieldId: 'current',
      severity: 'error',
    })
  }

  return { sections, issues, stats }
}

/** 恢复自动值：只重算指定字段 */
export function restoreAutoField(
  unit: HandoverUnit,
  window: ShiftWindow,
  patients: LedgerPatient[],
  events: PatientEvent[],
  sectionKey: string,
  fieldId: string,
): FieldValue {
  const auto = computeAutoSections(unit, window, patients, events).sections
  return auto[sectionKey]?.values[fieldId] ?? autoValue(0)
}
