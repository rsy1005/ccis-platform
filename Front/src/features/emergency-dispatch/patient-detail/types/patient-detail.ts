import type { PatientRow } from '@/features/emergency-dispatch/patient-list/types/patient'

export interface CaseRecord {
  id: number
  recordedAt: string
  category: string
  title: string
  content: string
  doctorName: string
}

export interface ReferralRecord {
  id: number
  referredAt: string
  fromOrganization: string
  toOrganization: string
  reason: string
  status: string
}

export interface DispatchRecord {
  id: number
  dispatchedAt: string
  plateNo: string
  eventNo: string
  destination: string
  status: string
}

export interface MedicationRecord {
  id: number
  administeredAt: string
  drugName: string
  dosage: string
  route: string
  frequency: string
  doctorName: string
  nurseName: string
}

export interface NursingRecord {
  id: number
  recordedAt: string
  category: string
  content: string
  nurseName: string
}

export interface PatientScore {
  id: number
  scoredAt: string
  itemName: string
  score: string
  level: string
  scorerName: string
}

/**
 * 患者生命体征快照。
 * 当前为演示数据，正式字段以外部生命体征系统对接文档为准。
 */
export interface PatientVitalSigns {
  temperature?: number
  heartRate?: number
  respiratoryRate?: number
  systolicPressure?: number
  diastolicPressure?: number
  oxygenSaturation?: number
  measuredAt?: string
  source?: string
}

/** 生命体征时序采样点（演示数据）。 */
export interface VitalSignsPoint {
  measuredAt: string
  temperature?: number
  heartRate?: number
  respiratoryRate?: number
  systolicPressure?: number
  diastolicPressure?: number
  oxygenSaturation?: number
}

/** NEWS 评估等级。 */
export type NewsLevel = 'low' | 'medium' | 'high'

/** NEWS 评分历史（演示数据）。 */
export interface NewsRecord {
  id: number
  scoredAt: string
  /** NEWS 总分 0-20 */
  score: number
  level: NewsLevel
  scorerName: string
  note: string
}

/** 院前病历（演示数据）。 */
export interface PrehospitalRecord {
  id: number
  eventNo: string
  plateNo: string
  crewNames: string[]
  /** 接诊时间 */
  attendedAt: string
  scene: string
  chiefComplaint: string
  presentIllness: string
  pastHistory: string
  physicalExam: string
  /** 现场生命体征摘要 */
  sceneVitals: string
  treatment: string
  /** 交接时间 */
  handoverAt: string
  destination: string
  handoverDoctor: string
}

export interface PatientDetail {
  patient: PatientRow
  caseRecords: CaseRecord[]
  medicationRecords: MedicationRecord[]
  nursingRecords: NursingRecord[]
  patientScores: PatientScore[]
  referralRecords: ReferralRecord[]
  dispatchRecords: DispatchRecord[]
}
