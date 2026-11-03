import type {
  UserCreatePayload,
  UserQuery,
  UserRow,
  UserStatus,
  UserUpdatePayload,
} from '@/features/system-config/user-management/types/user-management'
import type { PageQuery } from '@/shared/types/page-result'
import {
  mockCreateUser,
  mockDeleteUser,
  mockResetUserPassword,
  mockToggleUserStatus,
  mockUpdateUser,
  mockUserList,
} from '@/mocks/user-management-mock'

export type { UserCreatePayload, UserQuery, UserRow, UserStatus, UserUpdatePayload }

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function fetchUserList(params: UserQuery & PageQuery) {
  return mockUserList(params)
}

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function createUser(payload: UserCreatePayload) {
  return mockCreateUser(payload)
}

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function deleteUser(id: number) {
  return mockDeleteUser(id)
}

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function resetUserPassword(id: number, password: string) {
  return mockResetUserPassword(id, password)
}

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function updateUser(id: number, payload: UserUpdatePayload) {
  return mockUpdateUser(id, payload)
}

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function toggleUserStatus(id: number, status: UserStatus) {
  return mockToggleUserStatus(id, status)
}
