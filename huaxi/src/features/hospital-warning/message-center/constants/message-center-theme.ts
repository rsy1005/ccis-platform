import type { MessageCategory, MessageFilter, MessageLevel } from '../types/message-center'

/** 消息分类文案 */
export const MESSAGE_CATEGORY_LABELS: Record<MessageCategory, string> = {
  warning: '预警',
  consultation: '会诊',
  system: '系统',
  task: '任务',
}

/** 消息筛选项文案 */
export const MESSAGE_FILTER_LABELS: Record<MessageFilter, string> = {
  all: '全部',
  ...MESSAGE_CATEGORY_LABELS,
}

/** 消息级别文案 */
export const MESSAGE_LEVEL_LABELS: Record<Exclude<MessageLevel, ''>, string> = {
  level1: 'I级',
  level2: 'II级',
  level3: 'III级',
}
