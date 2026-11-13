import type {
  WarningRecordQuery,
  WarningRecordRow,
} from '@/features/hospital-warning/warning-records/types/warning-records'
import type { PageData, PageQuery } from '@/shared/types/page-result'
import { mockWarningRecords } from '@/mocks/warning-records-mock'

export type { WarningLevel, WarningRecordQuery, WarningRecordRow } from '@/features/hospital-warning/warning-records/types/warning-records'

/** 分页拉取全院预警记录列表 */
export function fetchWarningRecords(
  params: WarningRecordQuery & PageQuery,
): Promise<PageData<WarningRecordRow>> {
  return mockWarningRecords(params)
}
