import type {
  PrehospitalRecordDetail,
  PrehospitalRecordPage,
  PrehospitalRecordQuery,
} from '@/features/emergency-dispatch/patient-detail/types/patient-detail'
import { mockPrehospitalRecordDetail, mockPrehospitalRecordPage } from '@/mocks/patient-detail-mock'
import { isMockEnabled } from '@/utils/env'
import { httpGet } from '@/utils/request'

export type { PrehospitalRecordDetail, PrehospitalRecordPage, PrehospitalRecordQuery }

/**
 * 院前病历列表 · GET /v1/prehospital-records。
 * 只查 PREHOSPITAL 范围的病历，患者详情页按 patientId 过滤。
 */
export function fetchPrehospitalRecordPage(
  query: PrehospitalRecordQuery = {},
): Promise<PrehospitalRecordPage> {
  if (!isMockEnabled()) {
    return httpGet<PrehospitalRecordPage>('/v1/prehospital-records', {
      params: query,
      silent: true,
    })
  }
  return mockPrehospitalRecordPage(query)
}

/**
 * 院前病历详情 · GET /v1/prehospital-records/{id}。
 * 病历来自 EMR/HIS 归档，只读；附带四组多选、最新体征与 NEWS 评分。
 */
export function fetchPrehospitalRecordDetail(
  id: string | number,
): Promise<PrehospitalRecordDetail> {
  if (!isMockEnabled()) {
    return httpGet<PrehospitalRecordDetail>(`/v1/prehospital-records/${id}`)
  }
  return mockPrehospitalRecordDetail(id)
}
