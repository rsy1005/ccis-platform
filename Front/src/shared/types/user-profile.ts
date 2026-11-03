export interface UserProfile {
  id: number
  loginName: string
  name: string
  /** 当前登录用户的角色编码，用于页面级角色判断 */
  roleCode?: string
  /** 当前登录用户所属医院 / 科室（用于自动带出登记、会诊等上下文） */
  hospitalName?: string
  departmentName?: string
}
