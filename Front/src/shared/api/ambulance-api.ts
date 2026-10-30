import type { AmbulanceRow } from '@/features/emergency-dispatch/dispatch-list/types/ambulance'
import { mockAmbulanceDetail, mockAmbulanceList } from '@/mocks/ambulance-mock'

export type { AmbulanceRow }

/** 救护车列表演示环境统一使用本地 mock，不发起真实网络请求。 */

/** 车辆列表 · GET /dispatch/vehicles */
export function fetchAmbulanceList(): Promise<AmbulanceRow[]> {
  return mockAmbulanceList()
}

/** 车辆详情 · GET /dispatch/vehicles/{id} */
export function fetchAmbulanceDetail(id: number): Promise<AmbulanceRow> {
  return mockAmbulanceDetail(id)
}
