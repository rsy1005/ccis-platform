import type { FocusPatientGender, FocusPatientStatus } from '../types/focus-patients'

/** 重点关注患者状态文案 */
export const FOCUS_PATIENT_STATUS_LABELS: Record<FocusPatientStatus, string> = {
  admitted: '已入院',
  consulting: '会诊中',
}

/** 重点关注患者性别文案 */
export const FOCUS_PATIENT_GENDER_LABELS: Record<FocusPatientGender, string> = {
  male: '男',
  female: '女',
}
