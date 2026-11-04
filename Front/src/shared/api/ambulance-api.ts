import type { AmbulanceRow } from '@/features/emergency-dispatch/dispatch-list/types/ambulance'
import type { VehicleDevice } from '@/features/emergency-dispatch/realtime-dispatch/types/realtime-dispatch'
import { fetchVehicleDetail } from '@/features/emergency-dispatch/dispatch-list/api/vehicle-detail-api'
import { fetchVehicleList } from '@/features/emergency-dispatch/dispatch-list/api/vehicle-ledger-api'
import { mockFetchVehicleDevices } from '@/mocks/ambulance-mock'

export type { AmbulanceRow, VehicleDevice }

/** 车辆详情 · GET /v1/vehicles/{id}（转发到 dispatch-list 模块实现） */
export { fetchVehicleDetail as fetchAmbulanceDetail }

/** 全量车辆台账，兼容监控大屏、会诊发起等不分页场景。 */
export function fetchAmbulanceList(): Promise<AmbulanceRow[]> {
  return fetchVehicleList()
}

/** 车载设备列表 · GET /vehicles/{id}/devices */
export function fetchVehicleDevices(vehicleId: number): Promise<VehicleDevice[]> {
  return mockFetchVehicleDevices(vehicleId)
}
