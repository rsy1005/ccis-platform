import type {
  ExpertCreatePayload,
  ExpertLogQuery,
  ExpertLogRow,
  ExpertQuery,
  ExpertRow,
  ExpertStatus,
  ExpertUpdatePayload,
} from '@/features/system-config/expert-management/types/expert-management'
import type { PageData, PageQuery } from '@/shared/types/page-result'
import {
  mockCreateExpert,
  mockDeleteExpert,
  mockExpertDetail,
  mockExpertList,
  mockExpertLogs,
  mockResetExpertPassword,
  mockToggleExpertAccountEnabled,
  mockToggleExpertStatus,
  mockToggleExpertWorkStatus,
  mockUpdateExpert,
} from '@/mocks/expert-management-mock'
import { isMockEnabled } from '@/utils/env'
import { httpDelete, httpGet, httpPost, httpPut } from '@/utils/request'

export type {
  ExpertCreatePayload,
  ExpertLogQuery,
  ExpertLogRow,
  ExpertQuery,
  ExpertRow,
  ExpertStatus,
  ExpertUpdatePayload,
}

/** 专家列表查询参数（status=0 为「停用」，必须与「全部」区分）。 */
function buildListParams(params: ExpertQuery & PageQuery) {
  return {
    pageNum: params.pageNum,
    pageSize: params.pageSize,
    ...(params.keyword?.trim() ? { keyword: params.keyword.trim() } : {}),
    ...(params.dept?.trim() ? { dept: params.dept.trim() } : {}),
    ...(params.title ? { title: params.title } : {}),
    ...(params.status === 0 || params.status === 1 ? { status: params.status } : {}),
  }
}

/** 专家列表 · GET /v1/experts。 */
export function fetchExpertList(params: ExpertQuery & PageQuery): Promise<PageData<ExpertRow>> {
  if (!isMockEnabled()) {
    return httpGet<PageData<ExpertRow>>('/v1/experts', { params: buildListParams(params) })
  }
  return mockExpertList(params)
}

/** 专家详情（含关联账号摘要）· GET /v1/experts/{id}。 */
export function fetchExpertDetail(id: number): Promise<ExpertRow> {
  if (!isMockEnabled()) {
    return httpGet<ExpertRow>(`/v1/experts/${id}`)
  }
  return mockExpertDetail(id)
}

/** 新增专家并同步开通登录账号 · POST /v1/experts。 */
export function createExpert(payload: ExpertCreatePayload): Promise<ExpertRow> {
  if (!isMockEnabled()) {
    return httpPost<ExpertRow>('/v1/experts', payload)
  }
  return mockCreateExpert(payload)
}

/** 编辑专家基础信息 · PUT /v1/experts/{id}。 */
export function updateExpert(id: number, payload: ExpertUpdatePayload): Promise<ExpertRow> {
  if (!isMockEnabled()) {
    return httpPut<ExpertRow>(`/v1/experts/${id}`, payload)
  }
  return mockUpdateExpert(id, payload)
}

/** 删除专家并同步删除关联账号 · DELETE /v1/experts/{id}。 */
export function deleteExpert(id: number): Promise<void> {
  if (!isMockEnabled()) {
    return httpDelete<void>(`/v1/experts/${id}`)
  }
  return mockDeleteExpert(id)
}

/** 停用 / 恢复专家，关联账号同步禁用 / 启用 · PUT /v1/experts/{id}/status。 */
export function toggleExpertStatus(id: number, status: ExpertStatus): Promise<ExpertRow> {
  if (!isMockEnabled()) {
    return httpPut<ExpertRow>(`/v1/experts/${id}/status`, { status })
  }
  return mockToggleExpertStatus(id, status)
}

/** 手动切换工作状态：空闲 ↔ 繁忙（无 Body，服务端取反）· PUT /v1/experts/{id}/work-status。 */
export function toggleExpertWorkStatus(id: number): Promise<ExpertRow> {
  if (!isMockEnabled()) {
    return httpPut<ExpertRow>(`/v1/experts/${id}/work-status`)
  }
  return mockToggleExpertWorkStatus(id)
}

/** 重置账号密码（服务端加密存储、不回显明文）· PUT /v1/experts/{id}/password。 */
export function resetExpertPassword(id: number, password: string): Promise<void> {
  if (!isMockEnabled()) {
    return httpPut<void>(`/v1/experts/${id}/password`, { password })
  }
  return mockResetExpertPassword(id, password)
}

/** 启用 / 禁用登录账号 · PUT /v1/experts/{id}/account/status。 */
export function toggleExpertAccountEnabled(id: number, enabled: boolean): Promise<ExpertRow> {
  if (!isMockEnabled()) {
    return httpPut<ExpertRow>(`/v1/experts/${id}/account/status`, { enabled })
  }
  return mockToggleExpertAccountEnabled(id, enabled)
}

/** 操作日志查询 · GET /v1/experts/operation-logs。 */
export function fetchExpertLogs(params: ExpertLogQuery & PageQuery): Promise<PageData<ExpertLogRow>> {
  if (!isMockEnabled()) {
    return httpGet<PageData<ExpertLogRow>>('/v1/experts/operation-logs', {
      params: {
        pageNum: params.pageNum,
        pageSize: params.pageSize,
        ...(params.keyword?.trim() ? { keyword: params.keyword.trim() } : {}),
      },
    })
  }
  return mockExpertLogs(params)
}
