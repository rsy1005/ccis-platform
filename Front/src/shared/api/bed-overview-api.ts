import type {
  BedListQuery,
  BedOverview,
  BindBedDevicePayload,
  BindBedPatientPayload,
} from '@/mocks/bed-overview-mock'
import type { ReservedBedQuery } from '@/mocks/reserved-beds-mock'
import {
  mockBedDetail,
  mockBedDevices,
  mockBedList,
  mockBedOpLogs,
  mockBindableDevices,
  mockBindBedDevice,
  mockBindBedPatient,
  mockFetchBedOverview,
  mockFinishBedMaintenance,
  mockReplaceBedPatient,
  mockStartBedMaintenance,
  mockTransferBed,
  mockUnbindBedDevice,
  mockUnbindBedPatient,
  mockUnboundBedPatients,
} from '@/mocks/bed-overview-mock'
import { mockReservedBeds } from '@/mocks/reserved-beds-mock'

export type {
  BedBoundDevice,
  BedCamera,
  BedCandidate,
  BedDeptRow,
  BedDetail,
  BedDetailPatient,
  BedDeviceStatus,
  BedGender,
  BedListItem,
  BedListPage,
  BedListQuery,
  BedOpAction,
  BedOpLog,
  BedOverview,
  BedOverviewStats,
  BedPatient,
  BedStatus,
  BedTile,
  BedType,
  BedVitals,
  BindBedDevicePayload,
  BindBedPatientPayload,
  CriticalAlert,
  HospitalBedGroup,
  Severity,
} from '@/mocks/bed-overview-mock'
export { BED_OP_LABELS } from '@/mocks/bed-overview-mock'
export type {
  ReservedBed,
  ReservedBedPage,
  ReservedBedQuery,
  ReserveStatus,
} from '@/mocks/reserved-beds-mock'

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function fetchBedOverview(): Promise<BedOverview> {
  return mockFetchBedOverview()
}

/** GET /beds —— 床位列表（服务端分页与筛选）。 */
export function fetchBedList(query: BedListQuery) {
  return mockBedList(query)
}

/** GET /beds/reserved —— 预留床位列表。 */
export function fetchReservedBeds(query: ReservedBedQuery) {
  return mockReservedBeds(query)
}

/** GET /beds/{id} —— 床位监护详情。 */
export function fetchBedDetail(id: string) {
  return mockBedDetail(id)
}

/** GET /beds/{id}/devices —— 床位绑定设备。 */
export function fetchBedDevices(id: string) {
  return mockBedDevices(id)
}

/** GET /beds/unbound-patients —— 在院未绑定床位患者候选。 */
export function fetchUnboundBedPatients() {
  return mockUnboundBedPatients()
}

/** GET /beds/bindable-devices —— 可绑定到床位的空闲设备台账。 */
export function fetchBindableDevices() {
  return mockBindableDevices()
}

/** GET /beds/{id}/op-logs —— 床位操作日志。 */
export function fetchBedOpLogs(bedId: string) {
  return mockBedOpLogs(bedId)
}

/** POST /beds/{id}/bind —— 空闲床位绑定患者。 */
export function bindBedPatient(id: string, payload: BindBedPatientPayload) {
  return mockBindBedPatient(id, payload)
}

/** POST /beds/{id}/unbind —— 占用床位解绑出院。 */
export function unbindBedPatient(id: string) {
  return mockUnbindBedPatient(id)
}

/** POST /beds/{id}/replace-patient —— 床位换人。 */
export function replaceBedPatient(id: string, payload: BindBedPatientPayload) {
  return mockReplaceBedPatient(id, payload)
}

/** POST /beds/{id}/transfer —— 患者转床。 */
export function transferBed(id: string, targetBedId: string) {
  return mockTransferBed(id, targetBedId)
}

/** POST /beds/{id}/maintenance/start —— 床位报修。 */
export function startBedMaintenance(id: string, reason: string) {
  return mockStartBedMaintenance(id, reason)
}

/** POST /beds/{id}/maintenance/finish —— 维修完成。 */
export function finishBedMaintenance(id: string) {
  return mockFinishBedMaintenance(id)
}

/** POST /beds/{id}/devices/bind —— 绑定床位设备。 */
export function bindBedDevice(id: string, payload: BindBedDevicePayload) {
  return mockBindBedDevice(id, payload)
}

/** POST /beds/{id}/devices/{deviceId}/unbind —— 解绑床位设备。 */
export function unbindBedDevice(id: string, deviceId: string) {
  return mockUnbindBedDevice(id, deviceId)
}
