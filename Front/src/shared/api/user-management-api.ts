import type {
  UserCreatePayload,
  UserQuery,
  UserRow,
  UserStatus,
  UserUpdatePayload,
} from '@/features/system-config/user-management/types/user-management'
import type { PageData, PageQuery } from '@/shared/types/page-result'
import {
  mockCreateUser,
  mockDeleteUser,
  mockResetUserPassword,
  mockToggleUserStatus,
  mockUpdateUser,
  mockUserList,
} from '@/mocks/user-management-mock'
import { isMockEnabled } from '@/utils/env'
import { httpDelete, httpGet, httpPost, httpPut } from '@/utils/request'

export type { UserCreatePayload, UserQuery, UserRow, UserStatus, UserUpdatePayload }

/** 用户列表查询参数（status=0 为「禁用」，必须与「全部」区分）。 */
function buildListParams(params: UserQuery & PageQuery) {
  return {
    pageNum: params.pageNum,
    pageSize: params.pageSize,
    ...(params.keyword?.trim() ? { keyword: params.keyword.trim() } : {}),
    ...(params.role?.trim() ? { role: params.role.trim() } : {}),
    ...(params.status === 0 || params.status === 1 ? { status: params.status } : {}),
  }
}

/** 用户列表 · GET /v1/users。 */
export function fetchUserList(params: UserQuery & PageQuery): Promise<PageData<UserRow>> {
  if (!isMockEnabled()) {
    return httpGet<PageData<UserRow>>('/v1/users', { params: buildListParams(params) })
  }
  return mockUserList(params)
}

/** 新增用户 · POST /v1/users。 */
export function createUser(payload: UserCreatePayload): Promise<UserRow> {
  if (!isMockEnabled()) {
    return httpPost<UserRow>('/v1/users', payload)
  }
  return mockCreateUser(payload)
}

/** 删除用户 · DELETE /v1/users/{id}。 */
export function deleteUser(id: number): Promise<void> {
  if (!isMockEnabled()) {
    return httpDelete<void>(`/v1/users/${id}`)
  }
  return mockDeleteUser(id)
}

/** 重置密码 · PUT /v1/users/{id}/password（服务端加密存储）。 */
export function resetUserPassword(id: number, password: string): Promise<void> {
  if (!isMockEnabled()) {
    return httpPut<void>(`/v1/users/${id}/password`, { password })
  }
  return mockResetUserPassword(id, password)
}

/** 编辑用户 · PUT /v1/users/{id}。 */
export function updateUser(id: number, payload: UserUpdatePayload): Promise<UserRow> {
  if (!isMockEnabled()) {
    return httpPut<UserRow>(`/v1/users/${id}`, payload)
  }
  return mockUpdateUser(id, payload)
}

/** 启用 / 禁用 · PUT /v1/users/{id}/status。 */
export function toggleUserStatus(id: number, status: UserStatus): Promise<UserRow> {
  if (!isMockEnabled()) {
    return httpPut<UserRow>(`/v1/users/${id}/status`, { status })
  }
  return mockToggleUserStatus(id, status)
}
