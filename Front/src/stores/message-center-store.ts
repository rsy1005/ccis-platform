import type {
  MessageCategory,
  MessageLevel,
  MessageRow,
  MessageTarget,
} from '@/features/hospital-warning/message-center/types/message-center'
import { defineStore } from 'pinia'
import { ref } from 'vue'
import {
  createMessage,
  fetchMessageList,
  fetchMessageUnreadCount,
  markAllMessagesRead,
  markMessageRead,
} from '@/shared/api/message-api'

export interface MessagePushInput {
  category: MessageCategory
  level?: MessageLevel
  title: string
  description: string
  target: MessageTarget
}

/**
 * 消息中心共享状态。
 * 消息列表、未读数与已读状态全部以服务端为准，不再维护本地模拟消息。
 */
export const useMessageCenterStore = defineStore('message-center', () => {
  const messages = ref<MessageRow[]>([])
  const loading = ref(false)
  const refreshedAt = ref<Date | null>(null)
  /** 未读数由 GET /messages/unread-count 返回，供顶栏铃铛与页面统计使用 */
  const unreadCount = ref(0)

  /** 未读数以服务端为准，单独刷新避免与列表刷新耦合 */
  async function refreshUnreadCount() {
    const result = await fetchMessageUnreadCount()
    unreadCount.value = result.unreadCount
  }

  /** 单条已读：调用接口成功后再回写本地行 */
  async function markRead(id: number) {
    const message = messages.value.find((item) => item.id === id)
    if (!message || message.readAt !== null) {
      return
    }
    const result = await markMessageRead(id)
    message.readAt = result.readAt
    await refreshUnreadCount()
  }

  /** 全部已读：接口返回统一读取时间，本地行同步该时间 */
  async function markAllRead() {
    const result = await markAllMessagesRead()
    messages.value.forEach((item) => {
      item.readAt ??= result.readAt
    })
    unreadCount.value = result.unreadCount
  }

  /** 系统推送：写入消息表后刷新列表，未读数随之更新 */
  function push(input: MessagePushInput) {
    void createMessage(input)
      .then(() => loadMessages(true))
      .catch(() => {
        // 推送失败不阻塞调用方的轮询
      })
  }

  async function loadMessages(silent = false) {
    if (!silent) {
      loading.value = true
    }
    try {
      messages.value = await fetchMessageList()
      refreshedAt.value = new Date()
      await refreshUnreadCount()
    } finally {
      if (!silent) {
        loading.value = false
      }
    }
  }

  return {
    messages,
    loading,
    refreshedAt,
    unreadCount,
    markRead,
    markAllRead,
    loadMessages,
    refreshUnreadCount,
    push,
  }
})
