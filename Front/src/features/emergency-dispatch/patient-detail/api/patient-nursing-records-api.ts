import { mockPatientDetail } from '@/mocks/patient-detail-mock'
import { isMockEnabled } from '@/utils/env'
import { httpGet } from '@/utils/request'

/** 护理级别 · 接口文档 4.4.15 */
export type NursingLevel = 'I' | 'II' | 'III' | 'SPECIAL'

/** 护理执行状态 · 接口文档 4.4.15 */
export type NursingExecStatus = 'PENDING' | 'EXECUTED' | 'STOPPED'

/** 护理记录查询参数 · 接口文档 4.4.15 */
export interface NursingRecordQuery {
  startDate?: string
  endDate?: string
  keyword?: string
  nursingLevel?: NursingLevel
  execStatus?: NursingExecStatus
  pageNum?: number
  pageSize?: number
}

/** 护理记录 · 接口文档 4.4.15 */
export interface NursingRecordItem {
  id: string
  recordNo: string
  patientId: string
  eventId: string | null
  nursingItem: string
  nursingLevel: NursingLevel
  content: string
  executedAt: string
  executorName: string
  execStatus: NursingExecStatus
  sourceSystem: string
  syncedAt: string
}

/** 护理记录查询响应 · 接口文档 4.4.15 */
export interface NursingRecordPage {
  pageNum: number
  pageSize: number
  total: number
  list: NursingRecordItem[]
}

/** 护理记录查询 · GET /v1/patients/{patientId}/nursing-records；mock 开启时返回本地演示数据。 */
export async function fetchNursingRecords(
  patientId: number,
  query: NursingRecordQuery = {},
): Promise<NursingRecordPage> {
  if (!isMockEnabled()) {
    return httpGet<NursingRecordPage>(`/v1/patients/${patientId}/nursing-records`, {
      params: query,
      silent: true,
    })
  }

  const detail = await mockPatientDetail(patientId)
  const all: NursingRecordItem[] = detail.nursingRecords
    .map((row) => ({
      id: String(row.id),
      recordNo: `NUR${row.id}`,
      patientId: String(patientId),
      eventId: null,
      nursingItem: row.category,
      nursingLevel: 'II' as const,
      content: row.content,
      executedAt: row.recordedAt,
      executorName: row.nurseName,
      execStatus: 'EXECUTED' as const,
      sourceSystem: 'EMR',
      syncedAt: row.recordedAt,
    }))
    .sort((a, b) => b.executedAt.localeCompare(a.executedAt))
  const filtered = all
    .filter((row) => !query.nursingLevel || row.nursingLevel === query.nursingLevel)
    .filter((row) => !query.execStatus || row.execStatus === query.execStatus)
    .filter((row) => !query.keyword || row.nursingItem.includes(query.keyword))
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
