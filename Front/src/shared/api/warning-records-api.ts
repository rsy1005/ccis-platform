import type {
  WarningHandleStatus,
  WarningLevel,
  WarningRecordQuery,
  WarningRecordRow,
  WarningType,
} from '@/features/hospital-warning/warning-records/types/warning-records'
import type { PageData, PageQuery } from '@/shared/types/page-result'
import { mockWarningRecords } from '@/mocks/warning-records-mock'
import { isMockEnabled } from '@/utils/env'
import { httpGet } from '@/utils/request'

export type { WarningLevel, WarningRecordQuery, WarningRecordRow } from '@/features/hospital-warning/warning-records/types/warning-records'

/** GET /v1/warnings 台账行（后端契约，字段以《院内预警模块接口文档》为准） */
interface WarningLedgerDto {
  id: string
  warningNo: string
  severity: string | null
  category: string | null
  warningName: string
  patientId: string | null
  patientName: string | null
  deptId: string | null
  deptName: string | null
  bedNo: string | null
  triggerMetric: string | null
  status: string | null
  handlerName: string | null
  triggeredAt: string | null
  handledAt: string | null
}

/** 严重程度 → 预警级别（后端 3 档 ↔ 页面 4 级；Ⅳ级无后端对应，映射到 3） */
const SEVERITY_TO_LEVEL: Record<string, WarningLevel> = {
  CRITICAL: 1,
  MAJOR: 2,
  MINOR: 3,
}

/** 预警分类 → 页面预警类型 */
const CATEGORY_TO_TYPE: Record<string, WarningType> = {
  LAB_CRITICAL: 'CRITICAL',
  VITAL_NEWS: 'VITAL',
  VASOACTIVE: 'MEDICATION',
  OTHER: 'EARLY',
}

/** 处理状态 → 页面状态（后端 HANDLED 对应页面「已处理」） */
const STATUS_TO_KEY: Record<string, WarningHandleStatus> = {
  PENDING: 'PENDING',
  PROCESSING: 'PROCESSING',
  HANDLED: 'PROCESSED',
  IGNORED: 'IGNORED',
}

/** 页面级别 → 后端严重程度（Ⅳ级无对应值，不下发该筛选） */
const LEVEL_TO_SEVERITY: Record<number, string | undefined> = {
  1: 'CRITICAL',
  2: 'MAJOR',
  3: 'MINOR',
  4: undefined,
}

function toRow(dto: WarningLedgerDto): WarningRecordRow {
  const metric = dto.triggerMetric ?? ''
  return {
    id: Number(dto.id),
    recordNo: dto.warningNo,
    patientName: dto.patientName ?? '—',
    patientCode: '',
    department: dto.deptName ?? '—',
    bedNo: dto.bedNo ?? '',
    warningType: dto.category !== null ? (CATEGORY_TO_TYPE[dto.category] ?? 'EARLY') : 'EARLY',
    level: dto.severity !== null ? (SEVERITY_TO_LEVEL[dto.severity] ?? 3) : 3,
    message: metric && metric !== dto.warningName ? `${dto.warningName} · ${metric}` : dto.warningName,
    source: 'SYSTEM',
    status: dto.status !== null ? (STATUS_TO_KEY[dto.status] ?? 'PENDING') : 'PENDING',
    occurredAt: dto.triggeredAt ?? '',
    handler: dto.handlerName,
    handledAt: dto.handledAt,
  }
}

/** 分页拉取全院预警记录列表 · GET /v1/warnings（空筛选参数不下发） */
export function fetchWarningRecords(
  params: WarningRecordQuery & PageQuery,
): Promise<PageData<WarningRecordRow>> {
  if (!isMockEnabled()) {
    const query: Record<string, number | string> = {
      pageNum: params.pageNum,
      pageSize: params.pageSize,
    }
    const keyword = params.keyword.trim()
    if (keyword) {
      query.keyword = keyword
    }
    // 级别 0 值不合法，级别筛选按后端严重程度枚举换算；Ⅳ级无对应值不下发
    if (params.level !== '') {
      const severity = LEVEL_TO_SEVERITY[params.level]
      if (severity) {
        query.severity = severity
      }
    }
    if (params.status !== '') {
      query.status = params.status
    }
    return httpGet<{ total: number; list: WarningLedgerDto[] }>('/v1/warnings', {
      params: query,
    }).then((data) => ({
      list: (data.list ?? []).map(toRow),
      total: data.total ?? 0,
    }))
  }
  return mockWarningRecords(params)
}
