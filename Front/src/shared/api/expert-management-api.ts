import type {
  ExpertCreatePayload,
  ExpertLogQuery,
  ExpertLogRow,
  ExpertQuery,
  ExpertRow,
  ExpertStatus,
  ExpertUpdatePayload,
} from '@/features/system-config/expert-management/types/expert-management'
import type { PageQuery } from '@/shared/types/page-result'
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

export type {
  ExpertCreatePayload,
  ExpertLogQuery,
  ExpertLogRow,
  ExpertQuery,
  ExpertRow,
  ExpertStatus,
  ExpertUpdatePayload,
}

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function fetchExpertList(params: ExpertQuery & PageQuery) {
  return mockExpertList(params)
}

/** 专家详情（含关联账号摘要）。 */
export function fetchExpertDetail(id: number) {
  return mockExpertDetail(id)
}

/** 新增专家并同步开通登录账号。 */
export function createExpert(payload: ExpertCreatePayload) {
  return mockCreateExpert(payload)
}

/** 编辑专家基础信息。 */
export function updateExpert(id: number, payload: ExpertUpdatePayload) {
  return mockUpdateExpert(id, payload)
}

/** 删除专家并同步删除关联账号。 */
export function deleteExpert(id: number) {
  return mockDeleteExpert(id)
}

/** 停用 / 恢复专家，关联账号同步禁用 / 启用。 */
export function toggleExpertStatus(id: number, status: ExpertStatus) {
  return mockToggleExpertStatus(id, status)
}

/** 手动切换工作状态：空闲 ↔ 繁忙。 */
export function toggleExpertWorkStatus(id: number) {
  return mockToggleExpertWorkStatus(id)
}

/** 重置账号密码（mock 层加密存储）。 */
export function resetExpertPassword(id: number, password: string) {
  return mockResetExpertPassword(id, password)
}

/** 启用 / 禁用登录账号。 */
export function toggleExpertAccountEnabled(id: number, enabled: boolean) {
  return mockToggleExpertAccountEnabled(id, enabled)
}

/** 操作日志查询（信息修改 / 账号变更 / 状态调整）。 */
export function fetchExpertLogs(params: ExpertLogQuery & PageQuery) {
  return mockExpertLogs(params)
}
