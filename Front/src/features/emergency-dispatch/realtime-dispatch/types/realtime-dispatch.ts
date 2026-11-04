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
