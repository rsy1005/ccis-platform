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

/** 院前病历表单进度（clin_record.form_progress）。 */
export type RecordFormProgress = 'DRAFT' | 'IN_PROGRESS' | 'SUBMITTED'

/** 院前病历列表项 · GET /v1/prehospital-records。 */
export interface PrehospitalRecordListItem {
  /** 后端病历 ID，按字符串返回 */
  id: string
  recordNo: string
  recordType: string
  patientId: string
  patientName: string | null
  patientType: string | null
  eventId: string | null
  formProgress: RecordFormProgress
  submitStatus: string
  chiefComplaint: string | null
  occurredAt: string | null
}

/** 院前病历列表查询参数。 */
export interface PrehospitalRecordQuery {
  patientId?: string | number
  eventId?: string | number
  formProgress?: RecordFormProgress
  submitStatus?: string
  pageNum?: number
  pageSize?: number
}

/** 院前病历列表分页结果。 */
export interface PrehospitalRecordPage {
  pageNum: number
  pageSize: number
  total: number
  list: PrehospitalRecordListItem[]
}

/** 院前病历详情附带的最新体征。 */
export interface PrehospitalVitalSigns {
  measuredAt: string | null
  hr: number | null
  rr: number | null
  spo2: number | null
  temp: number | null
  sbp: number | null
  dbp: number | null
  oxygenTherapy: boolean | null
}

/** 院前病历详情附带的最新 NEWS 评分。 */
export interface PrehospitalNewsScore {
  id: string
  totalScore: number
  riskLevel: string | null
  calculatedAt: string | null
}

/** 院前病历详情 · GET /v1/prehospital-records/{id}；病历只读。 */
export interface PrehospitalRecordDetail {
  id: string
  recordNo: string
  recordType: string
  patientId: string
  patientName: string | null
  patientType: string | null
  eventId: string | null
  formProgress: RecordFormProgress
  submitStatus: string
  chiefComplaint: string | null
  /** 症状多选 */
  symptomGroup: string[]
  /** 既往史多选 */
  historyGroup: string[]
  /** 体格检查多选 */
  examGroup: string[]
  /** 处置措施多选 */
  treatmentGroup: string[]
  /** 诊疗经过 */
  course: string | null
  vitalSigns: PrehospitalVitalSigns | null
  newsScore: PrehospitalNewsScore | null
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

/** 检查记录（演示数据）。 */
export interface ExaminationRecord {
  id: number
  /** 申请 / 执行时间 */
  examinedAt: string
  /** 类别：检查 / 检验 */
  category: string
  examName: string
  departmentName: string
  /** 结论摘要，待出报告时为空 */
  conclusion: string
  status: '已出报告' | '待出报告' | '已申请'
}

/** 处置记录（演示数据）。 */
export interface TreatmentRecord {
  id: number
  treatedAt: string
  /** 类别：氧疗 / 监护 / 用药 / 护理 等 */
  category: string
  content: string
  operatorName: string
  status: '已完成' | '执行中' | '待执行'
}

/** 会诊意见（演示数据）。 */
export interface ConsultationOpinion {
  id: number
  consultedAt: string
  expertName: string
  expertTitle: string
  organizationName: string
  departmentName: string
  opinion: string
}

/** 未完成事项优先级。 */
export type PendingLevel = 'high' | 'medium' | 'low'

/** 未完成事项（演示数据）。 */
export interface PendingItem {
  id: number
  title: string
  category: string
  ownerName: string
  /** 截止时间，可空 */
  dueAt?: string
  level: PendingLevel
}

/** 摘要色调。 */
export type SummaryTone = 'red' | 'orange' | 'blue' | 'green' | 'gray'

/** 摘要维度标识。 */
export type SummaryDimensionKey = 'vitals' | 'exams' | 'treatments' | 'opinions' | 'risks' | 'todos'

/** 摘要来源条目：展开后展示的原始记录。 */
export interface SummarySource {
  id: string
  /** 发生时间 */
  at?: string
  /** 来源类型，如 NEWS、体征时序、检查记录 */
  tag: string
  /** 原始内容摘要 */
  text: string
  /** 记录人 / 执行科室 */
  actor?: string
}

/** 顶部统一摘要的单个维度。 */
export interface SummaryDimension {
  key: SummaryDimensionKey
  title: string
  /** 一句话结论 */
  headline: string
  /** 时间、数量等辅助信息 */
  meta: string
  tone: SummaryTone
  count: number
  sources: SummarySource[]
  /** 展开来源后可跳转的详情页签 */
  sourceTab?: string
}

/** 患者身份关联记录（前端会话内演示数据，待后端提供关联接口后替换）。 */
export interface PatientAssociationRecord {
  id: string
  patientId: number
  /** associate 首次关联；correct 更正关联 */
  action: 'associate' | 'correct'
  /** 操作时的临时患者快照 */
  temporaryPatient: PatientRow
  /** 更正前的正式患者；首次关联为空 */
  before: PatientRow | null
  /** 关联后的正式患者 */
  after: PatientRow
  /** 更正原因，首次关联为空 */
  reason: string
  operatorName: string
  /** 操作时间 */
  operatedAt: string
}
