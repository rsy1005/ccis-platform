import type {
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

export type { EventRow, TreatmentPlan }

/** 事件列表演示环境统一使用本地 mock，不发起真实网络请求。 */

/** 事件列表 · GET /dispatch/events */
export function fetchEventList(): Promise<EventRow[]> {
  return mockEventList()
}

/** 事件详情 · GET /dispatch/events/{id} */
export function fetchEventDetail(id: number): Promise<EventRow> {
  return mockEventDetail(id)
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

/** 作废事件 · POST /dispatch/events/{id}/void */
export function voidEvent(id: number): Promise<EventRow> {
  return mockVoidEvent(id)
}
