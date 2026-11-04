import type { AmbulanceRow } from '@/features/emergency-dispatch/dispatch-list/types/ambulance'
import { fetchVehicleDetail } from '@/features/emergency-dispatch/dispatch-list/api/vehicle-detail-api'
import { fetchVehicleList } from '@/features/emergency-dispatch/dispatch-list/api/vehicle-ledger-api'

export type { AmbulanceRow }

/** 车辆详情 · GET /v1/vehicles/{id}（转发到 dispatch-list 模块实现） */
export { fetchVehicleDetail as fetchAmbulanceDetail }

/** 全量车辆台账，兼容监控大屏、会诊发起等不分页场景。 */
export function fetchAmbulanceList(): Promise<AmbulanceRow[]> {
  return fetchVehicleList()
}
