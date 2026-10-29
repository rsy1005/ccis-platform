import type { OrgCollaborationRecord, OrgDepartment, OrgRow } from '@/mocks/organizations-mock'
import { mockFetchOrganizations } from '@/mocks/organizations-mock'

export type { OrgCollaborationRecord, OrgDepartment, OrgRow }

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function fetchOrganizations(): Promise<OrgRow[]> {
  return mockFetchOrganizations()
}
