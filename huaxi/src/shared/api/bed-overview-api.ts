import type { BedListQuery, BedOverview } from '@/mocks/bed-overview-mock'
import type { ReservedBedQuery } from '@/mocks/reserved-beds-mock'
import {
  mockBedDetail,
  mockBedDevices,
  mockBedList,
  mockFetchBedOverview,
} from '@/mocks/bed-overview-mock'
import { mockReservedBeds } from '@/mocks/reserved-beds-mock'

export type {
  BedBoundDevice,
  BedCamera,
  BedDeptRow,
  BedDetail,
  BedDetailPatient,
  BedDeviceStatus,
  BedGender,
  BedListItem,
  BedListPage,
  BedListQuery,
  BedOverview,
  BedOverviewStats,
  BedPatient,
  BedStatus,
  BedTile,
  BedType,
  BedVitals,
  CriticalAlert,
  HospitalBedGroup,
  Severity,
} from '@/mocks/bed-overview-mock'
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
