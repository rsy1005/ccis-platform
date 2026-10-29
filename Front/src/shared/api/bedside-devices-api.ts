import type {
  BedsideDevicesOverview,
  DeviceInspection,
  DeviceRow,
  DeviceStatus,
  DeviceUseRecord,
} from '@/mocks/bedside-devices-mock'
import { mockFetchBedsideDevices, mockGetDeviceRecords } from '@/mocks/bedside-devices-mock'

export type { BedsideDevicesOverview, DeviceInspection, DeviceRow, DeviceStatus, DeviceUseRecord }

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function fetchBedsideDevices(): Promise<BedsideDevicesOverview> {
  return mockFetchBedsideDevices()
}

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function fetchDeviceRecords(deviceId: string): Promise<DeviceUseRecord[]> {
  return Promise.resolve(mockGetDeviceRecords(deviceId))
}

interface DeviceActionResult {
  success: boolean
  status?: DeviceStatus
}

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function startUseDevice(payload: {
  deviceId: string
  doctorName: string
  startTime: string
  remark?: string
}) {
  void payload
  return Promise.resolve({
    success: true,
    status: 'IN_USE' as DeviceStatus,
  } satisfies DeviceActionResult)
}

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function endUseDevice(payload: {
  deviceId: string
  returnState: 'NORMAL' | 'ABNORMAL_OK' | 'NEED_REPAIR'
  endTime: string
  remark?: string
}) {
  const newStatus: DeviceStatus = payload.returnState === 'NEED_REPAIR' ? 'MAINTENANCE' : 'IDLE'
  return Promise.resolve({ success: true, status: newStatus } satisfies DeviceActionResult)
}

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function bindDevice(payload: { deviceId: string; boundDept: string; bedNo: string }) {
  void payload
  return Promise.resolve({
    success: true,
    status: 'BOUND' as DeviceStatus,
  } satisfies DeviceActionResult)
}

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function unbindDevice(payload: { deviceId: string }) {
  void payload
  return Promise.resolve({
    success: true,
    status: 'IDLE' as DeviceStatus,
  } satisfies DeviceActionResult)
}
