import type { ConsultationType } from '@/mocks/grassroots-consultation-mock'

/** 基层会诊类型文案 */
export const CONSULTATION_TYPE_LABELS: Record<ConsultationType, string> = {
  remote: '远程会诊',
  bidirectional: '双向转诊会诊',
  onsite: '现场会诊',
  teaching: '教学会诊',
}
