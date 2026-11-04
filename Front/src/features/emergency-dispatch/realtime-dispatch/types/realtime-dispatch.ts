import type { AmbulanceStatus } from '@/features/emergency-dispatch/dispatch-list/types/ambulance'
import type { Gender } from '@/features/emergency-dispatch/patient-list/types/patient'

export type StatusTone = 'orange' | 'red' | 'blue' | 'gray' | 'green'

export interface VehicleLocation {
  lng: number
  lat: number
}

export interface RealtimeVehicle {
  id: number
  plateNo: string
  vehicleCode: string
  status: AmbulanceStatus
  /** 进入当前状态的时刻，用于超时监控；待命或未知时可为 null。 */
  statusSince: string | null
  taskNo: string | null
  /** 当前任务关联的急救事件 ID，待命车辆为 null */
  eventId: number | null
  hospitalName: string
  crewNames: string[]
  location: VehicleLocation | null
  /** 大屏返回的在线标记。未返回时不拦截派车。 */
  online?: boolean
}

export type DispatchTaskSource = 'external' | 'manual'

export interface DispatchTask {
  id: number
  taskNo: string
  vehicleId: number
  plateNo: string
  hospitalName: string
  crewNames: string[]
  chiefComplaint: string
  address: string
  occurredAt: string
  status: AmbulanceStatus
  source: DispatchTaskSource
}

export interface DispatchChannelState {
  online: boolean
  manualAllowed: boolean
  lastReceivedAt: string | null
}

export interface RealtimeDispatchSnapshot {
  vehicles: RealtimeVehicle[]
  tasks: DispatchTask[]
  channel: DispatchChannelState
}

/** 手动建单可选事件。字段来自事件列表，地址不在列表响应中。 */
export interface ManualEventOption {
  id: string
  eventNo: string
  patientName: string | null
  chiefComplaint: string
  address: string
  occurredAt: string
}

/** 手动建单表单。必须选择已有事件和车辆。不选事件的自动建单暂不使用。 */
export interface ManualDispatchTaskForm {
  eventId: string | undefined
  vehicleId: number | undefined
}

/** 调度任务状态（与后端 DispatchTaskStatus 一致）。 */
export type DispatchTaskStatusCode =
  'PENDING' | 'DISPATCHED' | 'ON_SCENE' | 'TRANSPORTING' | 'ARRIVED' | 'COMPLETED' | 'CANCELLED'

/** 任务来源编码（与后端 EventSource 一致）。 */
export type DispatchTaskSourceCode = 'EXT_120' | 'MANUAL'

/** 外部同步状态；后端 FAIL 统一对外返回 FAILED。 */
export type DispatchSyncStatus = 'NONE' | 'OK' | 'FAILED' | 'STALE'

/** 120 待派车任务 · GET /v1/dispatch/tasks 列表项。 */
export interface PendingDispatchTask {
  /** 后端任务 ID，按字符串返回 */
  id: string
  taskNo: string
  extTaskNo: string | null
  status: DispatchTaskStatusCode
  /** 呼救时间 */
  callTime: string | null
  address: string
  /** 姓名，性别，年龄，主诉（可为空） */
  patientSummary: string | null
  source: DispatchTaskSourceCode
  /** 最近同步时间 */
  syncedAt: string | null
  syncStatus: DispatchSyncStatus
}

/** 120 待派车任务查询参数；不传时后端默认 EXT_120 + PENDING。 */
export interface PendingDispatchTaskQuery {
  source?: DispatchTaskSourceCode
  status?: DispatchTaskStatusCode
  orgId?: number
  /** 任务号或地址模糊匹配 */
  keyword?: string
  pageNum?: number
  pageSize?: number
}

/** 120 待派车任务分页结果。 */
export interface PendingDispatchTaskPage {
  pageNum: number
  pageSize: number
  total: number
  list: PendingDispatchTask[]
}

/** 大屏轮询 · 救护车状态（与后端 AmbulanceStatus 一致）。 */
export type ScreenVehicleStatus =
  'STANDBY' | 'DISPATCHED' | 'ON_SCENE' | 'RETURNING' | 'OFFLINE' | 'MAINTENANCE'

/** 大屏轮询 · 在途事件状态（与后端 EventStatus 一致）。 */
export type ScreenEventStatus =
  'ACCEPTED' | 'DISPATCHED' | 'ON_SCENE' | 'TRANSPORTING' | 'ARRIVED' | 'CLOSED'

