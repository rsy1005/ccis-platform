import type {
  CenterKey,
  CenterPanel,
  CenterPatient,
  OrgMeta,
  ReceiveConsultationRow,
} from '@/features/county-critical-care/five-centers/types/five-centers'
import type { CenterPatientQuery, ReceiveConsultQuery } from '@/mocks/five-centers-mock'
import {
  mockAcceptConsultation,
  mockCenterPanel,
  mockCenterPatients,
  mockCompleteConsultation,
  mockReceiveConsultations,
} from '@/mocks/five-centers-mock'

export type {
  CenterKey,
  CenterPanel,
  CenterPatient,
  CenterPatientQuery,
  OrgMeta,
  ReceiveConsultationRow,
  ReceiveConsultQuery,
}

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function fetchCenterPanel(center: CenterKey, orgKey?: string) {
  return mockCenterPanel(center, orgKey)
}

/** 中心患者列表 · GET /five-centers/{code}/patients · 演练环境使用本地 mock。 */
export function fetchCenterPatients(query: CenterPatientQuery) {
  return mockCenterPatients(query)
}

/** 接收会诊列表 · GET /five-centers/{code}/consultations · 演练环境使用本地 mock。 */
export function fetchReceiveConsultations(query: ReceiveConsultQuery) {
  return mockReceiveConsultations(query)
}

/** 接收会诊 · POST /five-centers/consultations/{id}/accept · 请求体携带 version 乐观锁。 */
export function acceptReceiveConsultation(payload: { id: number; version: number }) {
  return mockAcceptConsultation(payload)
}

/** 完成处理 · POST /five-centers/consultations/{id}/complete · 请求体携带 version 乐观锁。 */
export function completeReceiveConsultation(payload: {
  id: number
  version: number
  note: string
}) {
  return mockCompleteConsultation(payload)
}
