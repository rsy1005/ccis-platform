import type {
  PendingDispatchTask,
  PendingDispatchTaskPage,
  PendingDispatchTaskQuery,
} from '@/features/emergency-dispatch/realtime-dispatch/types/realtime-dispatch'
import { mockPendingDispatchTaskPage } from '@/mocks/realtime-dispatch-mock'
import { isMockEnabled } from '@/utils/env'
import { httpGet } from '@/utils/request'

export type { PendingDispatchTask, PendingDispatchTaskPage, PendingDispatchTaskQuery }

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
