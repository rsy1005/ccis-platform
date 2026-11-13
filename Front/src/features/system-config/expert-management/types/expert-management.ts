export type ExpertStatus = 0 | 1

/** 专家工作状态：繁忙 / 空闲 */
export type ExpertWorkStatus = 'BUSY' | 'FREE'

/** 专家关联账号摘要（与专家一一对应） */
export interface ExpertAccountSummary {
  /** 登录账号 */
  username: string
  /** 账号是否启用 */
  enabled: boolean
  createdAt: string
}

export interface ExpertRow {
  id: number
  name: string
  phone: string
  /** 职称编码，见 constants/expert-title.ts */
  title: string
  dept: string
  /** 所属机构（医院） */
  hospital: string
  /** 擅长方向 */
  specialty: string
  /** 省（省市区级联，选填） */
  province?: string
  /** 市 */
  city?: string
  /** 区 / 县 */
  district?: string
  /** 国籍，默认中国 */
  nationality?: string
  /** 邮箱（选填，填写时校验格式） */
  email?: string
  /** 备注（选填） */
  remark?: string
  /** 在册状态：1=在册 0=停用（停用时关联账号同步禁用） */
  status: ExpertStatus
  /** 工作状态：繁忙 / 空闲 */
  workStatus: ExpertWorkStatus
  /** 关联登录账号，删除专家时同步删除 */
  account: ExpertAccountSummary | null
  createdAt: string
}

export interface ExpertQuery {
  /** 关键词：姓名 / 手机号 / 擅长方向 模糊匹配 */
  keyword: string
  /** 科室模糊匹配 */
  dept: string
  /** 职称精确匹配 */
  title: string
  status: ExpertStatus | '' | null
}

export interface ExpertCreatePayload {
  name: string
  phone: string
  title: string
  dept: string
  hospital: string
  specialty: string
  /** 省（省市区级联，选填） */
  province?: string
  city?: string
  district?: string
  nationality?: string
  email?: string
  remark?: string
  /** 登录账号（与专家一一对应，创建时同步开通） */
  username: string
  /** 初始密码，mock 层加密后存储 */
  password: string
}

export interface ExpertUpdatePayload {
  name: string
  phone: string
  title: string
  dept: string
  hospital: string
  specialty: string
  province?: string
  city?: string
  district?: string
  nationality?: string
  email?: string
  remark?: string
}

/** 操作日志行：信息修改 / 账号变更 / 状态调整均留存 */
export interface ExpertLogRow {
  id: number
  expertId: number
  expertName: string
  /** 操作类型：新增专家 / 编辑信息 / 删除专家 / 重置密码 / 启用账号 / 禁用账号 / 停用专家 / 恢复在册 / 切换工作状态 */
  action: string
  detail: string
  operator: string
  createdAt: string
}

export interface ExpertLogQuery {
  /** 关键词：专家姓名 / 操作类型 / 详情 模糊匹配 */
  keyword: string
}
