export type MessageCategory = '预警' | '会诊' | '系统' | '任务'

export type MessageFilter = '全部' | MessageCategory

export type MessageLevel = 'I级' | 'II级' | 'III级' | ''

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
  /** 相对时间文案，如「6分钟前」 */
  relativeTime: string
  /** 消息默认未读状态，已读记录由消息中心 store 持久化 */
  unread: boolean
  /** 点击消息后的跳转目标 */
  target: MessageTarget
}
