import type {
  PatientGenderCode,
  PatientIdentityCode,
  PatientRow,
  PatientStageCode,
} from '@/features/emergency-dispatch/patient-list/types/patient'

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

/** 患者摘要头部：主诉、最新 NEWS 与未闭环预警。 */
export interface PatientSummaryHeader {
  chiefComplaint: string | null
  newsLatest: number | null
  newsRisk: SummaryRiskLevel | null
  riskLevel: SummaryRiskLevel | null
  openTodoCount: number
}

/** 摘要风险等级（header.newsRisk / header.riskLevel）。 */
export type SummaryRiskLevel = 'LOW' | 'MEDIUM' | 'HIGH'

/** 摘要体征采样点（vitalsTrend.series）。 */
export interface PatientSummaryVitalPoint {
  time: string
  hr: number | null
  rr: number | null
  spo2: number | null
  temp: number | null
  sbp: number | null
  dbp: number | null
}

/** 摘要最新体征（vitalsTrend.latest），不受回溯窗口限制。 */
export interface PatientSummaryLatestVital {
  measuredAt: string | null
  hr: number | null
  rr: number | null
  spo2: number | null
  temp: number | null
  sbp: number | null
  dbp: number | null
}

/** 摘要 NEWS 趋势点（vitalsTrend.newsSeries）。 */
export interface PatientSummaryNewsPoint {
  time: string
  score: number
}

/** 摘要体征趋势：回溯窗口内的采样点与 NEWS 序列。 */
export interface PatientSummaryVitalsTrend {
  windowHours: number
  latest: PatientSummaryLatestVital | null
  series: PatientSummaryVitalPoint[]
  newsSeries: PatientSummaryNewsPoint[]
  /** 窗口内无体征时的原因，如 NO_RECORD */
  missingReason: string | null
}

/**
 * 摘要信息块通用结构：每块最多 5 条，超出时 truncated=true，
 * 完整列表需走对应子资源接口。
 */
export interface PatientSummaryBlock<T> {
  items: T[]
  truncated: boolean
  sources: string[]
}

/** 检查 / 处置块条目（clin_record）。 */
export interface PatientSummaryRecordItem {
  id: string
  title: string
  content: string | null
  occurredAt: string | null
  sourceSystem: string
}

/** 会诊意见块条目。 */
export interface PatientSummaryOpinionItem {
  id: string
  consultationId: string
  content: string
  recorderName: string | null
  recordedAt: string | null
}

/** 未闭环预警条目。 */
export interface PatientSummaryWarningItem {
  id: string
  warningNo: string | null
  severity: string | null
  warningName: string | null
  description: string | null
  triggeredAt: string | null
  status: string | null
}

/** 待办条目：检验未回报、转运未完成。 */
export interface PatientSummaryTodoItem {
  id: string
  item: string
  /** PENDING / PROCESSING / 转运状态等原始状态码 */
  status: string
  dueAt: string | null
}

/** 摘要五个信息块。 */
export interface PatientSummaryBlocks {
  EXAM: PatientSummaryBlock<PatientSummaryRecordItem>
  TREATMENT: PatientSummaryBlock<PatientSummaryRecordItem>
  OPINION: PatientSummaryBlock<PatientSummaryOpinionItem>
  RISK: PatientSummaryBlock<PatientSummaryWarningItem>
  TODO: PatientSummaryBlock<PatientSummaryTodoItem>
}

/** 患者统一情况摘要 · GET /v1/patients/{patientId}/summary。 */
export interface PatientSummary {
  patientId: string
  patientNo: string | null
  name: string
  gender: PatientGenderCode
  age: number | null
  ageUnit: string | null
  identityStatus: PatientIdentityCode
  stage: PatientStageCode
  header: PatientSummaryHeader
  vitalsTrend: PatientSummaryVitalsTrend
  blocks: PatientSummaryBlocks
  /** 摘要数据来源系统（去重） */
  sources: string[]
  generatedAt: string
}

/** 患者摘要查询参数。 */
export interface PatientSummaryQuery {
  eventId?: string | number
  /** 体征趋势回溯小时数，1~168 */
  windowHours?: number
}

/** 概览 Tab 的统一摘要视图：生命体征快照 + 五个信息块。 */
export interface PatientOverview {
  vitalSigns: PatientVitalSigns | null
  exams: PatientSummaryBlock<PatientSummaryRecordItem>
  treatments: PatientSummaryBlock<PatientSummaryRecordItem>
  opinions: PatientSummaryBlock<PatientSummaryOpinionItem>
  risks: PatientSummaryBlock<PatientSummaryWarningItem>
  todos: PatientSummaryBlock<PatientSummaryTodoItem>
  /** 最新 NEWS 总分 */
  latestNewsScore: number | null
  /** 最新 NEWS 风险等级 */
  latestNewsRisk: SummaryRiskLevel | null
  /** 未闭环预警的最高等级 */
  riskLevel: SummaryRiskLevel | null
  sourceSystems: string[]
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
