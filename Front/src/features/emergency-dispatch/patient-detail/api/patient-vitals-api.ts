import type {
  PatientVitalSigns,
  VitalSignsPoint,
} from '@/features/emergency-dispatch/patient-detail/types/patient-detail'
import { mockVitalSignsSeries } from '@/mocks/patient-detail-mock'
import { isMockEnabled } from '@/utils/env'
import { httpGet } from '@/utils/request'

/** 体征时序查询参数 · 接口文档 4.4.8 */
export interface VitalSeriesQuery {
  vitalType?: string
  recordId?: string
  startTime?: string
  endTime?: string
  interval?: string
  maxPoints?: number
  pageNum?: number
  pageSize?: number
}

/** 体征时序采样点 · 接口文档 4.4.8 */
export interface VitalSeriesRecord {
  id: string
  measuredAt: string
  hr?: number
  rr?: number
  spo2?: number
  temp?: number
  sbp?: number
  dbp?: number
  consciousness?: string
  oxygenTherapy?: boolean
  source?: string
}

/** 体征时序查询响应 · 接口文档 4.4.8 */
export interface VitalSeriesPage {
  pageNum: number
  pageSize: number
  total: number
  interval?: string
  maxPoints?: number
  list: VitalSeriesRecord[]
}

function byMeasuredAtAsc(a: VitalSeriesRecord, b: VitalSeriesRecord) {
  return new Date(a.measuredAt).getTime() - new Date(b.measuredAt).getTime()
}

/** 体征时序查询 · GET /v1/patients/{patientId}/vitals；mock 开启时返回本地演示数据。 */
export async function fetchPatientVitals(
  patientId: number,
  query: VitalSeriesQuery = {},
): Promise<VitalSeriesPage> {
  if (!isMockEnabled()) {
    return httpGet<VitalSeriesPage>(`/v1/patients/${patientId}/vitals`, {
      params: query,
      silent: true,
    })
  }

  const points = await mockVitalSignsSeries(patientId)
  const list: VitalSeriesRecord[] = points.map((point, index) => ({
    id: String(index + 1),
    measuredAt: point.measuredAt,
    hr: point.heartRate,
    rr: point.respiratoryRate,
    spo2: point.oxygenSaturation,
    temp: point.temperature,
    sbp: point.systolicPressure,
    dbp: point.diastolicPressure,
    source: 'DEVICE',
  }))
  const pageNum = query.pageNum ?? 1
  const pageSize = query.pageSize ?? 200
  const start = (pageNum - 1) * pageSize
  return {
    pageNum,
    pageSize,
    total: list.length,
    interval: query.interval,
    maxPoints: query.maxPoints,
    list: list.slice(start, start + pageSize),
  }
}

/** 按测量时间升序映射为页面体征时序点。 */
export function toVitalSignsPoints(page: VitalSeriesPage): VitalSignsPoint[] {
  return [...page.list].sort(byMeasuredAtAsc).map((item) => ({
    measuredAt: item.measuredAt,
    temperature: item.temp,
    heartRate: item.hr,
    respiratoryRate: item.rr,
    systolicPressure: item.sbp,
    diastolicPressure: item.dbp,
    oxygenSaturation: item.spo2,
  }))
}

/** 取最近一条体征作为生命体征快照。 */
export function toLatestVitalSigns(page: VitalSeriesPage): PatientVitalSigns | null {
  const latest = [...page.list].sort(byMeasuredAtAsc).at(-1)
  if (!latest) {
    return null
  }
  return {
    measuredAt: latest.measuredAt,
    temperature: latest.temp,
    heartRate: latest.hr,
    respiratoryRate: latest.rr,
    systolicPressure: latest.sbp,
    diastolicPressure: latest.dbp,
    oxygenSaturation: latest.spo2,
    source: latest.source,
  }
}
