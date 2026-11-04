import type { VehicleDevice } from '@/features/emergency-dispatch/realtime-dispatch/types/realtime-dispatch'
import { mockFetchVehicleDevices } from '@/mocks/ambulance-mock'
import { isMockEnabled } from '@/utils/env'
import { httpGet } from '@/utils/request'

/** 车载设备列表项 · 接口文档 4.5.6 */
export interface VehicleDeviceItem {
  id: string
  deviceCode: string
  deviceType: string
  name: string
  online: boolean
  streamUrl: string | null
  streamExpireAt: string | null
  lastOnlineAt: string | null
  syncStatus: 'OK' | 'FAILED'
}

/** 车载设备查询响应 · 接口文档 4.5.6 */
export interface VehicleDeviceList {
  list: VehicleDeviceItem[]
}

function toVehicleDevice(item: VehicleDeviceItem): VehicleDevice {
  return {
    id: item.id,
    deviceCode: item.deviceCode,
    name: item.name,
    type: item.deviceType,
    online: item.online,
    streamUrl: item.streamUrl,
    streamExpireAt: item.streamExpireAt,
    lastOnlineAt: item.lastOnlineAt,
    syncStatus: item.syncStatus,
  }
}

/** 车载设备查询 · GET /v1/vehicles/{id}/devices；mock 开启时返回本地演示数据。 */
export async function fetchVehicleDevices(vehicleId: number): Promise<VehicleDevice[]> {
  if (!isMockEnabled()) {
    const data = await httpGet<VehicleDeviceList>(`/v1/vehicles/${vehicleId}/devices`)
    return data.list.map(toVehicleDevice)
  }
  return mockFetchVehicleDevices(vehicleId)
}
