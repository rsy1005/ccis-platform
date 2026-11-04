import type {
  EventListPage,
  EventListQuery,
  EventRow,
  EventStatusAction,
  EventStatusAdvanceResult,
  EventUpdatePayload,
  TreatmentPlan,
} from '@/features/emergency-dispatch/event-list/types/event'
import type { PageQuery } from '@/shared/types/page-result'
import {
  mockAdvanceEventStage,
  mockCloseEvent,
  mockEventDetail,
  mockEventList,
  mockEventTreatmentPlan,
  mockUpdateEvent,
  mockVoidEvent,
} from '@/mocks/event-mock'
import { httpGet, httpPost } from '@/utils/request'

export type {
  EventListPage,
  EventListQuery,
  EventListStats,
  EventRow,
  TreatmentPlan,
} from '@/features/emergency-dispatch/event-list/types/event'

/** 事件列表（本地演示数据）：GIS 大屏等尚未对接接口的页面使用。 */
export function fetchEventList(): Promise<EventRow[]> {
  return mockEventList()
}

/** 事件列表 · GET /api/v1/events（接口文档 4.1.1） */
export function fetchEventListPage(params: EventListQuery & PageQuery): Promise<EventListPage> {
  const keyword = params.keyword?.trim()
  return httpGet<EventListPage>('/v1/events', {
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
