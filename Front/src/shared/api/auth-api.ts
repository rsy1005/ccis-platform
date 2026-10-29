import type { UserProfile } from '@/shared/types/user-profile'
import { mockLogin, mockSession } from '@/mocks/auth-mock'

export interface LoginPayload {
  username: string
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
  return mockLogin(payload.username)
}

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function fetchSessionApi() {
  return mockSession()
}
