import type {
  BindDeviceBedPayload,
  DeviceListQuery,
  DevicePage,
  DeviceTypeOption,
} from '@/mocks/bedside-devices-mock'
import {
  mockBindDeviceBed,
  mockDeviceDetail,
  mockDevices,
  mockDeviceTypeOptions,
  mockUnbindDeviceBed,
} from '@/mocks/bedside-devices-mock'

export type {
  BindDeviceBedPayload,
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

/** POST /devices/{id}/bed-bind —— 设备绑定床旁（维修中禁绑）。 */
export function bindDeviceBed(id: string, payload: BindDeviceBedPayload): Promise<void> {
  return mockBindDeviceBed(id, payload)
}

/** POST /devices/{id}/bed-unbind —— 设备解除床旁绑定。 */
export function unbindDeviceBed(id: string): Promise<void> {
  return mockUnbindDeviceBed(id)
}
