import type {
  CenterKey,
  CenterPanel,
  CenterPatient,
  OrgMeta,
  ReceiveConsultationRow,
} from '@/features/county-critical-care/five-centers/types/five-centers'
import type {
  DutyShift,
  Gender,
  PatientStage,
} from '@/features/emergency-dispatch/patient-list/types/patient'
import type { CenterPatientQuery, ReceiveConsultQuery } from '@/mocks/five-centers-mock'
import type { PageData } from '@/shared/types/page-result'
import {
  mockAcceptConsultation,
  mockCenterPanel,
  mockCenterPatients,
  mockCompleteConsultation,
  mockReceiveConsultations,
} from '@/mocks/five-centers-mock'
import { isMockEnabled } from '@/utils/env'
import { httpGet, httpPost } from '@/utils/request'

export type {
  CenterKey,
  CenterPanel,
  CenterPatient,
  CenterPatientQuery,
  OrgMeta,
  ReceiveConsultationRow,
  ReceiveConsultQuery,
}

/** 接单/完成处理动作结果（面板仅消费 handlerName） */
export interface ReceiveConsultActionResult {
  handlerName?: string | null
  status?: string
  version?: number
}

/* ---------- 后端 DTO（字段以《急救监控模块接口文档》02 §4.5 为准） ---------- */

/** GET /v1/five-centers/{code}/overview */
interface CenterOverviewDto {
  centerCode: string
  centerName: string
  stats: {
    call120Count: number
    pendingCount: number
    respondedCount: number
    reportConfigured: boolean
  }
  dutyDoctor: { id: string; name: string } | null
  patientCount: number
  receiveConsultationPendingCount: number
  updatedAt: string
}

/** GET /v1/five-centers/{code}/patients 行 */
interface CenterPatientDto {
  patientId: string
  patientNo: string | null
  name: string | null
  gender: string | null
  age: number | null
  chiefComplaint: string | null
  stage: string | null
  bedNo: string | null
  dutyDoctorId: string | null
  dutyDoctorName: string | null
  joinedAt: string | null
}

/** GET /v1/five-centers/{code}/receive-consultations 行 */
interface ReceiveConsultationDto {
  id: string
  consultNo: string
  source: string
  sourceName: string
  patientName: string
  gender: string
  age: number | null
  chiefComplaint: string
  initiatorName: string
  createdAt: string | null
  status: string
  handlerName: string | null
  handledAt: string | null
  note: string | null
  version: number
}

/** POST accept / complete 响应 */
interface ReceiveConsultationActionDto {
  id: string
  consultNo: string
  status: string
  handlerName: string | null
  handledAt: string | null
  note: string | null
  version: number
  updatedAt: string
}

/* ---------- 枚举映射（前端 CenterKey ↔ 后端 center_code 等，唯一出口） ---------- */

const CENTER_CODE_MAP: Record<CenterKey, string> = {
  chestPain: 'CHEST',
  stroke: 'STROKE',
  trauma: 'TRAUMA',
  maternal: 'MATERNAL',
  neonatal: 'NEONATAL',
}

/** 页面分期 → 后端 ctr_patient.stage（PENDING / PROCESSING / DONE） */
const STAGE_TO_BACKEND: Partial<Record<PatientStage, string>> = {
  pending: 'PENDING',
  received: 'PROCESSING',
  treating: 'PROCESSING',
  consulting: 'PROCESSING',
  referring: 'PROCESSING',
  transporting: 'PROCESSING',
  discharged: 'DONE',
}

/** 后端分期 → 页面分期展示词 */
const STAGE_FROM_BACKEND: Record<string, PatientStage> = {
  PENDING: 'pending',
  PROCESSING: 'treating',
  DONE: 'discharged',
}

const GENDER_MAP: Record<string, Gender> = {
  MALE: 'male',
  FEMALE: 'female',
  UNKNOWN: 'unknown',
}

function toGender(value: string | null): Gender {
  return (value !== null && GENDER_MAP[value]) || 'unknown'
}

/** 中心概览 · GET /v1/five-centers/{code}/overview */
export async function fetchCenterPanel(center: CenterKey, orgKey?: string): Promise<CenterPanel> {
  if (!isMockEnabled()) {
    const overview = await httpGet<CenterOverviewDto>(
      `/v1/five-centers/${CENTER_CODE_MAP[center]}/overview`,
    )
    // 值班班次（起止时间/科室/电话）后端未提供，仅回填值班医生
    const duty: DutyShift = {
      startAt: '',
      endAt: '',
      doctors: overview.dutyDoctor
        ? [{ id: Number(overview.dutyDoctor.id), departmentName: '', name: overview.dutyDoctor.name, phone: '' }]
        : [],
    }
    return {
      center,
      stats: {
        callCount: overview.stats.call120Count,
        pendingCount: overview.stats.pendingCount,
        respondedCount: overview.stats.respondedCount,
        reportConfigured: overview.stats.reportConfigured,
      },
      duty,
    }
  }
  return mockCenterPanel(center, orgKey)
}

