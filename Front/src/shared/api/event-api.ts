import type {
  EventRow,
  EventUpdatePayload,
} from '@/features/emergency-dispatch/event-list/types/event'
import {
  mockAdvanceEventStage,
  mockCloseEvent,
  mockEventDetail,
  mockEventList,
  mockSaveEventDraft,
  mockUpdateEvent,
  mockVoidEvent,
} from '@/mocks/event-mock'

export type { EventRow }

/** 事件列表演示环境统一使用本地 mock，不发起真实网络请求。 */

/** 事件列表 · GET /dispatch/events */
export function fetchEventList(): Promise<EventRow[]> {
  return mockEventList()
}

/** 事件详情 · GET /dispatch/events/{id} */
export function fetchEventDetail(id: number): Promise<EventRow> {
  return mockEventDetail(id)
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

/** 保存草稿 · PUT /dispatch/events/{id}/draft */
export function saveEventDraft(id: number, payload: EventUpdatePayload): Promise<EventRow> {
  return mockSaveEventDraft(id, payload)
}
