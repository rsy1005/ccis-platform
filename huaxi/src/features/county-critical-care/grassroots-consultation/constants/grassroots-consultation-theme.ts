import type { ConsultationStatus, ConsultationType } from '@/mocks/grassroots-consultation-mock'

/** 基层会诊类型文案 */
export const CONSULTATION_TYPE_LABELS: Record<ConsultationType, string> = {
  remote: '远程会诊',
  bidirectional: '双向转诊会诊',
  onsite: '现场会诊',
  teaching: '教学会诊',
}

/** 会诊状态文案 */
export function consultationStatusText(status: ConsultationStatus) {
  if (status === 'PENDING') {
    return '待接收'
  }
  if (status === 'IN_PROGRESS') {
    return '会诊中'
  }
  if (status === 'ENDED') {
    return '已结束'
  }
  return '已取消'
}

/** 会诊状态标签色（会诊中的行单独用实心标签） */
export function consultationStatusTagType(
  status: ConsultationStatus,
): 'info' | 'warning' | 'success' | 'danger' | undefined {
  if (status === 'PENDING') {
    return 'warning'
  }
  if (status === 'IN_PROGRESS') {
    return undefined
  }
  if (status === 'ENDED') {
    return 'success'
  }
  return 'info'
}

/** 会诊中实心标签的自定义底色 */
export function consultationStatusTagColor(status: ConsultationStatus) {
  if (status === 'IN_PROGRESS') {
    return '#0d9488'
  }
  return undefined
}
