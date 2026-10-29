import type { BedOverview } from '@/mocks/bed-overview-mock'
import { mockFetchBedOverview } from '@/mocks/bed-overview-mock'

export type {
  BedDeptRow,
  BedOverviewStats,
  BedPatient,
  BedStatus,
  BedTile,
  BedType,
  CriticalAlert,
  HospitalBedGroup,
  Severity,
} from '@/mocks/bed-overview-mock'
export type { BedOverview }

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function fetchBedOverview(): Promise<BedOverview> {
  return mockFetchBedOverview()
}
