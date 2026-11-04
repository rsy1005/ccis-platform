import type {
  DepartmentChiefOption,
  DepartmentCreatePayload,
  DepartmentDetail,
  DepartmentOrgOption,
  DepartmentQuery,
  DepartmentRow,
  DepartmentStatus,
  DepartmentType,
  DepartmentUpdatePayload,
} from '@/features/system-config/department-management/types/department'
import type { PageData, PageQuery } from '@/shared/types/page-result'
import {
  mockCreateDepartment,
  mockDepartmentChiefs,
  mockDepartmentDetail,
  mockDepartmentList,
  mockDepartmentOrgs,
  mockToggleDepartmentStatus,
  mockUpdateDepartment,
} from '@/mocks/department-management-mock'

export type {
  DepartmentChiefOption,
  DepartmentCreatePayload,
  DepartmentDetail,
  DepartmentOrgOption,
  DepartmentQuery,
  DepartmentRow,
  DepartmentStatus,
  DepartmentType,
  DepartmentUpdatePayload,
}

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function fetchDepartmentOrgs(): Promise<DepartmentOrgOption[]> {
  return mockDepartmentOrgs()
}

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function fetchDepartmentChiefs(orgId: string): Promise<DepartmentChiefOption[]> {
  return mockDepartmentChiefs(orgId)
}

/** 科室列表 · GET /departments */
export function fetchDepartmentList(
  params: DepartmentQuery & PageQuery,
): Promise<PageData<DepartmentRow>> {
  return mockDepartmentList(params)
}

/** 科室详情 · GET /departments/{id} */
export function fetchDepartmentDetail(id: string): Promise<DepartmentDetail> {
  return mockDepartmentDetail(id)
}

/** 新增科室 · POST /orgs/{orgId}/departments */
export function createDepartment(
  orgId: string,
  payload: DepartmentCreatePayload,
): Promise<DepartmentDetail> {
  return mockCreateDepartment(orgId, payload)
}

/** 修改科室 · PUT /departments/{id} */
export function updateDepartment(
  id: string,
  payload: DepartmentUpdatePayload,
): Promise<DepartmentDetail> {
  return mockUpdateDepartment(id, payload)
}

/** 启用/停用科室 · PUT /departments/{id}/status */
export function toggleDepartmentStatus(
  id: string,
  status: DepartmentStatus,
): Promise<DepartmentRow> {
  return mockToggleDepartmentStatus(id, status)
}
