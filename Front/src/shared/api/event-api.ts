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
import { isMockEnabled } from '@/utils/env'
import { httpPost } from '@/utils/request'

export type { EventRow, TreatmentPlan }

/** 事件关闭响应 · 字段与接口文档 4.1.8 一致 */
export interface EventCloseResult {
  id: string
  eventNo: string
  status: 'CLOSED'
  closedAt: string
  version: number
  updatedAt: string
}

/** 事件关闭已对接真实接口，其余事件接口在演示环境仍使用本地 mock。 */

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

/** 关闭事件 · POST /api/v1/events/{id}/close */
export async function closeEvent(id: number): Promise<EventCloseResult> {
  if (!isMockEnabled()) {
    return httpPost<EventCloseResult>(`/v1/events/${id}/close`)
  }

  const row = await mockCloseEvent(id)
  const closedAt = row.timeline.at(-1)?.occurredAt ?? new Date().toISOString()
  return {
    id: String(row.id),
    eventNo: row.eventNo,
    status: 'CLOSED',
    closedAt,
    version: 0,
    updatedAt: closedAt,
  }
}

/** 作废事件 · POST /dispatch/events/{id}/void */
export function voidEvent(id: number): Promise<EventRow> {
  return mockVoidEvent(id)
}
