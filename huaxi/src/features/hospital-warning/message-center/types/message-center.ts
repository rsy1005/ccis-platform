/** 消息分类 */
export type MessageCategory = 'warning' | 'consultation' | 'system' | 'task'

/** 消息分类筛选项，all 表示全部 */
export type MessageFilter = 'all' | MessageCategory

/** 消息级别 */
export type MessageLevel = 'level1' | 'level2' | 'level3' | ''

export interface MessageTarget {
  path: string
  query?: Record<string, string>
}

export interface MessageRow {
  id: number
  category: MessageCategory
  level: MessageLevel
  title: string
  description: string
  /** 服务端创建时间，展示时由前端格式化，不再依赖相对时间字段 */
  createdAt: string
  /** 已读时间，null 表示未读 */
  readAt: string | null
  /** 点击消息后的跳转目标 */
  target: MessageTarget
}

/** 未读统计（GET /messages/unread-count） */
export interface MessageUnreadCount {
  unreadCount: number
  total: number
}
