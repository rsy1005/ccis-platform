export type FocusPatientStatus = 'admitted' | 'consulting'

export type FocusPatientGender = 'male' | 'female'

/** 危机等级（演示字段，与患者列表一致）：1=Ⅰ级 危重 / 2=Ⅱ级 重度 / 3=Ⅲ级 中度 / 4=Ⅳ级 轻度 */
export type FocusCrisisLevel = 1 | 2 | 3 | 4

export interface FocusPatientRow {
  id: number
  /** 患者档案路由 id，用于跳转患者详情 */
  patientId: number
  name: string
  code: string
  organization: string
  department: string
  age: number
  gender: FocusPatientGender
  complaint: string
  source: string
  warning: string
  status: FocusPatientStatus
  focus: boolean
  /** 危机等级，可为空（未评估）；展示复用 shared/ui/CrisisStatusTag */
  crisisLevel?: FocusCrisisLevel | null
}

export interface FocusPatientFilters {
  keyword: string
  status: FocusPatientStatus | ''
  onlyFocus: boolean
}

/** 重点关注患者查询：筛选与分页统一由服务端处理 */
export interface FocusPatientQuery extends FocusPatientFilters {
  pageNum: number
  pageSize: number
}

export interface FocusPatientPageData {
  list: FocusPatientRow[]
  total: number
}
