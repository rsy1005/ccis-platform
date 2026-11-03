export type IntegrationStatus = 'connected' | 'disconnected' | 'error' | 'maintenance'

export type IntegrationMethod = 'api' | 'database' | 'message-queue' | 'file'

export interface ExternalSystemRow {
  id: string
  name: string
  vendor: string
  method: IntegrationMethod
  status: IntegrationStatus
  endpoint: string
  lastSyncAt: string | null
  connectedAt: string
  owner: string
  ownerPhone: string
  remark: string
}

export interface ExternalSystemQuery {
  keyword: string
  status: IntegrationStatus | ''
}

export interface ExternalSystemStats {
  total: number
  connected: number
  error: number
  maintenance: number
}
