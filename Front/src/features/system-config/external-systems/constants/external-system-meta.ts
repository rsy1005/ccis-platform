import type {
  IntegrationMethod,
  IntegrationStatus,
} from '@/features/system-config/external-systems/types/external-system'

export type StatusTagType = 'success' | 'danger' | 'warning' | 'info'

export const STATUS_META: Record<IntegrationStatus, { label: string; tag: StatusTagType }> = {
  connected: { label: '已接入', tag: 'success' },
  disconnected: { label: '未接入', tag: 'info' },
  error: { label: '异常', tag: 'danger' },
  maintenance: { label: '维护中', tag: 'warning' },
}

export const METHOD_LABEL: Record<IntegrationMethod, string> = {
  api: 'API 接口',
  database: '数据库直连',
  'message-queue': '消息队列',
  file: '文件交换',
}
