import type {
  CenterKey,
  CenterPanel,
  OrgMeta,
  ReceiveConsultationRow,
} from '@/features/county-critical-care/five-centers/types/five-centers'
import {
  mockAcceptConsultation,
  mockCenterPanel,
  mockCompleteConsultation,
  mockReceiveConsultations,
} from '@/mocks/five-centers-mock'

export type { CenterKey, CenterPanel, OrgMeta, ReceiveConsultationRow }

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function fetchCenterPanel(center: CenterKey, orgKey?: string) {
  return mockCenterPanel(center, orgKey)
}

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function fetchReceiveConsultations(center: CenterKey, orgKey?: string) {
  return mockReceiveConsultations(center, orgKey)
}

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function acceptReceiveConsultation(payload: { id: number }) {
  return mockAcceptConsultation(payload.id)
}

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function completeReceiveConsultation(payload: { id: number; note: string }) {
  return mockCompleteConsultation(payload)
}
