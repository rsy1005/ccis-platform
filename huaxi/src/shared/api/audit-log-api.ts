import type {
  AuditLogQuery,
  AuditLogRow,
  AuditStats,
  LoginLogRow,
  LoginLogType,
} from '@/features/system-config/audit-log/types/audit-log'
import type { PageQuery } from '@/shared/types/page-result'
import { mockAuditList, mockAuditStats, mockLoginLogs } from '@/mocks/audit-log-mock'

export type { AuditLogQuery, AuditLogRow, AuditStats, LoginLogRow, LoginLogType }

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function fetchAuditList(params: AuditLogQuery & PageQuery) {
  return mockAuditList(params)
}

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function fetchAuditStats(): Promise<AuditStats> {
  return mockAuditStats()
}

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function fetchLoginLogs(): Promise<LoginLogRow[]> {
  return mockLoginLogs()
}
