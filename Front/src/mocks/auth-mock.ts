import type { UserProfile } from '@/shared/types/user-profile'
import { mockDelay } from '@/mocks/mock-delay'

/**
 * 框架演示数据。
 * 这里的字段不是业务接口文档，对接真实登录接口后停止调用本文件。
 */
const DEMO_PERMISSIONS = ['example:view', 'example:create']

export interface MockSession {
  profile: UserProfile
  permissions: string[]
}

export async function mockLogin(username: string) {
  await mockDelay(300)
  return {
    token: 'mock-token',
    profile: {
      id: 1,
      username,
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
      username: 'demo',
      name: '演示用户',
    },
    permissions: DEMO_PERMISSIONS,
  }
}