/** 风险等级。 */
export type ScreenRiskLevel = 'HIGH' | 'MEDIUM' | 'LOW'

/** 大屏顶部指标。 */
export interface DispatchScreenKpis {
  /** 在途事件数 */
  inTransitCount: number
  /** 可用救护车数 */
  availableVehicleCount: number
  /** 待派车任务数 */
  pendingTaskCount: number
}

/** 大屏在途事件。 */
export interface DispatchScreenEvent {
  eventId: string
  eventNo: string
  status: ScreenEventStatus
  riskLevel: ScreenRiskLevel | null
  patientName: string | null
  address: string | null
  vehicleCode: string | null
  plateNo: string | null
  /** 预计到达剩余分钟数 */
  etaMinutes: number | null
  lastLocatedAt: string | null
}

/** 大屏救护车实时状态。 */
export interface DispatchScreenVehicle {
  vehicleId: string
  vehicleCode: string
  plateNo: string
  status: ScreenVehicleStatus
  online: boolean
  longitude: number | null
  latitude: number | null
  locatedAt: string | null
}

/** 实时调度大屏轮询 · GET /v1/dispatch/screen。 */
export interface DispatchScreen {
  /** 服务端当前时间，用于大屏对时 */
  serverTime: string
  /** 与 120 系统最近同步时间 */
  syncedAt: string | null
  syncStatus: DispatchSyncStatus
  kpis: DispatchScreenKpis
  inTransitEvents: DispatchScreenEvent[]
  vehicles: DispatchScreenVehicle[]
}

/**
 * 调度任务创建 · POST /v1/dispatch/tasks。
 * 不传 eventId 时后端同时建事件，此时 extTaskNo、chiefComplaint、address、occurredAt 必填。
 */
export interface CreateDispatchTaskPayload {
  source?: 'MANUAL' | 'EXT_120'
  eventId?: string
  /** 指派救护车 ID。后端按整数校验，提交数字字符串。 */
  ambulanceId: string
  extTaskNo?: string
  chiefComplaint?: string
  address?: string
  occurredAt?: string
  targetOrgId?: number
}

/** 调度任务创建 · POST /v1/dispatch/tasks 返回。 */
export interface CreatedDispatchTask {
  id: string
  taskNo: string
  source: DispatchTaskSourceCode
  eventId: string
  ambulanceId: string
  status: DispatchTaskStatusCode
  syncStatus: DispatchSyncStatus
  createdAt: string | null
}

/** 调度任务节点编码（ems_dispatch_node.node）。 */
export type DispatchTaskNodeCode =
  'ACCEPT' | 'DISPATCH' | 'ARRIVE_SCENE' | 'START_TRANSPORT' | 'ARRIVE_HOSPITAL' | 'COMPLETE'

/** 调度任务节点时间。 */
export interface DispatchTaskNode {
  node: DispatchTaskNodeCode
  occurredAt: string | null
  operatorName: string | null
}

/** 调度任务执行人员。 */
export interface DispatchTaskCrewMember {
  name: string
  role: string | null
}

/** 调度任务详情 · GET /v1/dispatch/tasks/{id}。 */
export interface DispatchTaskDetail {
  id: string
  taskNo: string
  extTaskNo: string | null
  source: DispatchTaskSourceCode
  status: DispatchTaskStatusCode
  /** 当前状态中文名，由后端按状态枚举返回 */
  currentStatusName: string
  eventId: string | null
  eventNo: string | null
  ambulanceId: string | null
  vehicleCode: string | null
  plateNo: string | null
  callTime: string | null
  address: string | null
  dispatcherName: string | null
  syncedAt: string | null
  syncStatus: DispatchSyncStatus
  nodes: DispatchTaskNode[]
  crew: DispatchTaskCrewMember[]
}

export interface VitalSign {
  name: string
  value: string
}

/** 120 推送的病例信息（只读） */
export interface PushCase120 {
  patientName: string
  patientAge: number
  gender: Gender
  contact: string
  chiefComplaint: string
  vitalSigns: VitalSign[]
  receivedAt: string
}

export interface VehicleTrackPoint {
  lng: number
  lat: number
  time: string
}

/** 车载设备 · 接口文档 4.5.6 */
export interface VehicleDevice {
  id: string
  deviceCode: string
  name: string
  type: string
  online: boolean
  /** 视频流地址（短时效），非视频设备为 null */
  streamUrl: string | null
  streamExpireAt: string | null
  lastOnlineAt: string | null
  syncStatus: 'OK' | 'FAILED'
}
