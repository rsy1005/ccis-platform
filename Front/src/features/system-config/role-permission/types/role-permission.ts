/** 角色编码，与用户管理中的角色字典保持一致 */
export type RoleCode =
  'ADMIN' | 'MEDICAL_ADMIN' | 'QC' | 'DISPATCHER' | 'DOCTOR' | 'NURSE' | 'VIEWER'

/** 权限点所属模块 */
export type PermissionModule = 'dispatch' | 'warning' | 'quality' | 'patient' | 'bed' | 'system'

/** 单个权限点 */
export interface PermissionItem {
  /** 权限编码 */
  code: string
  /** 权限名称 */
  name: string
  /** 所属模块 */
  module: PermissionModule
  /** 模块下的操作 */
  actions: string[]
}

/** 角色权限行 */
export interface RolePermissionRow {
  id: number
  /** 角色编码 */
  code: RoleCode
  /** 角色名称 */
  name: string
  /** 角色描述 */
  description: string
  /** 该角色拥有的权限点编码 */
  permissions: string[]
  /** 用户数 */
  userCount: number
  updatedAt: string
}

/** 角色权限详情 */
export interface RolePermissionDetail {
  role: RolePermissionRow
  /** 全部可分配权限点 */
  allPermissions: PermissionItem[]
}

/** 角色权限查询 */
export interface RolePermissionQuery {
  keyword: string
  module?: PermissionModule | ''
}
