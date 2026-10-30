import type { UserProfile } from '@/shared/types/user-profile'
import { mockLogin, mockRefresh, mockSession } from '@/mocks/auth-mock'

export interface LoginPayload {
  loginName: string
  password: string
}

export interface SessionResult {
  profile: UserProfile
  permissions: string[]
}

export interface LoginResult extends SessionResult {
  token: string
}

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function loginApi(payload: LoginPayload) {
  return mockLogin(payload.loginName)
}

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function fetchSessionApi() {
  return mockSession()
}

/** 刷新令牌 · POST /auth/refresh（演练环境统一使用本地 mock）。 */
export function refreshApi(_refreshToken: string) {
  return mockRefresh()
}
