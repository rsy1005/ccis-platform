export type AmbulanceStatus =
  'standby' | 'dispatched' | 'on_scene' | 'returning' | 'offline' | 'maintenance'

export interface AmbulanceRow {
  id: number
  plateNo: string
  vehicleCode: string
  status: AmbulanceStatus
  /** 进入当前状态的时刻，用于超时监控；待命或未知时可为 null。 */
  statusSince: string | null
  organizationName: string
  hospitalName: string
  crewNames: string[]
  taskNo: string | null
}