/** 中心患者列表 · GET /v1/five-centers/{code}/patients（服务端分页 + 筛选） */
export async function fetchCenterPatients(query: CenterPatientQuery): Promise<PageData<CenterPatient>> {
  if (!isMockEnabled()) {
    const params: Record<string, number | string> = {
      pageNum: query.pageNum,
      pageSize: query.pageSize,
    }
    const keyword = (query.keyword ?? '').trim()
    if (keyword) {
      params.keyword = keyword
    }
    // 页面分期词 → 后端枚举；空筛选不下发
    if (query.stage) {
      const stage = STAGE_TO_BACKEND[query.stage]
      if (stage) {
        params.stage = stage
      }
    }
    const data = await httpGet<{ total: number; list: CenterPatientDto[] }>(
      `/v1/five-centers/${CENTER_CODE_MAP[query.centerCode]}/patients`,
      { params },
    )
    return {
      list: (data.list ?? []).map((row) => ({
        id: Number(row.patientId),
        center: query.centerCode,
        patientNo: row.patientNo ?? '',
        name: row.name ?? '未知患者',
        gender: toGender(row.gender),
        age: row.age ?? 0,
        chiefComplaint: row.chiefComplaint ?? '—',
        stage: row.stage !== null ? (STAGE_FROM_BACKEND[row.stage] ?? 'pending') : 'pending',
        bedNo: row.bedNo,
        dutyDoctorName: row.dutyDoctorName ?? '—',
        joinedAt: row.joinedAt ?? '',
      })),
      total: data.total ?? 0,
    }
  }
  return mockCenterPatients(query)
}

/** 接收会诊列表 · GET /v1/five-centers/{code}/receive-consultations（服务端分页 + 筛选） */
export async function fetchReceiveConsultations(query: ReceiveConsultQuery): Promise<PageData<ReceiveConsultationRow>> {
  if (!isMockEnabled()) {
    const params: Record<string, number | string> = {
      pageNum: query.pageNum,
      pageSize: query.pageSize,
    }
    if (query.status) {
      params.status = query.status
    }
    const keyword = (query.keyword ?? '').trim()
    if (keyword) {
      params.keyword = keyword
    }
    const data = await httpGet<{ total: number; list: ReceiveConsultationDto[] }>(
      `/v1/five-centers/${CENTER_CODE_MAP[query.centerCode]}/receive-consultations`,
      { params },
    )
    return {
      list: (data.list ?? []).map((row) => ({
        id: Number(row.id),
        consultNo: row.consultNo,
        center: query.centerCode,
        source: row.source === 'AMBULANCE' ? 'ambulance' : 'grassroots',
        sourceName: row.sourceName,
        patientName: row.patientName,
        gender: toGender(row.gender),
        age: row.age ?? 0,
        chiefComplaint: row.chiefComplaint,
        initiatorName: row.initiatorName,
        createdAt: row.createdAt ?? '',
        status: row.status as ReceiveConsultationRow['status'],
        handlerName: row.handlerName ?? undefined,
        handledAt: row.handledAt ?? undefined,
        note: row.note ?? undefined,
        version: row.version,
      })),
      total: data.total ?? 0,
    }
  }
  return mockReceiveConsultations(query)
}

/** 接收会诊 · POST /v1/five-centers/{code}/receive-consultations/{id}/accept（version 乐观锁） */
export function acceptReceiveConsultation(payload: {
  center: CenterKey
  id: number
  version: number
}): Promise<ReceiveConsultActionResult> {
  if (!isMockEnabled()) {
    return httpPost<ReceiveConsultationActionDto>(
      `/v1/five-centers/${CENTER_CODE_MAP[payload.center]}/receive-consultations/${payload.id}/accept`,
      { version: payload.version },
    )
  }
  return mockAcceptConsultation(payload)
}

/** 完成处理 · POST /v1/five-centers/{code}/receive-consultations/{id}/complete（note 必填 + version 乐观锁） */
export function completeReceiveConsultation(payload: {
  center: CenterKey
  id: number
  version: number
  note: string
}): Promise<ReceiveConsultActionResult> {
  if (!isMockEnabled()) {
    return httpPost<ReceiveConsultationActionDto>(
      `/v1/five-centers/${CENTER_CODE_MAP[payload.center]}/receive-consultations/${payload.id}/complete`,
      { note: payload.note, version: payload.version },
    )
  }
  return mockCompleteConsultation(payload)
}
