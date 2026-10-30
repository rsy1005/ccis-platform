import type {
  PermissionItem,
  RolePermissionDetail,
  RolePermissionRow,
} from '@/features/system-config/role-permission/types/role-permission'
import { mockRolePermissionDetail, mockRolePermissionList } from '@/mocks/role-permission-mock'

export type { PermissionItem, RolePermissionDetail, RolePermissionRow }

/** 角色权限列表 · GET /api/v1/roles（演练环境使用本地 mock）。 */
export function fetchRolePermissionList(): Promise<RolePermissionRow[]> {
  return mockRolePermissionList()
}

/** 角色权限详情 · GET /api/v1/roles/{id}/permissions（演练环境使用本地 mock）。 */
export function fetchRolePermissionDetail(id: number): Promise<RolePermissionDetail> {
  return mockRolePermissionDetail(id)
}
