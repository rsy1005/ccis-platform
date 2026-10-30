export type FocusPatientStatus = 'admitted' | 'consulting'

export type FocusPatientGender = 'male' | 'female'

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
