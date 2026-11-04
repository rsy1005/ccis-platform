import type {
  EventDeleteResult,
  EventDetail,
  EventRow,
  EventUpdatePayload,
  TreatmentPlan,
} from '@/features/emergency-dispatch/event-list/types/event'
import {
  mockAdvanceEventStage,
  mockCloseEvent,
  mockEventDetail,
  mockEventList,
  mockEventTreatmentPlan,
  mockUpdateEvent,
  mockVoidEvent,
} from '@/mocks/event-mock'
import { isMockEnabled } from '@/utils/env'
import { httpDelete, httpGet } from '@/utils/request'

export type { EventDeleteResult, EventDetail, EventRow, TreatmentPlan }

/** 事件列表演示环境统一使用本地 mock，不发起真实网络请求。 */

/** 事件列表 · GET /dispatch/events */
export function fetchEventList(): Promise<EventRow[]> {
  return mockEventList()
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

/** 事件信息修改 · PUT /dispatch/events/{id} */
export function updateEvent(id: number, payload: EventUpdatePayload): Promise<EventRow> {
  return mockUpdateEvent(id, payload)
}

/** 关闭事件 · POST /dispatch/events/{id}/close */
export function closeEvent(id: number): Promise<EventRow> {
  return mockCloseEvent(id)
}

/** 事件删除（作废软删除）· DELETE /v1/events/{id}；mock 关闭时请求真实后端。 */
export function voidEvent(id: number | string): Promise<EventDeleteResult> {
  if (!isMockEnabled()) {
    return httpDelete<EventDeleteResult>(`/v1/events/${id}`)
  }
  return mockVoidEvent(Number(id))
}
