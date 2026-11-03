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
