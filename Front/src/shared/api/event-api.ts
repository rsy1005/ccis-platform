import type {
  EventDetail,
  EventRow,
  EventUpdatePayload,
  TreatmentPlan,
} from '@/features/emergency-dispatch/event-list/types/event'
import {
  mockAdvanceEventStage,
  mockEventDetail,
  mockEventTreatmentPlan,
  mockUpdateEvent,
  mockVoidEvent,
} from '@/mocks/event-mock'
import { isMockEnabled } from '@/utils/env'
import { httpGet } from '@/utils/request'

export type { EventDetail, EventRow, TreatmentPlan }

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

/** 作废事件 · POST /dispatch/events/{id}/void */
export function voidEvent(id: number): Promise<EventRow> {
  return mockVoidEvent(id)
}
