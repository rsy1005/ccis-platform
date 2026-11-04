import { mockCloseEvent } from '@/mocks/event-mock'
import { isMockEnabled } from '@/utils/env'
import { httpPost } from '@/utils/request'

/** 事件关闭响应 · 字段与接口文档 4.1.8 一致 */
export interface EventCloseResult {
  id: string
  eventNo: string
  status: 'CLOSED'
  closedAt: string
  version: number
  updatedAt: string
}

/** 事件关闭 · POST /api/v1/events/{id}/close；mock 开启时返回本地演示数据。 */
export async function closeEvent(id: number | string): Promise<EventCloseResult> {
  if (!isMockEnabled()) {
    return httpPost<EventCloseResult>(`/v1/events/${id}/close`)
  }

  const row = await mockCloseEvent(Number(id))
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
