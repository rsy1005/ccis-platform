import { mockPatientDetail } from '@/mocks/patient-detail-mock'
import { isMockEnabled } from '@/utils/env'
import { httpGet } from '@/utils/request'

/** 给药途径 · 接口文档 4.4.14 */
export type MedicationRoute = 'ORAL' | 'IV' | 'IM' | 'TOPICAL' | 'INHALATION' | 'OTHER'

/** 用药执行状态 · 接口文档 4.4.14 */
export type MedicationExecStatus = 'PENDING' | 'EXECUTED' | 'STOPPED'

/** 用药记录查询参数 · 接口文档 4.4.14 */
export interface MedicationRecordQuery {
  startDate?: string
  endDate?: string
  keyword?: string
  route?: MedicationRoute
  execStatus?: MedicationExecStatus
  pageNum?: number
  pageSize?: number
}

/** 用药记录 · 接口文档 4.4.14 */
export interface MedicationRecordItem {
  id: string
  recordNo: string
  patientId: string
  eventId: string | null
  drugCode: string
  drugName: string
  dosage: number
  unit: string
  route: MedicationRoute
  frequency: string
  executedAt: string
  executorName: string
  execStatus: MedicationExecStatus
  sourceSystem: string
  syncedAt: string
}

/** 用药记录查询响应 · 接口文档 4.4.14 */
export interface MedicationRecordPage {
  pageNum: number
  pageSize: number
  total: number
  list: MedicationRecordItem[]
}

/** mock 中的中文给药途径 → 接口枚举 */
const ROUTE_BY_TEXT: Record<string, MedicationRoute> = {
  口服: 'ORAL',
  静脉: 'IV',
  静脉泵入: 'IV',
  肌注: 'IM',
  外用: 'TOPICAL',
  吸入: 'INHALATION',
}

function splitDosage(value: string): { dosage: number; unit: string } {
  const dosage = Number.parseFloat(value)
  return {
    dosage: Number.isFinite(dosage) ? dosage : 0,
    unit: value.replace(/^[\d.]+/, '').trim(),
  }
}

/** 用药记录查询 · GET /v1/patients/{patientId}/medication-records；mock 开启时返回本地演示数据。 */
export async function fetchMedicationRecords(
  patientId: number,
  query: MedicationRecordQuery = {},
): Promise<MedicationRecordPage> {
  if (!isMockEnabled()) {
    return httpGet<MedicationRecordPage>(`/v1/patients/${patientId}/medication-records`, {
      params: query,
      silent: true,
    })
  }

  const detail = await mockPatientDetail(patientId)
  const all: MedicationRecordItem[] = detail.medicationRecords
    .map((row) => ({
      id: String(row.id),
      recordNo: `MED${row.id}`,
      patientId: String(patientId),
      eventId: null,
      drugCode: '',
      drugName: row.drugName,
      ...splitDosage(row.dosage),
      route: ROUTE_BY_TEXT[row.route] ?? 'OTHER',
      frequency: row.frequency,
      executedAt: row.administeredAt,
      executorName: row.nurseName,
      execStatus: 'EXECUTED' as const,
      sourceSystem: 'EMR',
      syncedAt: row.administeredAt,
    }))
    .sort((a, b) => b.executedAt.localeCompare(a.executedAt))
  const filtered = all
    .filter((row) => !query.route || row.route === query.route)
    .filter((row) => !query.execStatus || row.execStatus === query.execStatus)
    .filter((row) => !query.keyword || row.drugName.includes(query.keyword))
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
