export type EventStatus = 'ongoing' | 'closed' | 'voided'

/** 处置推进节点：接警 → 出车 → 到场 → 转运 → 到院 */
export type EventStage = 'received' | 'dispatched' | 'on_scene' | 'transferring' | 'arrived'

export type TriageLevel = 'I' | 'II' | 'III'

export type RiskLevel = 'high' | 'medium' | 'low'

/** 接警建档来源，对应 POST /api/v1/events 的 source */
export type EventSource = 'MANUAL' | 'EXT_120' | 'HIS' | 'EMR' | 'PREHOSPITAL'

/** 患者类型，对应 POST /api/v1/events 的 patientType */
export type PatientType = 'FORMAL' | 'TEMP'

/** 接警建档请求体。三个字段都可选，弹窗未采集的字段不传。 */
export interface EventCreatePayload {
  source?: EventSource
  patientId?: string
  patientType?: PatientType
}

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

/** 接警建档响应 data，字段与接口文档 §4.1.2 一致 */
export interface EventCreated {
  id: string
  eventNo: string
  status: EventDetailStatus
  riskLevel: EventDetailRiskLevel
  source: EventSource
  patientId: string | null
  patientType: PatientType | null
  callTime: string
  occurredAt: string
  version: number
  createdAt: string
}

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

/** 4.1.6 事件信息修改请求体。version 必填，其余为白名单可选字段。 */
export interface EventInfoUpdatePayload {
  version: number
  riskLevel?: EventDetailRiskLevel
  targetOrgId?: string | null
  chiefComplaint?: string | null
  sceneNote?: string | null
}

/** 4.1.6 事件信息修改响应 data */
export interface EventInfoUpdateResult {
  id: string
  eventNo: string
  status: EventDetailStatus
  riskLevel: EventDetailRiskLevel
  targetOrgId: string | null
  chiefComplaint: string
  sceneNote: string | null
  version: number
  updatedAt: string | null
}

/** 4.1.1 急救事件列表查询：事件状态（与详情状态同枚举） */
export type EventListStatus = EventDetailStatus

/** 4.1.1 急救事件列表查询：风险等级 */
export type EventListRiskLevel = EventDetailRiskLevel

/** 4.1.1 急救事件列表查询：预检分级 */
export type EventListTriageLevel = EventDetailTriageLevel

/** 4.1.1 急救事件列表查询：绑定患者摘要 */
export interface EventListPatientSummary {
  id: string
  patientNo: string
  name: string
  gender: EventPatientGender
  age: number
  stage: EventListStatus
}

/** 4.1.1 急救事件列表查询：列表项 */
export interface EventListItem {
  id: string
  eventNo: string
  status: EventListStatus
  riskLevel: EventListRiskLevel
  triageLevel: EventListTriageLevel | null
  chiefComplaint: string
  callTime: string
  targetOrgId: string | null
  targetOrgName: string | null
  patient: EventListPatientSummary | null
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
  updatedAt: string | null
}
