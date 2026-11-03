import type { HandoverUnit } from '@/features/handover-center/types/handover-unit'

/** 患者在区状态 */
export type PatientStatus =
  'PENDING_ADMIT' | 'IN_UNIT' | 'TRANSFERRED' | 'DISCHARGED' | 'DECEASED' | 'PENDING_TRANSFER'

/** 待入区处置状态：等待 / 暂缓 / 退回急诊 / 转其他单元 */
export type PendingAdmitState = 'WAITING' | 'HELD' | 'RETURNED' | 'TRANSFERRED_OTHER'

export type PendingAdmitAction = 'CONFIRM' | 'HOLD' | 'RETURN_ER' | 'TRANSFER_OTHER'

/** 患者标签：驱动技术计数与特殊患者候选 */
export type PatientTag =
  | 'INVASIVE'
  | 'NIV'
  | 'HIGH_FLOW'
  | 'CRRT'
  | 'ECMO'
  | 'INTUBATION'
  | 'TRACHEOSTOMY'
  | 'CPR'
  | 'DEFIBRILLATION'
  | 'PRONE'
  | 'BIS'
  | 'NICOM'
  | 'RESTRAINT'
  | 'THREE_PROTECT'
  | 'TRANSFUSION'
  | 'MULTI_DRUG_RESISTANT'
  | 'CRITICAL_ILL'
  | 'SPECIAL_NURSING'
  | 'FIRST_NURSING'
  | 'OVER_72H'
  | 'PENDING_TRANSFER'

/** 交班关注标签：与护理设备标签分开，驱动床卡角标与筛选 */
export type ClinicalTag =
  | 'CONSULT_PENDING'
  | 'TRANSFER_PENDING'
  | 'SURGERY_PENDING'
  | 'EXAM_PENDING'
  | 'ALLERGY'
  | 'KEY_ORDER'
  | 'ISOLATION'
  | 'NEW_CHANGE'
  | 'OVERSTAY'

export type PatientSeverity = 'CRITICAL' | 'URGENT' | 'GENERAL'

/** 交班签名留痕 */
export interface HandoverSignature {
  name: string
  role: 'doctor' | 'nurse' | 'receiverDoctor'
  at: string
}

export interface LedgerPatient {
  id: string
  /** 关联急诊患者主数据 id（PatientRow.id），未关联为 null；不复制患者快照 */
  patientId: number | null
  /** 关联急诊患者编号 PAT-... */
  patientNo: string | null
  /** 院方登记号（8 位，演示用字符串，保留前导零） */
  regNo: string
  unit: HandoverUnit
  /** 子区/分组：观察区 A/D/E、发热门诊/三观/四观 */
  zone?: string
  bedNo: string
  name: string
  gender: 'male' | 'female'
  age: number
  admittedAt: string
  /** 入区来源，对应新入明细项 id */
  source: string
  diagnosis: string[]
  tags: PatientTag[]
  /** 交班关注点：待会诊 / 待转运 / 待手术 / 过敏 / 重点医嘱等 */
  careTags: ClinicalTag[]
  /** 过敏史文本（careTags 含 ALLERGY 时展示） */
  allergy?: string
  severity: PatientSeverity
  status: PatientStatus
  /** 待入区池处置状态，非待入区患者为空 */
  pendingState?: PendingAdmitState
  /** 暂缓/退回原因 */
  pendingRemark?: string
  /** 上一班交接备注（床卡与抽屉展示） */
  lastShiftNote?: string
  /** 最近一次交班签名 */
  handoverSignature?: HandoverSignature
  /** 特殊患者病情叙述（规则模板生成后可编辑） */
  narrative: string
}

export type PatientEventType =
  | 'ADMIT'
  | 'TRANSFER_IN'
  | 'TRANSFER_OUT'
  | 'DISCHARGE'
  | 'DEATH'
  | 'TRANSFER_DEPT'
  | 'TAG_ADD'
  | 'TAG_REMOVE'

export interface PatientEvent {
  id: string
  patientId: string
  type: PatientEventType
  at: string
  /** 来源（ADMIT / TRANSFER_IN） */
  source?: string
  /** 去向（TRANSFER_OUT / DISCHARGE / DEATH / TRANSFER_DEPT） */
  destination?: string
  targetUnit?: HandoverUnit
  tag?: PatientTag
  /** 关联转诊单号，用于与医院转诊模块联动 */
  transferNo?: string
  operator?: string
}

/** 台账统计条：原有 / 新入 / 离开 / 现有 */
export interface UnitStats {
  existing: number
  admitted: number
  left: number
  current: number
}

/** 患者交班记录（台账卡片与抽屉展示历史交接） */
export interface PatientHandoverRecord {
  sheetId: string
  unit: HandoverUnit
  shiftCode: string
  businessDate: string
  status: string
  doctorSignature?: string
  nurseSignature?: string
  receivedBy?: string
  submittedBy?: string
  note?: string
  at: string
}

/** 工作台危重/特殊患者置顶看板条目 */
export interface WorkbenchHighlight {
  patientId: string
  name: string
  bedNo: string
  unit: HandoverUnit
  zone?: string
  severity: PatientSeverity
  careTags: ClinicalTag[]
  /** 置顶原因：危重 / 特殊患者 / 待转运 / 超时滞留 / 待会诊 */
  reason: string
  sheetId: string
  sheetStatus: string
  shiftCode: string
  narrativeReady: boolean
  signature?: string
}

export const PATIENT_TAGS: PatientTag[] = [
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
]

export const CLINICAL_TAGS: ClinicalTag[] = [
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

export const CLINICAL_TAG_LABELS: Record<ClinicalTag, string> = {
  CONSULT_PENDING: '待会诊',
  TRANSFER_PENDING: '待转运',
  SURGERY_PENDING: '待手术',
  EXAM_PENDING: '待检查',
  ALLERGY: '过敏史',
  KEY_ORDER: '重点医嘱',
  ISOLATION: '特殊感染',
  NEW_CHANGE: '本班变化',
  OVERSTAY: '超时滞留',
}

/** 待入区处置文案 */
export const PENDING_STATE_LABELS: Record<PendingAdmitState, string> = {
  WAITING: '等待入区',
  HELD: '已暂缓',
  RETURNED: '已退回急诊',
  TRANSFERRED_OTHER: '已转其他单元',
}

export const PENDING_ACTION_LABELS: Record<PendingAdmitAction, string> = {
  CONFIRM: '确认入区',
  HOLD: '暂缓入区',
  RETURN_ER: '退回急诊',
  TRANSFER_OTHER: '转其他单元',
}
