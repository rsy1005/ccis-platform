export type AuditRiskLevel = 'danger' | 'sensitive' | 'normal'

export type AuditResult = 'success' | 'failed'

export interface AuditLogRow {
  id: number
  operatorName: string
  operatorAccount: string
  dept: string
  module: string
  action: string
  riskLevel: AuditRiskLevel
  result: AuditResult
  ip: string
  operatedAt: string
  detail: string
}

export interface AuditLogQuery {
  keyword: string
  module: string
  riskLevel: AuditRiskLevel | ''
  result: AuditResult | ''
  dateRange: string[] | null
}

export interface AuditStats {
  total: number
  danger: number
  sensitive: number
  failed: number
}

export type LoginLogType = 'LOGIN_SUCCESS' | 'LOGIN_FAILED' | 'LOGOUT' | 'REFRESH_FAILED'

export interface LoginLogRow {
  id: number
  account: string
  name: string
  type: LoginLogType
  reason: string
  ip: string
  device: string
  loginAt: string
}
