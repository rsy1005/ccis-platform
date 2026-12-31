import type {
  FocusCrisisLevel,
  FocusPatientPageData,
  FocusPatientQuery,
  FocusPatientRow,
} from '@/features/hospital-warning/focus-patients/types/focus-patients'
import {
  mockDowngradeFocusPatient,
  mockFocusPatients,
} from '@/mocks/focus-patients-mock'
import { isMockEnabled } from '@/utils/env'
import { httpGet } from '@/utils/request'

export type { FocusPatientQuery, FocusPatientRow }

/** GET /v1/warnings/focus-patients 行（后端契约，字段以《院内预警模块接口文档》为准） */
interface FocusPatientDto {
  patientId: string
  patientNo: string | null
  name: string
  gender: string | null
  age: number | null
  orgName: string | null
  deptName: string | null
  bedNo: string | null
  complaint: string | null
  source: string | null
  warningName: string | null
  severity: string | null
  status: string | null
  lastTriggeredAt: string | null
  focus: boolean
}

/** 严重程度 → 危机等级（后端 3 档 ↔ 页面 1~4 级；未评估为 null） */
const SEVERITY_TO_CRISIS: Record<string, FocusCrisisLevel> = {
  CRITICAL: 1,
  MAJOR: 2,
  MINOR: 3,
}

function toRow(dto: FocusPatientDto): FocusPatientRow {
  return {
    id: Number(dto.patientId),
    patientId: Number(dto.patientId),
    name: dto.name,
    code: dto.patientNo ?? '',
    organization: dto.orgName ?? '—',
    department: dto.deptName ?? '—',
    age: dto.age ?? 0,
    gender: dto.gender === 'FEMALE' ? 'female' : 'male',
    complaint: dto.complaint ?? '—',
    source: dto.source ?? '—',
    warning: dto.warningName ?? '—',
    // 后端未提供会诊中/已入院业务状态，统一按在院展示
    status: 'admitted',
    focus: dto.focus,
    crisisLevel: dto.severity !== null ? (SEVERITY_TO_CRISIS[dto.severity] ?? null) : null,
  }
}

/** 重点关注患者列表 · GET /v1/warnings/focus-patients（筛选与分页由服务端处理） */
export function fetchFocusPatients(query: FocusPatientQuery): Promise<FocusPatientPageData> {
  if (!isMockEnabled()) {
    const params: Record<string, number | string | boolean> = {
      pageNum: query.pageNum,
      pageSize: query.pageSize,
    }
    const keyword = query.keyword.trim()
    if (keyword) {
      params.keyword = keyword
    }
    if (query.onlyFocus) {
      params.onlyFocus = true
    }
    // query.status（会诊中/已入院）后端暂无对应维度，不下发
    return httpGet<{ total: number; list: FocusPatientDto[] }>('/v1/warnings/focus-patients', {
      params,
    }).then((data) => ({
      list: (data.list ?? []).map(toRow),
      total: data.total ?? 0,
    }))
  }
  return mockFocusPatients(query)
}

/**
 * 降级（移出重点关注）：后端暂无对应动作接口，真实模式下直接报错，
 * 不伪造成功提示（待后端支持后补 POST 动作）。
 */
export function downgradeFocusPatient(id: number): Promise<void> {
  if (!isMockEnabled()) {
    return Promise.reject(new Error('后端暂未支持重点关注降级，待后端支持'))
  }
  return mockDowngradeFocusPatient(id)
}
