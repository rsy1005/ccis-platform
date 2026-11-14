import axios from 'axios'
import { ElMessage } from 'element-plus'
import { applySession, clearSession } from '@/app/session'
import {
  BED_STATUS,
  BED_TYPE,
  CLINICAL_RECORD_TYPE,
  CLINICAL_REVIEW_STATUS,
  DEVICE_RETURN_STATE,
  DEVICE_STATUS,
  dictToOptions,
  EMERGENCY_LEVEL,
  EXEC_STATUS,
  HANDOVER_CLINICAL_TAG,
  HANDOVER_EVENT_TYPE,
  HANDOVER_SHEET_STATUS,
  HANDOVER_SHIFT,
  HANDOVER_UNIT,
  HOSPITAL_LIST,
  ICU_BED_STATUS,
  INSTITUTION_TYPE,
  MEDICATION_ROUTE,
  NURSING_LEVEL,
  ORDER_STATUS,
  PATIENT_SEVERITY,
  RECEIVE_CONSULT_STATUS,
  TRANSFER_DIRECTION,
  TRANSFER_STATUS,
  USER_STATUS,
} from '@/constants/dict'
import { fetchSessionApi } from '@/shared/api/auth-api'
import { useDictStore } from '@/stores/dict-store'
import { useUserStore } from '@/stores/user-store'

export function setupDictionaries() {
  const dictStore = useDictStore()
  dictStore.setLocal('user_status', dictToOptions(USER_STATUS))
  dictStore.setLocal('order_status', dictToOptions(ORDER_STATUS))
  dictStore.setLocal('transfer_status', dictToOptions(TRANSFER_STATUS))
  dictStore.setLocal('transfer_direction', dictToOptions(TRANSFER_DIRECTION))
  dictStore.setLocal('receive_consult_status', dictToOptions(RECEIVE_CONSULT_STATUS))
  dictStore.setLocal('emergency_level', dictToOptions(EMERGENCY_LEVEL))
  dictStore.setLocal('hospital', dictToOptions(HOSPITAL_LIST))
  dictStore.setLocal('icu_bed_status', dictToOptions(ICU_BED_STATUS))
  dictStore.setLocal('bed_status', dictToOptions(BED_STATUS))
  dictStore.setLocal('bed_type', dictToOptions(BED_TYPE))
  dictStore.setLocal('institution_type', dictToOptions(INSTITUTION_TYPE))
  dictStore.setLocal('device_status', dictToOptions(DEVICE_STATUS))
  dictStore.setLocal('device_return_state', dictToOptions(DEVICE_RETURN_STATE))
  dictStore.setLocal('handover_unit', dictToOptions(HANDOVER_UNIT))
  dictStore.setLocal('handover_shift', dictToOptions(HANDOVER_SHIFT))
  dictStore.setLocal('handover_sheet_status', dictToOptions(HANDOVER_SHEET_STATUS))
  dictStore.setLocal('patient_severity', dictToOptions(PATIENT_SEVERITY))
  dictStore.setLocal('handover_event_type', dictToOptions(HANDOVER_EVENT_TYPE))
  dictStore.setLocal('handover_clinical_tag', dictToOptions(HANDOVER_CLINICAL_TAG))
  dictStore.setLocal('clinical_record_type', dictToOptions(CLINICAL_RECORD_TYPE))
  dictStore.setLocal('clinical_review_status', dictToOptions(CLINICAL_REVIEW_STATUS))
  dictStore.setLocal('exec_status', dictToOptions(EXEC_STATUS))
  dictStore.setLocal('medication_route', dictToOptions(MEDICATION_ROUTE))
  dictStore.setLocal('nursing_level', dictToOptions(NURSING_LEVEL))
}

export async function restoreSession() {
  const userStore = useUserStore()
  if (!userStore.token) {
    return
  }
  // 本地已有登录摘要（登录时写入或上次刷新读回）：直接用，不再请求。
  // 后端没有 /auth/me，多问一次只会把身份覆盖成 mock 的「演示用户」。
  if (userStore.profile) {
    return
  }
  try {
    const session = await fetchSessionApi()
    if (session === null) {
      return
    }
    applySession(session)
  } catch (error) {
    handleRestoreError(error)
  }
}

function handleRestoreError(error: unknown) {
  if (!axios.isAxiosError(error)) {
    clearSession()
    ElMessage.error('系统异常，请联系管理员。')
    console.error('[session] 恢复登录态失败', error)
    return
  }

  const status = error.response?.status
  if (status === 401 || status === 403) {
    clearSession()
    return
  }
  if (status === 429) {
    ElMessage.warning('请求过于频繁，请稍后重试。')
    return
  }
  if (!error.response) {
    ElMessage.error('网络异常，请稍后重试。')
    console.error('[session] 恢复登录态失败', error)
    return
  }
  if (status && status >= 500) {
    ElMessage.error('系统异常，请联系管理员。')
    console.error('[session] 恢复登录态失败', error)
    return
  }
  ElMessage.error('当前状态下无法执行此操作。')
}
