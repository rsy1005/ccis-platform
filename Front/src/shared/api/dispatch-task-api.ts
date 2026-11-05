import type {
  CreatedDispatchTask,
  CreateDispatchTaskPayload,
  DispatchTaskDetail,
  DispatchVehicleOptionQuery,
  DispatchVehicleOptionResult,
  PendingDispatchTask,
  PendingDispatchTaskPage,
  PendingDispatchTaskQuery,
} from '@/features/emergency-dispatch/realtime-dispatch/types/realtime-dispatch'
import {
  mockCreateDispatchTask,
  mockFetchDispatchTaskDetail,
  mockFetchVehicleOptions,
  mockPendingDispatchTaskPage,
} from '@/mocks/realtime-dispatch-mock'
import { isMockEnabled } from '@/utils/env'
import { httpGet, httpPost } from '@/utils/request'

export type {
  CreatedDispatchTask,
  CreateDispatchTaskPayload,
  DispatchTaskDetail,
  DispatchVehicleOptionQuery,
  DispatchVehicleOptionResult,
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
 * 派车车辆下拉 · GET /v1/dispatch/vehicle-options（01A §4.1）。
 * 只返回在线、待命且无进行中任务的车辆，供手动建单弹窗使用。
 */
export function fetchVehicleOptions(
  query: DispatchVehicleOptionQuery = {},
): Promise<DispatchVehicleOptionResult> {
  if (!isMockEnabled()) {
    return httpGet<DispatchVehicleOptionResult>('/v1/dispatch/vehicle-options', {
      params: {
        ...(query.orgId ? { orgId: query.orgId } : {}),
        ...(query.keyword?.trim() ? { keyword: query.keyword.trim() } : {}),
        ...(query.limit ? { limit: query.limit } : {}),
      },
    })
  }
  return mockFetchVehicleOptions(query)
}

/**
 * 调度任务创建 · POST /v1/dispatch/tasks（01A §4.2）。
 * 手动建单不传 eventId，由后端同时建事件；source 固定 MANUAL。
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
