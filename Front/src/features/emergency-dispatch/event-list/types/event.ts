export type EventStatus = 'ongoing' | 'closed' | 'voided'

/** 处置推进节点：接警 → 出车 → 到场 → 转运 → 到院 */
export type EventStage = 'received' | 'dispatched' | 'on_scene' | 'transferring' | 'arrived'

export type TriageLevel = 'I' | 'II' | 'III'

export type RiskLevel = 'high' | 'medium' | 'low'

/** 只读时间线节点，来自事件详情字段 */
export interface EventTimelineNode {
  stage: string
  content: string
  occurredAt: string
}

export interface EventRow {
  id: number
  eventNo: string
  status: EventStatus
  chiefComplaint: string
  provisionalDiagnosis: string | null
  address: string
  organizationName: string
  triageLevel: TriageLevel
  stage: EventStage
  riskLevel: RiskLevel
  occurredAt: string
  expectedArrivalAt: string | null
  patientName: string | null
  patientNo: string | null
  timeline: EventTimelineNode[]
}

/** 事件信息修改白名单 */
export interface EventUpdatePayload {
  chiefComplaint: string
  provisionalDiagnosis: string
  address: string
  riskLevel: RiskLevel
}

/** 救治方案步骤（展示时按 seq 升序） */
export interface TreatmentPlanStep {
  id: number
  seq: number
  content: string
  note: string | null
}

/** 救治方案 · GET /dispatch/events/{id}/treatment-plan */
export interface TreatmentPlan {
  id: number
  name: string
  /** 适用主诉 */
  chiefComplaints: string[]
  /** 适用接入类型 */
  accessTypes: string[]
  steps: TreatmentPlanStep[]
}

/** 事件详情状态 · GET /events/{id} */
export type EventDetailStatus =
  'ACCEPTED' | 'DISPATCHED' | 'ON_SCENE' | 'TRANSPORTING' | 'ARRIVED' | 'CLOSED'

export type EventDetailRiskLevel = 'HIGH' | 'MEDIUM' | 'LOW'

export type EventDetailTriageLevel = 'I' | 'II' | 'III' | 'IV'

export type EventPatientGender = 'MALE' | 'FEMALE' | 'UNKNOWN'

/** 事件绑定患者摘要，外部接入的临床数据只读 */
export interface EventPatientSummary {
  id: string
  patientNo: string | null
  name: string
  gender: EventPatientGender | null
  age: number | null
  stage: string | null
  sourceSystem: string | null
  syncedAt: string | null
  readOnly: boolean
}

/** 最新调度任务摘要 */
export interface EventDispatchTaskSummary {
  id: string
  taskNo: string
  extTaskNo: string | null
  status: string
  ambulanceId: string | null
  dispatchedAt: string | null
}

/** 执行车辆最新定位 */
export interface EventAmbulanceLocation {
  longitude: number | null
  latitude: number | null
  locatedAt: string | null
}

/** 执行车辆摘要 */
export interface EventAmbulanceSummary {
  id: string
  vehicleCode: string
  plateNo: string
  status: string
  lastLocation: EventAmbulanceLocation
}

/** 事件作废（软删除）结果 · DELETE /events/{id} */
export interface EventDeleteResult {
  id: string
  deleted: boolean
}

/** 事件详情 · GET /events/{id} */
export interface EventDetail {
  id: string
  eventNo: string
  status: EventDetailStatus
  riskLevel: EventDetailRiskLevel
  triageLevel: EventDetailTriageLevel
  chiefComplaint: string
  address: string
  callTime: string | null
  occurredAt: string | null
  targetOrgId: string | null
  targetDeptId: string | null
  patientId: string | null
  version: number
  updatedAt: string | null
  patient: EventPatientSummary | null
  latestDispatchTask: EventDispatchTaskSummary | null
  ambulance: EventAmbulanceSummary | null
}
