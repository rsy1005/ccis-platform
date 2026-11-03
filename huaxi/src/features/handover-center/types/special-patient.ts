export interface SpecialVitals {
  t?: number
  hr?: number
  bp?: string
  rr?: number
  spo2?: number
}

export interface SpecialTreatment {
  ecmo?: string
  respiratorySupport?: string[]
  vasoactive?: string
  antibiotics?: string
  crrt?: { mode?: string; ultrafiltration?: number }
  otherDrugs?: string
}

/** 特殊患者四段卡，字段与院方英文模板逐项对应 */
export interface SpecialPatientCard {
  patientId: string
  confirmed: boolean
  chiefComplaint: string
  vitals: SpecialVitals
  diagnoses: string[]
  exams: string[]
  treatment: SpecialTreatment
  concerns: string[]
  /** 病情叙述：规则模板生成后可编辑，随卡片一起持久化 */
  narrative: string
  updatedAt: string
}

/** 特殊患者候选 */
export interface SpecialCandidate {
  patientId: string
  name: string
  bedNo: string
  unit: string
  regNo: string
  matchedRules: string[]
  severity: string
  admittedAt: string
  confirmed: boolean
  narrativeReady: boolean
}
