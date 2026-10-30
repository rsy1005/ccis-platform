import type {
  ExternalSystemQuery,
  ExternalSystemRow,
  ExternalSystemStats,
  IntegrationStatus,
} from '@/features/system-config/external-systems/types/external-system'
import type { PageQuery } from '@/shared/types/page-result'
import {
  mockExternalSystems,
  mockExternalSystemStats,
  mockTestIntegration,
  mockUpdateIntegrationStatus,
} from '@/mocks/external-systems-mock'

export type { ExternalSystemQuery, ExternalSystemRow, ExternalSystemStats, IntegrationStatus }

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function fetchExternalSystems(params: ExternalSystemQuery & PageQuery) {
  return mockExternalSystems(params)
}

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function fetchExternalSystemStats(): Promise<ExternalSystemStats> {
  return mockExternalSystemStats()
}

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function testIntegration(id: string) {
  return mockTestIntegration(id)
}

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function updateIntegrationStatus(id: string, status: IntegrationStatus) {
  return mockUpdateIntegrationStatus(id, status)
}
