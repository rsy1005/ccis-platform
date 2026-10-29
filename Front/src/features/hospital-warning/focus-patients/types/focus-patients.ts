export type FocusPatientStatus = '已入院' | '会诊中'

export type FocusPatientGender = '男' | '女'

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
