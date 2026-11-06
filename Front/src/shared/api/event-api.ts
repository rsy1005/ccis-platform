import type {
  EventCreated,
  EventCreatePayload,
  EventDeleteResult,
  EventDetail,
  EventInfoUpdatePayload,
  EventInfoUpdateResult,
  EventListPage,
  EventListQuery,
  EventRow,
  EventStatusAction,
  EventStatusAdvanceResult,
  TreatmentPlan,
} from '@/features/emergency-dispatch/event-list/types/event'
import type { PageQuery } from '@/shared/types/page-result'
import {
  mockAdvanceEventStage,
  mockCloseEvent,
  mockEventDetail,
  mockEventTreatmentPlan,
  mockVoidEvent,
} from '@/mocks/event-mock'
import { isMockEnabled } from '@/utils/env'
import { httpDelete, httpGet, httpPost, httpPut } from '@/utils/request'

export type { EventCreated, EventDeleteResult, EventDetail, EventRow, TreatmentPlan }

/** 接警建档 · POST /api/v1/events。手动建单走真实接口，不随列表 mock 开关回退。 */
export function createEvent(payload: EventCreatePayload = {}): Promise<EventCreated> {
  return httpPost<EventCreated>('/v1/events', payload)
}

/** 事件列表 · GET /api/v1/events（接口文档 4.1.1）；silent 用于下拉选项等后台加载。 */
export function fetchEventListPage(
  params: EventListQuery & PageQuery,
  options: { silent?: boolean } = {},
): Promise<EventListPage> {
  const keyword = params.keyword?.trim()
  return httpGet<EventListPage>('/v1/events', {
    silent: options.silent,
    params: {
      pageNum: params.pageNum,
      pageSize: params.pageSize,
      ...(params.riskLevel ? { riskLevel: params.riskLevel } : {}),
      ...(params.status ? { status: params.status } : {}),
      ...(params.targetOrgId ? { targetOrgId: params.targetOrgId } : {}),
      ...(params.taskNo ? { taskNo: params.taskNo } : {}),
      ...(keyword ? { keyword } : {}),
    },
  })
}

/** 事件状态推进 · POST /api/v1/events/{id}/status（接口文档 4.1.4） */
export function advanceEventStatus(
  id: string,
  action: EventStatusAction,
): Promise<EventStatusAdvanceResult> {
  return httpPost<EventStatusAdvanceResult>(`/v1/events/${encodeURIComponent(id)}/status`, {
    action,
  })
}

/** 事件详情 · GET /v1/events/{id}；mock 关闭时请求真实后端。 */
export function fetchEventDetail(id: number | string): Promise<EventDetail> {
  if (!isMockEnabled()) {
    return httpGet<EventDetail>(`/v1/events/${id}`)
  }
  return mockEventDetail(Number(id))
}

/** 救治方案 · GET /dispatch/events/{id}/treatment-plan */
export function fetchEventTreatmentPlan(eventId: number): Promise<TreatmentPlan[]> {
  return mockEventTreatmentPlan(eventId)
}

/** 状态推进 · POST /dispatch/events/{id}/advance */
export function advanceEventStage(id: number): Promise<EventRow> {
  return mockAdvanceEventStage(id)
}

/** 事件信息修改 · PUT /api/v1/events/{id}（接口文档 4.1.6） */
export function updateEvent(
  id: string,
  payload: EventInfoUpdatePayload,
): Promise<EventInfoUpdateResult> {
  return httpPut<EventInfoUpdateResult>(`/v1/events/${encodeURIComponent(id)}`, payload)
}

/** 关闭事件 · POST /dispatch/events/{id}/close */
export function closeEvent(id: number): Promise<EventRow> {
  return mockCloseEvent(id)
}

/** 事件删除（作废软删除）· DELETE /v1/events/{id}； */
export function voidEvent(id: number | string): Promise<EventDeleteResult> {
  if (!isMockEnabled()) {
    return httpDelete<EventDeleteResult>(`/v1/events/${id}`)
  }
  return mockVoidEvent(Number(id))
}
