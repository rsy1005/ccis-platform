import type { VehicleLocation } from '@/features/emergency-dispatch/dispatch-list/types/ambulance'
import type { VehicleTrackPoint } from '@/features/emergency-dispatch/realtime-dispatch/types/realtime-dispatch'
import { mockFetchVehicleTrack } from '@/mocks/realtime-dispatch-mock'
import { isMockEnabled } from '@/utils/env'
import { httpGet } from '@/utils/request'

/** 车辆轨迹查询参数 · 接口文档 4.5.4 */
export interface VehicleTrackQuery {
  startTime?: string
  endTime?: string
  maxPoints?: number
  pageNum?: number
  pageSize?: number
}

/** 轨迹点 · 接口文档 4.5.4 */
export interface VehicleTrackItem {
  id: string
  taskId: string | null
  locatedAt: string
  longitude: number
  latitude: number
  speed: number
  direction: number
  accuracy: number
  source: string
}

/** 车辆轨迹查询响应 · 接口文档 4.5.4 */
export interface VehicleTrackPage {
  pageNum: number
  pageSize: number
  total: number
  vehicleId: string
  vehicleCode: string
  startTime: string | null
  endTime: string | null
  maxPoints: number
  latestLocation: VehicleLocation | null
  list: VehicleTrackItem[]
}

/** 页面侧轨迹结果 */
export interface VehicleTrackResult {
  latestLocation: VehicleLocation | null
  points: VehicleTrackPoint[]
}

/** 车辆轨迹查询回放 · GET /v1/vehicles/{id}/track；mock 开启时返回本地演示数据。 */
export async function fetchVehicleTrack(
  vehicleId: number,
  query: VehicleTrackQuery = {},
): Promise<VehicleTrackResult> {
  if (!isMockEnabled()) {
    const data = await httpGet<VehicleTrackPage>(`/v1/vehicles/${vehicleId}/track`, {
      params: query,
    })
    return {
      latestLocation: data.latestLocation,
      points: data.list.map((point) => ({
        lng: point.longitude,
        lat: point.latitude,
        time: point.locatedAt,
      })),
    }
  }
  return {
    latestLocation: null,
    points: await mockFetchVehicleTrack(vehicleId),
  }
}
