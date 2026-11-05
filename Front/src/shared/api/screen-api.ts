import type { ScreenOverview } from '@/features/gis-map/types/screen-overview'
import { mockScreenOverview } from '@/mocks/screen-overview-mock'

export type { ScreenOverview } from '@/features/gis-map/types/screen-overview'

/** 监控大屏聚合快照 · GET /screen/overview（演练环境统一使用本地 mock，不发起真实网络请求）。 */
export function fetchScreenOverviewApi(): Promise<ScreenOverview> {
  return mockScreenOverview()
}
