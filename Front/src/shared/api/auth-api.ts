import type { UserProfile } from '@/shared/types/user-profile'
import { mockLogin, mockRefresh, mockSession } from '@/mocks/auth-mock'
import { isMockEnabled } from '@/utils/env'
import { httpPost } from '@/utils/request'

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

export interface AuthUserRole {
  id: string
  code: string
  name: string
}

/** 登录接口返回的用户摘要 · POST /v1/auth/login */
export interface AuthUser {
  id: string
  loginName: string
  name: string
  occupation: string | null
  jobTitle: string | null
  orgId: string | null
  orgName: string | null
  deptId: string | null
  deptName: string | null
  workArea: string | null
  roles: AuthUserRole[]
}

/** 登录 · POST /v1/auth/login 响应 data */
export interface LoginResponse {
  accessToken: string
  refreshToken: string
  expiresIn: number
  user: AuthUser
}

/** 后端登录只返回角色，权限点按 RBAC 后续接口下发，暂置空。 */
function toLoginResult(data: LoginResponse): LoginResult {
  const { user } = data
  return {
    token: data.accessToken,
    profile: {
      id: Number(user.id),
      loginName: user.loginName,
      name: user.name,
      roleCode: user.roles[0]?.code,
      hospitalName: user.orgName ?? undefined,
      departmentName: user.deptName ?? undefined,
    },
    permissions: [],
  }
}

/** 登录 · POST /v1/auth/login；mock 关闭时请求真实后端。 */
export function loginApi(payload: LoginPayload): Promise<LoginResult> {
  if (!isMockEnabled()) {
    // 登录失败的提示由登录页展示，避免 401 被统一拦截成「登录已失效」。
    return httpPost<LoginResponse>('/v1/auth/login', payload, { silent: true }).then(toLoginResult)
  }
  return mockLogin(payload.loginName)
}

/**
 * 恢复会话（刷新页面后调用）。
 *
 * 后端目前没有 `/auth/me`，登录摘要由 user-store 的本地副本承载；这里只在
 * mock 模式返回假会话。**不能无条件返回 mockSession** —— 真实环境下一刷新
 * 就会把当前用户覆盖成「演示用户」。
 */
export async function fetchSessionApi(): Promise<SessionResult | null> {
  if (isMockEnabled()) {
    return mockSession()
  }
  return null
}

/** 刷新令牌 · POST /auth/refresh（演练环境统一使用本地 mock）。 */
export function refreshApi(_refreshToken: string) {
  return mockRefresh()
}
