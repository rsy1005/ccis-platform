import type {
  PermissionItem,
  RoleCode,
  RoleCreatePayload,
  RolePermissionDetail,
  RolePermissionRow,
  RolePermissionSavePayload,
  RoleUpdatePayload,
} from '@/features/system-config/role-permission/types/role-permission'
import { mockDelay } from '@/mocks/mock-delay'
import { formatDate } from '@/utils/format-date'

/** 全部可分配权限点 · GET /api/v1/roles/permissions */
export const PERMISSION_ITEMS: PermissionItem[] = [
  {
    code: 'dispatch:event',
    name: '急救事件',
    module: 'dispatch',
    actions: ['查看', '创建', '修改', '删除', '关闭'],
  },
  {
    code: 'dispatch:realtime',
    name: '实时出警',
    module: 'dispatch',
    actions: ['查看', '调度', '补录'],
  },
  {
    code: 'dispatch:transfer',
    name: '医院转诊',
    module: 'dispatch',
    actions: ['查看', '创建', '流转'],
  },
  {
    code: 'warning:overview',
    name: '预警总览',
    module: 'warning',
    actions: ['查看', '导出'],
  },
  {
    code: 'warning:ledger',
    name: '预警台账',
    module: 'warning',
    actions: ['查看', '处置', '升级', '忽略'],
  },
  {
    code: 'warning:department',
    name: '科室监控',
    module: 'warning',
    actions: ['查看', '复评', '归档'],
  },
  {
    code: 'warning:focus',
    name: '重点关注',
    module: 'warning',
    actions: ['查看'],
  },
  {
    code: 'quality:board',
    name: '质控整改看板',
    module: 'quality',
    actions: ['查看', '登记', '处理'],
  },
  {
    code: 'quality:statistics',
    name: '质控统计',
    module: 'quality',
    actions: ['查看', '导出'],
  },
  {
    code: 'quality:standard',
    name: '质控标准',
    module: 'quality',
    actions: ['查看', '新增', '修改', '启停'],
  },
  {
    code: 'quality:rule',
    name: '质控规则',
    module: 'quality',
    actions: ['查看', '新增', '修改', '试跑', '执行'],
  },
  {
    code: 'patient:list',
    name: '患者列表',
    module: 'patient',
    actions: ['查看', '修改'],
  },
  {
    code: 'patient:detail',
    name: '患者详情',
    module: 'patient',
    actions: ['查看'],
  },
  {
    code: 'patient:register',
    name: '患者登记',
    module: 'patient',
    actions: ['查看', '登记'],
  },
  {
    code: 'bed:overview',
    name: '床位全景',
    module: 'bed',
    actions: ['查看'],
  },
  {
    code: 'bed:device',
    name: '床旁设备',
    module: 'bed',
    actions: ['查看'],
  },
  {
    code: 'system:user',
    name: '用户管理',
    module: 'system',
    actions: ['查看', '新增', '修改', '删除', '重置密码'],
  },
  {
    code: 'system:role',
    name: '角色权限',
    module: 'system',
    actions: ['查看'],
  },
  {
    code: 'system:video',
    name: '视频管理',
    module: 'system',
    actions: ['查看', '上传', '编辑', '删除'],
  },
  {
    code: 'system:audit',
    name: '操作审计日志',
    module: 'system',
    actions: ['查看'],
  },
]

const READONLY = [
  'warning:overview',
  'warning:ledger',
  'warning:department',
  'warning:focus',
  'quality:statistics',
  'quality:standard',
  'patient:list',
  'patient:detail',
  'bed:overview',
  'bed:device',
]

/** 角色权限种子数据 · GET /api/v1/roles/{id}/permissions */
const ROLES: RolePermissionRow[] = [
  {
    id: 1,
    code: 'ADMIN',
    name: '系统管理员',
    description: '拥有全部系统功能与配置权限',
    permissions: PERMISSION_ITEMS.map((item) => item.code),
    userCount: 2,
    version: 1,
    updatedAt: '2026/10/28 09:12',
  },
  {
    id: 2,
    code: 'MEDICAL_ADMIN',
    name: '医务管理员',
    description: '负责急救调度、预警处置与医疗质量监督',
    permissions: [
      'dispatch:event',
      'dispatch:realtime',
      'dispatch:transfer',
      'warning:overview',
      'warning:ledger',
      'warning:department',
      'warning:focus',
      'quality:board',
      'quality:statistics',
      'quality:standard',
      'quality:rule',
      'patient:list',
      'patient:detail',
      'patient:register',
      'bed:overview',
      'bed:device',
    ],
    userCount: 4,
    version: 3,
    updatedAt: '2026/10/26 15:40',
  },
  {
    id: 3,
    code: 'QC',
    name: '质控员',
    description: '负责质控标准、规则维护与整改跟进',
    permissions: [
      'warning:overview',
      'quality:board',
      'quality:statistics',
      'quality:standard',
      'quality:rule',
      'patient:list',
      'patient:detail',
    ],
    userCount: 6,
    version: 2,
    updatedAt: '2026/10/27 10:05',
  },
  {
    id: 4,
    code: 'DISPATCHER',
    name: '调度员',
    description: '负责急救事件调度、实时出警与转诊协同',
    permissions: [
      'dispatch:event',
      'dispatch:realtime',
      'dispatch:transfer',
      'warning:overview',
      'warning:ledger',
      'warning:focus',
      'patient:list',
      'patient:detail',
      'patient:register',
      'bed:overview',
    ],
    userCount: 8,
    version: 5,
    updatedAt: '2026/10/25 17:22',
  },
  {
    id: 5,
    code: 'DOCTOR',
    name: '医生',
    description: '查看预警与患者信息，参与重点关注与床旁处置',
    permissions: [
      'warning:overview',
      'warning:ledger',
      'warning:department',
      'warning:focus',
      'quality:board',
      'patient:list',
      'patient:detail',
      'bed:overview',
      'bed:device',
    ],
    userCount: 46,
    version: 4,
    updatedAt: '2026/10/28 08:30',
  },
  {
    id: 6,
    code: 'NURSE',
    name: '护士',
    description: '关注重点患者与床旁设备，处置预警提醒',
    permissions: [
      'warning:overview',
      'warning:ledger',
      'warning:department',
      'warning:focus',
      'quality:board',
      'patient:list',
      'patient:detail',
      'bed:overview',
      'bed:device',
    ],
    userCount: 38,
    version: 4,
    updatedAt: '2026/10/28 08:32',
  },
  {
    id: 7,
    code: 'VIEWER',
    name: '只读访客',
    description: '仅可查看预警、质控与床位等基础数据',
    permissions: READONLY,
    userCount: 12,
    version: 1,
    updatedAt: '2026/10/20 14:08',
  },
]

