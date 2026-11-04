import type {
  CreatedDispatchTask,
  CreateDispatchTaskPayload,
  DispatchTaskDetail,
  PendingDispatchTask,
  PendingDispatchTaskPage,
  PendingDispatchTaskQuery,
} from '@/features/emergency-dispatch/realtime-dispatch/types/realtime-dispatch'
import {
  mockCreateDispatchTask,
  mockFetchDispatchTaskDetail,
  mockPendingDispatchTaskPage,
} from '@/mocks/realtime-dispatch-mock'
import { isMockEnabled } from '@/utils/env'
import { httpGet, httpPost } from '@/utils/request'

export type {
  CreatedDispatchTask,
  CreateDispatchTaskPayload,
  DispatchTaskDetail,
  PendingDispatchTask,
  PendingDispatchTaskPage,
  PendingDispatchTaskQuery,
}

/**
 * 120 待派车任务列表 · GET /v1/dispatch/tasks。
 * 不传筛选时后端默认返回 EXT_120 + PENDING，任务由后端定时同步，前端只轮询查询。
 */
export function fetchPendingDispatchTaskPage(
  query: PendingDispatchTaskQuery = {},
): Promise<PendingDispatchTaskPage> {
  if (!isMockEnabled()) {
    return httpGet<PendingDispatchTaskPage>('/v1/dispatch/tasks', { params: query })
  }
  return mockPendingDispatchTaskPage(query)
}

/**
 * 调度任务创建 · POST /v1/dispatch/tasks。
 * 手工兜底入口：为已接警事件建任务并指派车辆，source 固定 MANUAL。
 */
export function createDispatchTask(
  payload: CreateDispatchTaskPayload,
): Promise<CreatedDispatchTask> {
  if (!isMockEnabled()) {
    return httpPost<CreatedDispatchTask>('/v1/dispatch/tasks', payload)
  }
  return mockCreateDispatchTask(payload)
}

/**
 * 调度任务详情 · GET /v1/dispatch/tasks/{id}。
 * 返回节点时间、执行人员与车辆信息；不含事件病历与患者临床详情。
 */
export function fetchDispatchTaskDetail(id: string | number): Promise<DispatchTaskDetail> {
  if (!isMockEnabled()) {
    return httpGet<DispatchTaskDetail>(`/v1/dispatch/tasks/${id}`)
  }
  return mockFetchDispatchTaskDetail(id)
}
