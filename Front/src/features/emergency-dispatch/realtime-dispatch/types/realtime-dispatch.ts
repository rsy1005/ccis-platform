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

export interface ManualDispatchTaskForm {
  taskNo: string
  vehicleId: number
  chiefComplaint: string
  address: string
  occurredAt: string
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