/** 权限点字典 · GET /api/v1/roles/permissions */
export async function mockPermissionOptions(): Promise<PermissionItem[]> {
  await mockDelay(120)
  return PERMISSION_ITEMS.map((item) => ({ ...item, actions: [...item.actions] }))
}

/** 新增角色 · POST /api/v1/roles（code 全局唯一，创建后不可修改，默认无权限无用户） */
export async function mockCreateRole(payload: RoleCreatePayload): Promise<RolePermissionRow> {
  await mockDelay(220)
  const code = payload.code.trim().toUpperCase()
  if (!/^[A-Z][A-Z0-9_]{1,31}$/.test(code)) {
    throw new Error('角色编码需为大写字母开头，可含数字与下划线，2-32 位。')
  }
  if (ROLES.some((role) => role.code === code)) {
    throw Object.assign(new Error('该角色编码已存在，请更换后重试。'), { status: 409 })
  }
  const created: RolePermissionRow = {
    id: Math.max(...ROLES.map((role) => role.id)) + 1,
    code,
    name: payload.name.trim(),
    description: payload.description?.trim() ?? '',
    permissions: [],
    userCount: 0,
    version: 1,
    updatedAt: formatDate(new Date(), 'YYYY/MM/DD HH:mm'),
  }
  ROLES.push(created)
  return { ...created }
}

/** 编辑角色 · PUT /api/v1/roles/{id}（仅名称/职责，version 乐观锁，冲突返回 409） */
export async function mockUpdateRole(
  id: number,
  payload: RoleUpdatePayload,
): Promise<RolePermissionRow> {
  await mockDelay(220)
  const role = ROLES.find((item) => item.id === id)
  if (!role) {
    throw new Error('该角色已被删除或不存在')
  }
  if (role.version !== payload.version) {
    throw Object.assign(new Error('角色已被他人修改，请刷新后重试'), { status: 409 })
  }
  role.name = payload.name.trim()
  role.description = payload.description?.trim() ?? ''
  role.version += 1
  role.updatedAt = formatDate(new Date(), 'YYYY/MM/DD HH:mm')
  return { ...role, permissions: [...role.permissions] }
}

/** 角色权限列表 · GET /api/v1/roles */
export async function mockRolePermissionList(): Promise<RolePermissionRow[]> {
  await mockDelay(180)
  return ROLES.map((role) => ({ ...role, permissions: [...role.permissions] }))
}

/** 角色权限详情 · GET /api/v1/roles/{id}/permissions */
export async function mockRolePermissionDetail(id: number): Promise<RolePermissionDetail> {
  await mockDelay(160)
  const role = ROLES.find((item) => item.id === id)
  if (!role) {
    throw new Error('角色不存在')
  }
  return {
    role: { ...role, permissions: [...role.permissions] },
    allPermissions: PERMISSION_ITEMS.map((item) => ({ ...item, actions: [...item.actions] })),
  }
}

/** 保存角色权限 · PUT /api/v1/roles/{id}/permissions（全量覆盖，version 不符返回 409）。 */
export async function mockSaveRolePermissions(
  id: number,
  payload: RolePermissionSavePayload,
): Promise<RolePermissionRow> {
  await mockDelay(220)
  const role = ROLES.find((item) => item.id === id)
  if (!role) {
    throw new Error('角色不存在')
  }
  if (role.version !== payload.version) {
    throw Object.assign(new Error('权限已被他人修改，请刷新后重试'), { status: 409 })
  }
  role.permissions = [...new Set(payload.permissionCodes)]
  role.version += 1
  role.updatedAt = formatDate(new Date(), 'YYYY/MM/DD HH:mm')
  return { ...role, permissions: [...role.permissions] }
}

/** 按角色编码查找角色 id，供其他模块引用 */
/** 按角色编码查找角色 id，供其他模块引用 */
export function getRoleIdByCode(code: RoleCode): number | null {
  return ROLES.find((role) => role.code === code)?.id ?? null
}
