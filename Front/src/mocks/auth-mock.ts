import type { UserProfile } from '@/shared/types/user-profile'
import { mockDelay } from '@/mocks/mock-delay'

/**
 * 框架演示数据。
 * 这里的字段不是业务接口文档，对接真实登录接口后停止调用本文件。
 */
const DEMO_PERMISSIONS = [
  'example:view',
  'example:create',
  'handover:view',
  'handover:fill:doctor',
  'handover:fill:nurse',
  'handover:review',
  'handover:export',
  'handover:settings',
]

export interface MockSession {
  profile: UserProfile
  permissions: string[]
}

export async function mockLogin(loginName: string) {
  await mockDelay(300)
  return {
    token: 'mock-token',
    profile: {
      id: 1,
      loginName,
      name: '演示用户',
    },
    permissions: DEMO_PERMISSIONS,
  }
}

export async function mockSession(): Promise<MockSession> {
  await mockDelay(200)
  return {
    profile: {
      id: 1,
      loginName: 'demo',
      name: '演示用户',
    },
    permissions: DEMO_PERMISSIONS,
  }
}

/** 刷新令牌（演练环境返回固定新令牌）。 */
export async function mockRefresh(): Promise<{ token: string }> {
  await mockDelay(150)
  return { token: 'mock-token-refreshed' }
}
