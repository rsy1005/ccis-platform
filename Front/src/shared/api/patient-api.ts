import type {
  Gender,
  PatientListItem,
  PatientListPage,
  PatientListQuery,
  PatientRow,
  PatientRowPage,
  PatientStage,
  PatientUpdatePayload,
  PatientUpdateResult,
} from '@/features/emergency-dispatch/patient-list/types/patient'
import { mockPatientList, mockUpdatePatient } from '@/mocks/patient-mock'
import { isMockEnabled } from '@/utils/env'
import { httpGet, httpPut } from '@/utils/request'

export type { PatientRow }

const GENDER_BY_CODE: Record<PatientListItem['gender'], Gender> = {
  MALE: 'male',
  FEMALE: 'female',
  UNKNOWN: 'unknown',
}

/** 后端业务状态到页面阶段的映射 */
const STAGE_BY_CODE: Record<string, PatientStage> = {
  PENDING: 'pending',
  PROCESSING: 'treating',
  DONE: 'discharged',
}

/** 页面阶段回映射到后端业务状态，供 mock 模式模拟服务端筛选 */
const STAGE_CODE_BY_PAGE: Record<PatientStage, string> = {
  pending: 'PENDING',
  received: 'PENDING',
  treating: 'PROCESSING',
  consulting: 'PROCESSING',
  referring: 'PROCESSING',
  transporting: 'PROCESSING',
  discharged: 'DONE',
}

function toPatientRow(item: PatientListItem): PatientRow {
  return {
    id: Number(item.id),
    patientNo: item.patientNo || item.tempNo || '',
    name: item.name,
    gender: GENDER_BY_CODE[item.gender] ?? 'unknown',
    age: item.age ?? 0,
    phone: item.phone,
    organizationName: item.orgName ?? '',
    departmentName: '',
    bedNo: null,
    chiefComplaint: '',
    relatedEventNo: null,
    stage: STAGE_BY_CODE[item.stage] ?? 'pending',
    createdAt: '',
    tempNo: item.tempNo,
    patientType: item.patientType,
    identityStatus: item.identityStatus,
    currentRegistration: item.currentRegistration,
  }
}

/** mock 模式按与后端一致的筛选、分页规则返回，保证页面切换后行为一致。 */
async function mockPatientRowPage(
  query: PatientListQuery,
  pageNum: number,
  pageSize: number,
): Promise<PatientRowPage> {
  const rows = (await mockPatientList()).map((row) => ({
    ...row,
    patientType: 'FORMAL' as const,
    identityStatus: 'FORMAL' as const,
    currentRegistration: null,
  }))
  const keyword = query.keyword?.trim()
  const filtered = rows.filter((row) => {
    if (keyword) {
      const hit =
        row.patientNo.includes(keyword) ||
        row.name.includes(keyword) ||
        Boolean(row.tempNo?.includes(keyword))
      if (!hit) {
        return false
      }
    }
    if (query.stage && STAGE_CODE_BY_PAGE[row.stage] !== query.stage) {
      return false
    }
    if (query.identityStatus && row.identityStatus !== query.identityStatus) {
      return false
    }
    return true
  })
  const start = (pageNum - 1) * pageSize
  return {
    pageNum,
    pageSize,
    total: filtered.length,
    list: filtered.slice(start, start + pageSize),
  }
}

/** 患者列表 · GET /v1/patients；mock 关闭时请求真实后端。 */
export async function fetchPatientListPage(query: PatientListQuery = {}): Promise<PatientRowPage> {
  const pageNum = query.pageNum ?? 1
  const pageSize = query.pageSize ?? 20

  if (!isMockEnabled()) {
    const page = await httpGet<PatientListPage>('/v1/patients', {
      params: { ...query, pageNum, pageSize },
    })
    return {
      pageNum: page.pageNum,
      pageSize: page.pageSize,
      total: page.total,
      list: page.list.map(toPatientRow),
    }
  }

  return mockPatientRowPage(query, pageNum, pageSize)
}

/** 患者信息修改 · PUT /v1/patients/{id}；mock 关闭时请求真实后端。 */
export function updatePatient(
  id: number,
  payload: PatientUpdatePayload,
): Promise<PatientUpdateResult> {
  if (!isMockEnabled()) {
    return httpPut<PatientUpdateResult>(`/v1/patients/${id}`, payload)
  }
  return mockUpdatePatient(id, payload)
}

/** 患者详情 · GET /patients/{id} */
export async function fetchPatientById(id: number): Promise<PatientRow | null> {
  const rows = await mockPatientList()
  return rows.find((row) => row.id === id) ?? null
}

/** 按救治事件编号核对患者 · 车辆发起会诊时带入当前患者 */
export async function fetchPatientByEventNo(eventNo: string): Promise<PatientRow | null> {
  if (!eventNo) {
    return null
  }
  const rows = await mockPatientList()
  return rows.find((row) => row.relatedEventNo === eventNo) ?? null
}
