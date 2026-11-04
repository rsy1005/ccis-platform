import type { AmbulanceStatus } from '../types/ambulance'

/** 车辆任务状态 · 接口文档 4.5.1 */
export type VehicleStatus =
  | 'STANDBY'
  | 'DISPATCHED'
  | 'ON_SCENE'
  | 'RETURNING'
  | 'OFFLINE'
  | 'MAINTENANCE'

/** 接口枚举 → 页面枚举 */
export function toAmbulanceStatus(status: VehicleStatus): AmbulanceStatus {
  switch (status) {
    case 'DISPATCHED':
      return 'dispatched'
    case 'ON_SCENE':
      return 'on_scene'
    case 'RETURNING':
      return 'returning'
    case 'OFFLINE':
      return 'offline'
    case 'MAINTENANCE':
      return 'maintenance'
    case 'STANDBY':
    default:
      return 'standby'
  }
}

/** 页面枚举 → 接口枚举 */
export function toVehicleStatus(status: AmbulanceStatus): VehicleStatus {
  switch (status) {
    case 'dispatched':
      return 'DISPATCHED'
    case 'on_scene':
      return 'ON_SCENE'
    case 'returning':
      return 'RETURNING'
    case 'offline':
      return 'OFFLINE'
    case 'maintenance':
      return 'MAINTENANCE'
    case 'standby':
    default:
      return 'STANDBY'
  }
}
