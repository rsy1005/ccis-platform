import type {
  MessageCategory,
  MessageLevel,
  MessageRow,
  MessageTarget,
  MessageUnreadCount,
} from '@/features/hospital-warning/message-center/types/message-center'
import {
  mockCreateMessage,
  mockMarkAllMessagesRead,
  mockMarkMessageRead,
  mockMessageList,
  mockMessageUnreadCount,
} from '@/mocks/message-center-mock'
import { isMockEnabled } from '@/utils/env'
import { httpGet, httpPut } from '@/utils/request'

export type { MessageRow, MessageUnreadCount }

/** 写入消息的入参（系统推送统一走该接口） */
export interface MessageCreateInput {
  category: MessageCategory
  level?: MessageLevel
  title: string
  description: string
  target: MessageTarget
}

/**
 * 消息中心接口（接口文档 02 §4.1.6 — §4.1.9）。
 *
 * 服务端返回的是数据库口径：分类/级别为大写枚举（CONSULTATION / I·II·III·NONE），
 * 跳转为 targetPath + targetQuery 两个字段；页面沿用前端口径（小写分类、level1-3、
 * target 对象），因此这里做一层收口转换，页面与 store 不需要感知后端字段。
 *
 * VITE_USE_MOCK=true 时仍走本地假数据，便于纯前端演示环境。
 */

/** 服务端消息行（字段名与后端 mapMessage 保持一致） */
interface MessageDto {
  id: string
  category: string
  level: string
  title: string
  description: string
  read: boolean
  readAt: string | null
  bizType: string | null
  bizId: string | null
  targetPath: string | null
  targetQuery: Record<string, string> | null
  createdAt: string
}

interface MessageListDto {
  pageNum: number
  pageSize: number
  total: number
  list: MessageDto[]
  unreadCount: number
  categoryUnread: Record<string, number>
}

interface UnreadCountDto {
  unreadCount: number
  categoryUnread: Record<string, number>
}

interface MessageReadDto {
  id: string
  read: boolean
  readAt: string | null
  unreadCount: number
}

interface ReadAllDto {
  unreadCount: number
  categoryUnread: Record<string, number>
  updatedAt: string
}

/** 后端级别枚举 → 页面级别标识 */
const LEVEL_MAP: Record<string, MessageLevel> = {
  I: 'level1',
  II: 'level2',
  III: 'level3',
  NONE: '',
}

/** 列表一次拉取的条数：页面顶部分类计数用整份列表算，分页会算错 */
const LIST_PAGE_SIZE = 100

/** 消息中心兜底跳转（targetPath 缺省时不让 router.push 拿到空路径） */
const FALLBACK_PATH = '/warning/messages'

/**
 * 后端时间形如 `2026-11-14 16:06:57`，直接 new Date 在部分内核下解析失败，
 * 统一转 ISO（空格换 T，按本地时区解析）。
 */
function toIso(value: string | null | undefined): string | null {
  if (!value) {
    return null
  }
  return value.includes('T') ? value : value.replace(' ', 'T')
}

function toCategory(value: string): MessageCategory {
  const lower = value.toLowerCase()
  return (['warning', 'consultation', 'system', 'task'] as MessageCategory[]).includes(
    lower as MessageCategory,
  )
    ? (lower as MessageCategory)
    : 'system'
}

function toRow(dto: MessageDto): MessageRow {
  return {
    id: Number(dto.id),
    category: toCategory(dto.category),
    level: LEVEL_MAP[dto.level] ?? '',
    title: dto.title,
    description: dto.description,
    createdAt: toIso(dto.createdAt) ?? '',
    readAt: toIso(dto.readAt),
    target: {
      path: dto.targetPath?.trim() || FALLBACK_PATH,
      query: dto.targetQuery ?? undefined,
    },
  }
}

/** 消息列表 · GET /api/v1/messages */
export async function fetchMessageList(limit = LIST_PAGE_SIZE): Promise<MessageRow[]> {
  if (isMockEnabled()) {
    return mockMessageList()
  }
  const data = await httpGet<MessageListDto>('/v1/messages', {
    params: { pageNum: 1, pageSize: limit },
  })
  return (data.list ?? []).map(toRow)
}

/** 未读数 · GET /api/v1/messages/unread-count */
export async function fetchMessageUnreadCount(): Promise<MessageUnreadCount> {
  if (isMockEnabled()) {
    return mockMessageUnreadCount()
  }
  const data = await httpGet<UnreadCountDto>('/v1/messages/unread-count')
  return {
    unreadCount: data.unreadCount,
    // 后端未单独返回消息总数，页面只用 unreadCount，这里以未读合计占位
    total: Object.values(data.categoryUnread ?? {}).reduce((sum, n) => sum + n, 0),
  }
}

/**
 * 写入消息 · 系统推送统一走该接口。
 *
 * 后端目前没有消息写入接口（站内消息由服务端业务动作产生），因此该函数保持本地
 * 内存实现：调用方不会报错，但消息不会落库。真正需要留痕的推送应加到后端。
 */
export function createMessage(input: MessageCreateInput): Promise<MessageRow> {
  return mockCreateMessage(input)
}

/** 单条已读 · PUT /api/v1/messages/{id}/read */
export async function markMessageRead(id: number): Promise<{ id: number; readAt: string }> {
  if (isMockEnabled()) {
    return mockMarkMessageRead(id)
  }
  const data = await httpPut<MessageReadDto>(`/v1/messages/${id}/read`)
  return { id: Number(data.id), readAt: toIso(data.readAt) ?? new Date().toISOString() }
}

/** 全部已读 · PUT /api/v1/messages/read-all */
export async function markAllMessagesRead(): Promise<{
  updatedCount: number
  unreadCount: number
  readAt: string
}> {
  if (isMockEnabled()) {
    return mockMarkAllMessagesRead()
  }
  const data = await httpPut<ReadAllDto>('/v1/messages/read-all')
  return {
    // 后端只返回最新未读数，不返回本次影响行数；页面未使用 updatedCount
    updatedCount: 0,
    unreadCount: data.unreadCount,
    readAt: toIso(data.updatedAt) ?? new Date().toISOString(),
  }
}
