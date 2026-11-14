import type {
  PermissionItem,
  RoleCreatePayload,
  RolePermissionDetail,
  RolePermissionRow,
  RolePermissionSavePayload,
  RoleUpdatePayload,
} from '@/features/system-config/role-permission/types/role-permission'
import {
  mockCreateRole,
  mockPermissionOptions,
  mockRolePermissionDetail,
  mockRolePermissionList,
  mockSaveRolePermissions,
  mockUpdateRole,
} from '@/mocks/role-permission-mock'
import { isMockEnabled } from '@/utils/env'
import { httpGet, httpPost, httpPut } from '@/utils/request'

export type {
  PermissionItem,
  RoleCreatePayload,
  RolePermissionDetail,
  RolePermissionRow,
  RolePermissionSavePayload,
  RoleUpdatePayload,
}

/** 角色权限列表 · GET /v1/roles（全量返回，不分页）。 */
export function fetchRolePermissionList(): Promise<RolePermissionRow[]> {
  if (!isMockEnabled()) {
    return httpGet<RolePermissionRow[]>('/v1/roles')
  }
  return mockRolePermissionList()
}

/** 角色权限详情（含全部权限点）· GET /v1/roles/{id}/permissions。 */
export function fetchRolePermissionDetail(id: number): Promise<RolePermissionDetail> {
  if (!isMockEnabled()) {
    return httpGet<RolePermissionDetail>(`/v1/roles/${id}/permissions`)
  }
  return mockRolePermissionDetail(id)
}

/** 全部可分配权限点 · GET /v1/roles/permissions（路由先于 {id} 注册）。 */
export function fetchPermissionOptions(): Promise<PermissionItem[]> {
  if (!isMockEnabled()) {
    return httpGet<PermissionItem[]>('/v1/roles/permissions')
  }
  return mockPermissionOptions()
}

/** 新增角色 · POST /v1/roles（code 全局唯一，创建后不可修改）。 */
export function createRole(payload: RoleCreatePayload): Promise<RolePermissionRow> {
  if (!isMockEnabled()) {
    return httpPost<RolePermissionRow>('/v1/roles', payload)
  }
  return mockCreateRole(payload)
}

/** 编辑角色 · PUT /v1/roles/{id}（仅名称/职责，version 乐观锁）。 */
export function updateRole(id: number, payload: RoleUpdatePayload): Promise<RolePermissionRow> {
  if (!isMockEnabled()) {
    return httpPut<RolePermissionRow>(`/v1/roles/${id}`, payload)
  }
  return mockUpdateRole(id, payload)
}

/** 保存角色权限 · PUT /v1/roles/{id}/permissions（全量覆盖，version 不符返回 409）。 */
export function saveRolePermissions(
  id: number,
  payload: RolePermissionSavePayload,
): Promise<RolePermissionRow> {
  if (!isMockEnabled()) {
    return httpPut<RolePermissionRow>(`/v1/roles/${id}/permissions`, payload)
  }
  return mockSaveRolePermissions(id, payload)
}
