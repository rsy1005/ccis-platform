import type {
  MessageCategory,
  MessageRow,
} from '@/features/hospital-warning/message-center/types/message-center'
import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import { mockMessageCenterMessages } from '@/mocks/message-center-mock'

const READ_STORAGE_KEY = 'message-center-read-ids'

function loadReadIds(): number[] {
  try {
    const raw = localStorage.getItem(READ_STORAGE_KEY)
    const parsed: unknown = raw ? JSON.parse(raw) : []
    return Array.isArray(parsed) ? parsed.filter((id): id is number => typeof id === 'number') : []
  } catch {
    // 本地存储不可用时忽略已读记录
    return []
  }
}

function persistReadIds(ids: Set<number>) {
  try {
    localStorage.setItem(READ_STORAGE_KEY, JSON.stringify([...ids]))
  } catch {
    // 本地存储不可用时忽略已读记录
  }
}

export const useMessageCenterStore = defineStore('message-center', () => {
  const messages = ref<MessageRow[]>([])
  const loading = ref(false)
  const refreshedAt = ref<Date | null>(null)
  const readIds = ref<Set<number>>(new Set(loadReadIds()))

  const unreadCount = computed(
    () => messages.value.filter((item) => !isMessageRead(item.id)).length,
  )

  /** 判断消息是否已读，默认已读的消息不再计入未读 */
  function isMessageRead(id: number) {
    const message = messages.value.find((item) => item.id === id)
    if (!message || !message.unread) {
      return true
    }
    return readIds.value.has(id)
  }

  function countByCategory(category: MessageCategory) {
    return messages.value.filter((item) => item.category === category).length
  }

  function unreadByCategory(category: MessageCategory) {
    return messages.value.filter((item) => item.category === category && !isMessageRead(item.id))
      .length
  }

  function markRead(id: number) {
    if (readIds.value.has(id)) {
      return
    }
    const next = new Set(readIds.value)
    next.add(id)
    readIds.value = next
    persistReadIds(next)
  }

  function markAllRead() {
    const next = new Set(readIds.value)
    messages.value.forEach((item) => next.add(item.id))
    readIds.value = next
    persistReadIds(next)
  }

  async function loadMessages(silent = false) {
    if (!silent) {
      loading.value = true
    }
    try {
      messages.value = await mockMessageCenterMessages()
      refreshedAt.value = new Date()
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
    isMessageRead,
    countByCategory,
    unreadByCategory,
    markRead,
    markAllRead,
    loadMessages,
  }
})
