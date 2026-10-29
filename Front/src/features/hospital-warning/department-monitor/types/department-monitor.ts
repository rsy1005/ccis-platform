export type DepartmentMonitorTab = 'linkage' | 'icu' | 'beds' | 'icu-alerts'

export type AlertNoteTone = 'danger' | 'warning'

export interface MonitorSummary {
  coveredDepartments: number
  inpatients: number
  pendingAlerts: number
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

export interface BedOccupancyRow {
  key: string
  name: string
  totalBeds: number
  occupied: number
  reserved: number
  empty: number
  occupancyRate: number
}

export type IcuAlertStatus = '待复核' | '处置中' | '已处置'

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

export interface InterventionRecord {
  id: number
  /** 患者档案路由 id，用于跳转患者详情 */
  patientId: number
  patientName: string
  department: string
  note: string
  status: InterventionStatus
}

export interface MonitorTile {
  id: number
  active: boolean
}

export interface HygieneIndicator {
  rate: string
  label: string
  description: string
}

export interface DepartmentMonitorData {
  summary: MonitorSummary
  alertCategories: AlertCategory[]
  runRows: DepartmentRunRow[]
  bedRows: BedOccupancyRow[]
  icuAlerts: IcuAlertRow[]
  interventions: InterventionRecord[]
  monitorTiles: MonitorTile[]
  hygiene: HygieneIndicator
}
