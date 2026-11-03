import type {
  PermissionItem,
  RolePermissionDetail,
  RolePermissionRow,
  RolePermissionSavePayload,
} from '@/features/system-config/role-permission/types/role-permission'
import {
  mockRolePermissionDetail,
  mockRolePermissionList,
  mockSaveRolePermissions,
} from '@/mocks/role-permission-mock'

export type { PermissionItem, RolePermissionDetail, RolePermissionRow, RolePermissionSavePayload }

/** 角色权限列表 · GET /api/v1/roles（演练环境使用本地 mock）。 */
export function fetchRolePermissionList(): Promise<RolePermissionRow[]> {
  return mockRolePermissionList()
}

/** 角色权限详情 · GET /api/v1/roles/{id}/permissions（演练环境使用本地 mock）。 */
export function fetchRolePermissionDetail(id: number): Promise<RolePermissionDetail> {
  return mockRolePermissionDetail(id)
}

/** 保存角色权限 · PUT /api/v1/roles/{id}/permissions（全量覆盖，version 不符返回 409）。 */
export function saveRolePermissions(
  id: number,
  payload: RolePermissionSavePayload,
): Promise<RolePermissionRow> {
  return mockSaveRolePermissions(id, payload)
}
