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
 * 消息中心接口。
 * 路径与《消息中心接口》约定一致，演练环境统一使用本地 mock，不发起真实网络请求。
 */

/** 消息列表 · GET /api/v1/messages */
export function fetchMessageList(): Promise<MessageRow[]> {
  return mockMessageList()
}

/** 未读数 · GET /api/v1/messages/unread-count */
export function fetchMessageUnreadCount(): Promise<MessageUnreadCount> {
  return mockMessageUnreadCount()
}

/** 写入消息 · 系统推送统一走该接口，失败由调用方决定是否提示 */
export function createMessage(input: MessageCreateInput): Promise<MessageRow> {
  return mockCreateMessage(input)
}

/** 单条已读 · PUT /api/v1/messages/{id}/read */
export function markMessageRead(id: number): Promise<{ id: number; readAt: string }> {
  return mockMarkMessageRead(id)
}

/** 全部已读 · PUT /api/v1/messages/read-all */
export function markAllMessagesRead(): Promise<{
  updatedCount: number
  unreadCount: number
  readAt: string
}> {
  return mockMarkAllMessagesRead()
}
