import { mockPatientDetail } from '@/mocks/patient-detail-mock'
import { isMockEnabled } from '@/utils/env'
import { httpGet } from '@/utils/request'

/** 病历子记录类型 · 接口文档 4.4.13 */
export type ClinicalRecordType =
  | 'PREHOSPITAL_FORM'
  | 'NURSING'
  | 'POSITION'
  | 'MEDICATION'
  | 'TRANSFUSION'
  | 'EXAM'
  | 'TREATMENT'
  | 'CATHETER'
  | 'ASSIST'
  | 'OTHER'

/** 复核状态 · 接口文档 4.4.13 */
export type ClinicalReviewStatus = 'PENDING' | 'REVIEWED'

/** 病历子记录查询参数 · 接口文档 4.4.13 */
export interface ClinicalRecordQuery {
  recordType?: ClinicalRecordType
  reviewStatus?: ClinicalReviewStatus
  pageNum?: number
  pageSize?: number
}

/** 病历子记录 · 接口文档 4.4.13 */
export interface ClinicalRecord {
  id: string
  recordNo: string
  scope: 'PATIENT'
  recordType: ClinicalRecordType
  patientId: string
  eventId: string | null
  content: string
  operatorName: string
  occurredAt: string
  reviewStatus: ClinicalReviewStatus
  sourceSystem: string
  syncedAt: string
  readOnly: boolean
}

/** 病历子记录查询响应 · 接口文档 4.4.13 */
export interface ClinicalRecordPage {
  pageNum: number
  pageSize: number
  total: number
  list: ClinicalRecord[]
}

/** 病历子记录查询 · GET /v1/patients/{patientId}/clinical-records；mock 开启时返回本地演示数据。 */
export async function fetchClinicalRecords(
  patientId: number,
  query: ClinicalRecordQuery = {},
): Promise<ClinicalRecordPage> {
  if (!isMockEnabled()) {
    // silent：详情页并发的后台补数据请求，失败由对应面板提示，不弹通用网络异常。
    return httpGet<ClinicalRecordPage>(`/v1/patients/${patientId}/clinical-records`, {
      params: query,
      silent: true,
    })
  }

  const detail = await mockPatientDetail(patientId)
  const all: ClinicalRecord[] = detail.caseRecords
    .map((row) => ({
      id: String(row.id),
      recordNo: `CR${row.id}`,
      scope: 'PATIENT' as const,
      recordType: 'OTHER' as const,
      patientId: String(patientId),
      eventId: null,
      content: row.content,
      operatorName: row.doctorName,
      occurredAt: row.recordedAt,
      reviewStatus: 'REVIEWED' as const,
      sourceSystem: 'EMR',
      syncedAt: row.recordedAt,
      readOnly: true,
    }))
    .sort((a, b) => b.occurredAt.localeCompare(a.occurredAt))
  const filtered = all
    .filter((row) => !query.recordType || row.recordType === query.recordType)
    .filter((row) => !query.reviewStatus || row.reviewStatus === query.reviewStatus)
  const pageNum = query.pageNum ?? 1
  const pageSize = query.pageSize ?? 20
  const start = (pageNum - 1) * pageSize
  return {
    pageNum,
    pageSize,
    total: filtered.length,
    list: filtered.slice(start, start + pageSize),
  }
}
