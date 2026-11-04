export type AmbulanceStatus =
  | 'standby'
  | 'dispatched'
  | 'on_scene'
  | 'returning'
  | 'offline'
  | 'maintenance'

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
  /** 车辆类型，如“监护型”；接口 4.5.1 返回，演示数据可不填。 */
  vehicleType?: string
  /** 在线状态；接口 4.5.1 返回，演示数据可不填。 */
  online?: boolean
  /** 最近同步时间与同步状态；接口 4.5.1 返回，用于提示数据新鲜度。 */
  syncedAt?: string | null
  syncStatus?: 'OK' | 'FAILED'
}

/** 车辆最新定位 · 接口文档 4.5.2 / 4.5.4 */
export interface VehicleLocation {
  longitude: number
  latitude: number
  locatedAt: string
}
