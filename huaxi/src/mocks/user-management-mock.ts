import type {
  UserCreatePayload,
  UserQuery,
  UserRow,
  UserStatus,
  UserUpdatePayload,
} from '@/features/system-config/user-management/types/user-management'
import type { PageData, PageQuery } from '@/shared/types/page-result'
import { mockDelay } from '@/mocks/mock-delay'

/**
 * 用户管理演示数据。
 * 字段仅用于跑通页面，不能当作正式接口字段。
 */

const users: UserRow[] = [
  {
    id: 1,
    username: 'zhangwei',
    name: '张伟',
    phone: '13800001111',
    role: 'DOCTOR',
    dept: '急诊科',
    status: 1,
    createdAt: '2025-03-12T09:00:00',
    lastLoginAt: '2026-10-27T08:30:00',
  },
  {
    id: 2,
    username: 'lina',
    name: '李娜',
    phone: '13800002222',
    role: 'MEDICAL_ADMIN',
    dept: '医务部',
    status: 1,
    createdAt: '2025-03-12T09:10:00',
    lastLoginAt: '2026-10-27T07:55:00',
  },
  {
    id: 3,
    username: 'wangqiang',
    name: '王强',
    phone: '13800003333',
    role: 'DISPATCHER',
    dept: '急救调度中心',
    status: 1,
    createdAt: '2025-04-20T14:00:00',
    lastLoginAt: '2026-10-27T08:10:00',
  },
  {
    id: 4,
    username: 'chenjing',
    name: '陈静',
    phone: '13800004444',
    role: 'NURSE',
    dept: '护理部',
    status: 1,
    createdAt: '2025-04-20T14:10:00',
    lastLoginAt: '2026-10-26T18:00:00',
  },
  {
    id: 5,
    username: 'liuyang',
    name: '刘洋',
    phone: '13800005555',
    role: 'ADMIN',
    dept: '信息中心',
    status: 1,
    createdAt: '2025-01-05T09:00:00',
    lastLoginAt: '2026-10-27T09:00:00',
  },
  {
    id: 6,
    username: 'zhaomin',
    name: '赵敏',
    phone: '13800006666',
    role: 'QC',
    dept: '质控科',
    status: 1,
    createdAt: '2025-05-12T09:00:00',
    lastLoginAt: '2026-10-25T16:20:00',
  },
  {
    id: 7,
    username: 'sunli',
    name: '孙丽',
    phone: '13800007777',
    role: 'NURSE',
    dept: '重症医学科',
    status: 1,
    createdAt: '2025-06-01T09:00:00',
    lastLoginAt: '2026-10-27T06:40:00',
  },
  {
    id: 8,
    username: 'zhoujie',
    name: '周杰',
    phone: '13800008888',
    role: 'DOCTOR',
    dept: '急诊科',
    status: 1,
    createdAt: '2025-06-01T09:10:00',
    lastLoginAt: '2026-10-26T21:00:00',
  },
  {
    id: 9,
    username: 'wuxia',
    name: '吴霞',
    phone: '13800009999',
    role: 'VIEWER',
    dept: '行政办公室',
    status: 1,
    createdAt: '2025-07-08T10:00:00',
    lastLoginAt: '2026-10-20T11:00:00',
  },
  {
    id: 10,
    username: 'zhengli',
    name: '郑丽',
    phone: '13800010000',
    role: 'NURSE',
    dept: '护理部',
    status: 0,
    createdAt: '2025-08-15T09:00:00',
    lastLoginAt: '2026-09-30T09:00:00',
  },
  {
    id: 11,
    username: 'huangwei',
    name: '黄伟',
    phone: '13800011111',
    role: 'DISPATCHER',
    dept: '急救调度中心',
    status: 1,
    createdAt: '2025-08-15T09:10:00',
    lastLoginAt: '2026-10-27T07:20:00',
  },
  {
    id: 12,
    username: 'linna',
    name: '林娜',
    phone: '13800012222',
    role: 'DOCTOR',
    dept: '心血管内科',
    status: 1,
    createdAt: '2025-09-01T09:00:00',
    lastLoginAt: '2026-10-24T15:00:00',
  },
]

let nextUserId = 100

function matches(row: UserRow, params: UserQuery & PageQuery) {
  const keyword = params.keyword.trim()
  if (
    keyword &&
    !row.username.includes(keyword) &&
    !row.name.includes(keyword) &&
    !row.phone.includes(keyword)
  ) {
    return false
  }
  if (params.role && row.role !== params.role) {
    return false
  }
  if (params.status !== '' && params.status !== null && row.status !== params.status) {
    return false
  }
  return true
}

export async function mockUserList(params: UserQuery & PageQuery): Promise<PageData<UserRow>> {
  await mockDelay(300)
  const filtered = users.filter((row) => matches(row, params))
  const start = (params.pageNum - 1) * params.pageSize
  return {
    list: filtered.slice(start, start + params.pageSize).map((row) => ({ ...row })),
    total: filtered.length,
  }
}

export async function mockCreateUser(payload: UserCreatePayload): Promise<UserRow> {
  await mockDelay(400)
  if (users.some((row) => row.username === payload.username)) {
    throw new Error('该账号已存在，请更换后重试。')
  }
  const created: UserRow = {
    id: nextUserId++,
    username: payload.username,
    name: payload.name,
    phone: payload.phone,
    role: payload.role,
    dept: payload.dept,
    status: 1,
    createdAt: '2026-10-27T10:30:00',
    lastLoginAt: null,
  }
  users.unshift(created)
  return { ...created }
}

export async function mockDeleteUser(id: number): Promise<void> {
  await mockDelay(300)
  const index = users.findIndex((row) => row.id === id)
  if (index === -1) {
    throw new Error('该用户已被删除，请刷新后重试。')
  }
  users.splice(index, 1)
}

export async function mockResetUserPassword(id: number, password: string): Promise<void> {
  await mockDelay(300)
  const user = users.find((row) => row.id === id)
  if (!user) {
    throw new Error('该用户已被删除，请刷新后重试。')
  }
  // 演示环境不真实保存密码，仅校验用户存在。
  void password
}

export async function mockUpdateUser(id: number, payload: UserUpdatePayload): Promise<UserRow> {
  await mockDelay(300)
  const user = users.find((row) => row.id === id)
  if (!user) {
    throw new Error('该用户已被删除，请刷新后重试。')
  }
  Object.assign(user, payload)
  return { ...user }
}

export async function mockToggleUserStatus(id: number, status: UserStatus): Promise<UserRow> {
  await mockDelay(300)
  const user = users.find((row) => row.id === id)
  if (!user) {
    throw new Error('该用户已被删除，请刷新后重试。')
  }
  user.status = status
  return { ...user }
}
