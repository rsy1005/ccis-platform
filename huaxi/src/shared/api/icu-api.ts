import type { IcuBedRow, IcuBedStatus, IcuVitals } from '@/mocks/icu-mock'
import { mockFetchIcuBeds, tickIcuVitals } from '@/mocks/icu-mock'

export type { IcuBedRow, IcuBedStatus, IcuVitals }

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function fetchIcuBeds() {
  return mockFetchIcuBeds()
}

/**
 * 把现有床位列表里的生命体征做一次微抖动。
 * 演练环境由本地 mock 轮询驱动，不发起真实网络请求。
 */
export function tickIcuSnapshot(rows: IcuBedRow[]): Promise<IcuBedRow[]> {
  return Promise.resolve(tickIcuVitals(rows))
}
