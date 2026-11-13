import type {
  CooperationType,
  DepartmentStatus,
  ExpertFilter,
  MemberStatus,
  OrgCooperationRecord,
  OrgCreatePayload,
  OrgDepartment,
  OrgDepartmentPayload,
  OrgDepartmentQuery,
  OrgDetail,
  OrgLevel,
  OrgMember,
  OrgMemberQuery,
  OrgQuery,
  OrgRecordQuery,
  OrgRow,
  OrgUpdatePayload,
  OrgVerifyStatus,
} from '@/features/county-critical-care/organizations/types/organizations'
import type { PageData } from '@/shared/types/page-result'
import {
  mockBatchMemberStatus,
  mockCooperationRecords,
  mockCreateDepartment,
  mockCreateOrg,
  mockDepartmentDetail,
  mockDepartments,
  mockDisableDepartment,
  mockOrgDetail,
  mockOrgMembers,
  mockOrgs,
  mockUpdateDepartment,
  mockUpdateOrg,
  mockVerifyOrg,
} from '@/mocks/organizations-mock'

export type {
  CooperationType,
  DepartmentStatus,
  ExpertFilter,
  MemberStatus,
  OrgCooperationRecord,
  OrgCreatePayload,
  OrgDepartment,
  OrgDepartmentPayload,
  OrgDepartmentQuery,
  OrgDetail,
  OrgLevel,
  OrgMember,
  OrgMemberQuery,
  OrgQuery,
  OrgRecordQuery,
  OrgRow,
  OrgUpdatePayload,
  OrgVerifyStatus,
}

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function fetchOrganizations(params: OrgQuery): Promise<PageData<OrgRow>> {
  return mockOrgs(params)
}

/** 机构详情 · GET /orgs/{orgId} */
export function fetchOrgDetail(orgId: string): Promise<OrgDetail> {
  return mockOrgDetail(orgId)
}

/** 修改机构 · PUT /orgs/{orgId} */
export function updateOrg(orgId: string, payload: OrgUpdatePayload): Promise<OrgDetail> {
  return mockUpdateOrg(orgId, payload)
}

/** 新增机构 · POST /orgs */
export function createOrg(payload: OrgCreatePayload): Promise<OrgRow> {
  return mockCreateOrg(payload)
}

/** 机构核实状态变更 · POST /orgs/{orgId}/verify */
export function verifyOrg(orgId: string, status: OrgVerifyStatus): Promise<void> {
  return mockVerifyOrg(orgId, status)
}

/** 科室列表 · GET /departments */
export function fetchDepartments(params: OrgDepartmentQuery): Promise<PageData<OrgDepartment>> {
  return mockDepartments(params)
}

/** 科室详情 · GET /departments/{id} */
export function fetchDepartmentDetail(id: string): Promise<OrgDepartment> {
  return mockDepartmentDetail(id)
}

/** 新增科室 · POST /orgs/{orgId}/departments */
export function createDepartment(
  orgId: string,
  payload: OrgDepartmentPayload,
): Promise<OrgDepartment> {
  return mockCreateDepartment(orgId, payload)
}

/** 修改科室 · PUT /departments/{id} */
export function updateDepartment(
  id: string,
  payload: OrgDepartmentPayload,
): Promise<OrgDepartment> {
  return mockUpdateDepartment(id, payload)
}

/** 停用科室 · POST /departments/{id}/disable */
export function disableDepartment(id: string): Promise<void> {
  return mockDisableDepartment(id)
}

/** 机构成员列表 · GET /orgs/{orgId}/members */
export function fetchOrgMembers(params: OrgMemberQuery): Promise<PageData<OrgMember>> {
  return mockOrgMembers(params)
}

/** 批量设置成员在职状态 · POST /orgs/{orgId}/members/status */
export function batchMemberStatus(ids: string[], status: MemberStatus): Promise<void> {
  return mockBatchMemberStatus(ids, status)
}

/** 协作记录列表 · GET /orgs/{orgId}/records */
export function fetchCooperationRecords(
  params: OrgRecordQuery,
): Promise<PageData<OrgCooperationRecord>> {
  return mockCooperationRecords(params)
}
