import type { EventRow } from '@/features/emergency-dispatch/event-list/types/event'
import { mockEventList } from '@/mocks/event-mock'

/** 事件列表 · GET /v1/events（当前仍使用本地 mock）。 */
export function fetchEventList(): Promise<EventRow[]> {
  return mockEventList()
}
