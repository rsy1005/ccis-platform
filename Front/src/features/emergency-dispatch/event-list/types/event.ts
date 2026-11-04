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

/** 4.1.1 急救事件列表查询：事件状态（接口枚举，含处置阶段与关闭） */
export type EventListStatus =
  'ACCEPTED' | 'DISPATCHED' | 'ON_SCENE' | 'TRANSPORTING' | 'ARRIVED' | 'CLOSED'

/** 4.1.1 急救事件列表查询：风险等级 */
export type EventListRiskLevel = 'HIGH' | 'MEDIUM' | 'LOW'

/** 4.1.1 急救事件列表查询：预检分级 */
export type EventListTriageLevel = 'I' | 'II' | 'III' | 'IV'

/** 4.1.1 急救事件列表查询：患者性别 */
export type PatientGender = 'MALE' | 'FEMALE' | 'UNKNOWN'

/** 4.1.1 急救事件列表查询：绑定患者摘要 */
export interface EventPatientSummary {
  id: string
  patientNo: string
  name: string
  gender: PatientGender
  age: number
  stage: EventListStatus
}

/** 4.1.1 急救事件列表查询：列表项 */
export interface EventListItem {
  id: string
  eventNo: string
  status: EventListStatus
  riskLevel: EventListRiskLevel
  triageLevel: EventListTriageLevel
  chiefComplaint: string
  callTime: string
  targetOrgId: string
  targetOrgName: string
  patient: EventPatientSummary | null
}

/** 4.1.1 急救事件列表查询：统计随列表返回 */
export interface EventListStats {
  inProgressCount: number
  pendingDispatchCount: number
  closedTodayCount: number
}

/** 4.1.1 急救事件列表查询：响应 data */
export interface EventListPage {
  pageNum: number
  pageSize: number
  total: number
  stats: EventListStats
  list: EventListItem[]
}

/** 4.1.1 急救事件列表查询：请求筛选条件 */
export interface EventListQuery {
  riskLevel?: EventListRiskLevel | ''
  status?: EventListStatus | ''
  targetOrgId?: string
  taskNo?: string
  keyword?: string
}

/** 4.1.4 事件状态推进：动作枚举 */
export type EventStatusAction =
  'ACCEPT' | 'DISPATCH' | 'ARRIVE_SCENE' | 'START_TRANSPORT' | 'ARRIVE_HOSPITAL' | 'CLOSE'

/** 4.1.4 事件状态推进：响应 data */
export interface EventStatusAdvanceResult {
  id: string
  eventNo: string
  action: EventStatusAction
  status: EventListStatus
  dispatchedAt: string | null
  version: number
  updatedAt: string
}
