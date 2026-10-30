import type { DeviceListQuery, DevicePage, DeviceTypeOption } from '@/mocks/bedside-devices-mock'
import { mockDeviceDetail, mockDevices, mockDeviceTypeOptions } from '@/mocks/bedside-devices-mock'

export type {
  DeviceCollectionStatus,
  DeviceDetail,
  DeviceExtSource,
  DeviceListQuery,
  DevicePage,
  DeviceRow,
  DeviceStatus,
  DeviceSyncStatus,
  DeviceTypeCode,
  DeviceTypeOption,
} from '@/mocks/bedside-devices-mock'

/** GET /devices/type-options —— 设备类型选项（含采集状态）。 */
export function fetchDeviceTypeOptions(): Promise<DeviceTypeOption[]> {
  return mockDeviceTypeOptions()
}

/** GET /devices —— 设备列表（服务端分页与筛选）。 */
export function fetchDevices(query: DeviceListQuery): Promise<DevicePage> {
  return mockDevices(query)
}

/** GET /devices/{id} —— 设备详情（只读台账，不含使用/巡检历史）。 */
export function fetchDeviceDetail(id: string) {
  return mockDeviceDetail(id)
}
