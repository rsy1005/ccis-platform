import type { PageQuery } from '@/shared/types/page-result'

export type DepartmentMonitorTab = 'linkage' | 'icu' | 'beds' | 'icu-alerts'

export type AlertNoteTone = 'danger' | 'warning'

export interface MonitorSummary {
  coveredDepartments: number
  inpatients: number
  pendingAlerts: number
  /** 已接入的监控机位数量 */
  monitorCells: number
}

export interface CategoryAlertNote {
  patientName: string
  /** 患者档案路由 id，用于跳转患者详情 */
  patientId?: number
  text: string
  status: string
}

export interface AlertCategory {
  key: string
  name: string
  total: number
  handled: number
  pending: number
  pendingTone: AlertNoteTone
  note?: CategoryAlertNote
}

export interface DepartmentRunRow {
  key: string
  name: string
  code: string
  campus: string
  totalBeds: number
  occupiedBeds: number
  alerts: number
  occupancyRate: number
}

/** 科室床位卡片：院区、床位与预警数 */
export interface DepartmentBedCard {
  key: string
  code: string
  name: string
  campus: string
  totalBeds: number
  occupiedBeds: number
  alerts: number
}

export interface BedOccupancyRow {
  key: string
  name: string
  campus: string
  totalBeds: number
  occupied: number
  reserved: number
  empty: number
  occupancyRate: number
}

export type IcuAlertStatus = 'pending' | 'processing' | 'handled'

export interface IcuAlertRow {
  id: number
  /** 患者档案路由 id，用于跳转患者详情 */
  patientId: number
  patientName: string
  alert: string
  score: number
  status: IcuAlertStatus
  occurredAt: string
}

export type InterventionStatus = 'pending' | 'reviewed'

export type InterventionTag = 'archive' | 'critical' | 'bedside'

export interface InterventionRecord {
  id: number
  /** 患者档案路由 id，用于跳转患者详情 */
  patientId: number
  patientName: string
  department: string
  note: string
  tags: InterventionTag[]
  status: InterventionStatus
  /** 乐观锁版本号，复评 / 归档需回传 */
  version: number
}

/** 科室运行概况查询：服务端分页 + 关键字筛选 */
export interface DepartmentRunQuery extends PageQuery {
  keyword?: string
}

/** ICU 预警筛查查询：服务端分页 + 状态筛选 */
export interface IcuAlertQuery extends PageQuery {
  status?: IcuAlertStatus | ''
}

/** 干预记录查询：服务端分页 + 状态筛选 */
export interface InterventionQuery extends PageQuery {
  status?: InterventionStatus | ''
}

export interface MonitorTile {
  id: number
  active: boolean
}

export interface MonitorPanel {
  area: string
  scene: string
  note: string
  access: string
  tiles: MonitorTile[]
}

export interface DepartmentMonitorData {
  summary: MonitorSummary
  updatedAt: string
  alertCategories: AlertCategory[]
  bedCards: DepartmentBedCard[]
  runRows: DepartmentRunRow[]
  bedRows: BedOccupancyRow[]
  icuAlerts: IcuAlertRow[]
  interventions: InterventionRecord[]
  monitor: MonitorPanel
}

/** 院内监控机位事件级别 */
export type CameraEventLevel = 'info' | 'warning' | 'danger'

/** 单路机位的识别事件 */
export interface CameraEvent {
  id: number
  time: string
  label: string
  level: CameraEventLevel
  handled: boolean
}

/** 院内监控机位：一个页面只呈现一路画面 */
export interface CameraFeed {
  id: number
  /** 机位编码，如 CAM-05 */
  code: string
  /** 机位点位名称 */
  name: string
  /** 所属监控区域，如 公共区域观察 */
  area: string
  /** 演示场景，如 行走场景演示 */
  scene: string
  campus: string
  department: string
  /** 关联科室，用于联动科室详情 */
  departmentKey: string
  online: boolean
  resolution: string
  fps: number
  bitrate: string
  /** AI 已识别标签 */
  tags: string[]
  todayClips: number
  todayEvents: number
  abnormalEvents: number
  accessSince: string
  events: CameraEvent[]
}

export interface CameraMonitorData {
  updatedAt: string
  cameras: CameraFeed[]
}

export type DepartmentPatientSeverity = 'critical' | 'attention' | 'stable'

export interface DepartmentPatient {
  patientId: number
  name: string
  bedNo: string
  diagnosis: string
  news: number
  severity: DepartmentPatientSeverity
}

export type DepartmentAlertLevel = 'danger' | 'warning'

export interface DepartmentAlertItem {
  id: number
  patientId?: number
  patientName: string
  alert: string
  level: DepartmentAlertLevel
  status: IcuAlertStatus
  occurredAt: string
}

export type DepartmentDeviceStatus = 'online' | 'offline' | 'maintenance'

export interface DepartmentDeviceItem {
  id: string
  name: string
  code: string
  bedNo: string
  status: DepartmentDeviceStatus
}

export type DepartmentTaskStatus = 'pending' | 'rectifying' | 'reviewing' | 'completed'

export interface DepartmentTask {
  id: number
  title: string
  owner: string
  due: string
  status: DepartmentTaskStatus
  score?: number
}

/** 科室详情抽屉数据 */
export interface DepartmentDetail {
  key: string
  name: string
  campus: string
  totalBeds: number
  occupiedBeds: number
  occupancyRate: number
  alerts: number
  updatedAt: string
  patients: DepartmentPatient[]
  alertItems: DepartmentAlertItem[]
  devices: DepartmentDeviceItem[]
  tasks: DepartmentTask[]
}
