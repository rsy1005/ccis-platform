import type {
  ArchiveTabKey,
  GrassrootsArchive,
  GrassrootsBedMonitor,
  GrassrootsMonitorOverview,
  GrassrootsRecordItem,
  GrassrootsVitalSign,
  InstitutionType,
  RemoteInstitution,
  RemoteVideoFeed,
  RemoteVitalRow,
  Severity,
} from '@/mocks/grassroots-monitor-mock'
import {
  mockFetchGrassrootsArchive,
  mockFetchGrassrootsBedMonitor,
  mockFetchGrassrootsMonitor,
  tickGrassrootsVitals,
} from '@/mocks/grassroots-monitor-mock'

export type {
  ArchiveTabKey,
  GrassrootsArchive,
  GrassrootsBedMonitor,
  GrassrootsMonitorOverview,
  GrassrootsRecordItem,
  GrassrootsVitalSign,
  InstitutionType,
  RemoteInstitution,
  RemoteVideoFeed,
  RemoteVitalRow,
  Severity,
}

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function fetchGrassrootsMonitor(): Promise<GrassrootsMonitorOverview> {
  return mockFetchGrassrootsMonitor()
}

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function tickGrassrootsSnapshot(rows: RemoteVitalRow[]): Promise<RemoteVitalRow[]> {
  return Promise.resolve(tickGrassrootsVitals(rows))
}

/** 床位监护弹窗：视频源对应患者的实时体征与四类记录。 */
export function fetchGrassrootsBedMonitor(feedId: string): Promise<GrassrootsBedMonitor> {
  return mockFetchGrassrootsBedMonitor(feedId)
}

/** 患者档案弹窗：基本资料、病情概览与分类记录。 */
export function fetchGrassrootsArchive(feedId: string): Promise<GrassrootsArchive> {
  return mockFetchGrassrootsArchive(feedId)
}
