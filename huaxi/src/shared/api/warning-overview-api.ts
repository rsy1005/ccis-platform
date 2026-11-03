import type { WarningLedgerRow } from '@/features/hospital-warning/warning-overview/types/warning-overview'
import { mockWarningLedger } from '@/mocks/warning-ledger-mock'

export type { WarningLedgerRow }

/** 预警台账 · GET /warnings（演练环境使用本地 mock）。 */
export async function fetchWarningLedger(): Promise<WarningLedgerRow[]> {
  const page = await mockWarningLedger({ pageNum: 1, pageSize: 6 })
  return page.list
}
