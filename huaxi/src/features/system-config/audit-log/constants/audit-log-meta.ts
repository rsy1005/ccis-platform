import type {
  AuditResult,
  AuditRiskLevel,
} from '@/features/system-config/audit-log/types/audit-log'

export type AuditTagType = 'success' | 'danger' | 'warning' | 'info'

export const RISK_META: Record<AuditRiskLevel, { label: string; tag: AuditTagType }> = {
  danger: { label: '危险', tag: 'danger' },
  sensitive: { label: '敏感', tag: 'warning' },
  normal: { label: '普通', tag: 'info' },
}

export const RESULT_META: Record<AuditResult, { label: string; tag: AuditTagType }> = {
  success: { label: '成功', tag: 'success' },
  failed: { label: '失败', tag: 'danger' },
}

export const MODULE_OPTIONS = [
  '患者管理',
  '急救调度',
  '远程会诊',
  '系统配置',
  '基础设置',
  '用户权限',
  '设备管理',
]
