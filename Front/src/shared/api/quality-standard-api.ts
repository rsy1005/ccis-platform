import type {
  QualityStandard,
  StandardCategory,
  StandardDetail,
  StandardPageData,
  StandardPayload,
  StandardQuery,
  StandardStatus,
  StandardSummary,
} from '@/features/medical-quality/quality-standards/types/quality-standard'
import type { PageData } from '@/shared/types/page-result'
import {
  mockCreateQualityStandard,
  mockQualityStandardDetail,
  mockQualityStandards,
  mockUpdateQualityStandard,
  mockUpdateQualityStandardStatus,
} from '@/mocks/quality-standard-mock'
import { isMockEnabled } from '@/utils/env'
import { httpGet, httpPost, httpPut } from '@/utils/request'

export type {
  QualityStandard,
  StandardCategory,
  StandardDetail,
  StandardPageData,
  StandardPayload,
  StandardQuery,
  StandardStatus,
  StandardSummary,
}

/** 后端质控标准行结构（GET /v1/quality/standards 行字段） */
export interface BackendStandardRow {
  id: number
  code: string
  name: string
  category: string
  content: string
  basis: string
  enabled: 0 | 1
  sort: number
  createdByName: string
  createdAt: string
}

/** 全量拉取上限：摘要统计需要 enabled/disabled 总数，后端未提供汇总字段 */
const SUMMARY_FETCH_SIZE = 500

/** 后端分类 → 前端分类枚举（未知值回退到核心制度） */
function toCategory(value: string): StandardCategory {
  if (
    value === 'medical_record' ||
    value === 'clinical_pathway' ||
    value === 'infection' ||
    value === 'nursing'
  ) {
    return value
  }
  return 'core_system'
}

/** 后端标准行 → 组件标准结构（后端无适用范围/目标达标率/检查项/版本字段，取默认值展示） */
function toQualityStandard(row: BackendStandardRow): QualityStandard {
  return {
    id: row.id,
    code: row.code,
    name: row.name,
    category: toCategory(row.category),
    applicableScope: '全院',
    description: row.content ?? '',
    targetRate: 0,
    defaultLevel: 'general',
    defaultDueDays: 7,
    items: [],
    status: row.enabled === 1 ? 'enabled' : 'disabled',
    versionNo: 'v1.0',
    updatedAt: row.createdAt,
    updatedBy: row.createdByName ?? '',
  }
}

/** 按全量行构建摘要统计（归档态后端不存在，计入停用；适用范围后端无字段，覆盖科室按 1 个全院计） */
function buildSummary(rows: BackendStandardRow[], total: number): StandardSummary {
  const enabled = rows.filter((row) => row.enabled === 1).length
  return {
    total,
    enabled,
    disabled: total - enabled,
    archived: 0,
    departments: rows.length ? 1 : 0,
  }
}

function buildListParams(query: StandardQuery): Record<string, string | number> {
  const params: Record<string, string | number> = {
    pageNum: query.pageNum,
    pageSize: query.pageSize,
  }
  const keyword = (query.keyword ?? '').trim()
  if (keyword) {
    params.keyword = keyword
  }
  if (query.category) {
    params.category = query.category
  }
  if (query.status === 'enabled') {
    params.enabled = 1
  }
  if (query.status === 'disabled' || query.status === 'archived') {
    params.enabled = 0
  }
  return params
}

/** 标准列表 · GET /v1/quality/standards（摘要统计来自并行的全量请求） */
export async function fetchQualityStandardPage(query: StandardQuery): Promise<StandardPageData> {
  if (!isMockEnabled()) {
    const [page, all] = await Promise.all([
      httpGet<PageData<BackendStandardRow>>('/v1/quality/standards', {
        params: buildListParams(query),
      }),
      httpGet<PageData<BackendStandardRow>>('/v1/quality/standards', {
        params: { pageNum: 1, pageSize: SUMMARY_FETCH_SIZE },
      }),
    ])
    return {
      list: page.list.map(toQualityStandard),
      total: page.total,
      summary: buildSummary(all.list, all.total),
    }
  }
  return mockQualityStandards(query)
}

/** 标准详情 · 后端未提供详情/版本接口，直接基于列表行组装，版本清单为空 */
export async function fetchQualityStandardDetail(
  standard: QualityStandard,
): Promise<StandardDetail> {
  if (!isMockEnabled()) {
    return { standard, versions: [] }
  }
  return mockQualityStandardDetail(standard.id)
}

function toBackendPayload(payload: StandardPayload) {
  return {
    code: payload.code ?? '',
    name: payload.name.trim(),
    category: payload.category,
    content: payload.description,
  }
}

/** 新增标准 · POST /v1/quality/standards（表单无编码输入，编码留空交由后端校验/生成） */
export async function createQualityStandard(payload: StandardPayload): Promise<QualityStandard> {
  if (!isMockEnabled()) {
    const row = await httpPost<BackendStandardRow>(
      '/v1/quality/standards',
      toBackendPayload(payload),
    )
    return toQualityStandard(row)
  }
  return mockCreateQualityStandard(payload)
}

/** 修改标准 · PUT /v1/quality/standards/{id}（编辑时由调用方携带原编码） */
export async function updateQualityStandard(
  id: number,
  payload: StandardPayload,
): Promise<QualityStandard> {
  if (!isMockEnabled()) {
    const row = await httpPut<BackendStandardRow>(
      `/v1/quality/standards/${id}`,
      toBackendPayload(payload),
    )
    return toQualityStandard(row)
  }
  return mockUpdateQualityStandard(id, payload)
}

/** 启停 / 归档标准 · PUT /v1/quality/standards/{id}/enabled（归档在后端等同停用） */
export async function updateQualityStandardEnabled(
  id: number,
  status: StandardStatus,
): Promise<QualityStandard> {
  if (!isMockEnabled()) {
    const row = await httpPut<BackendStandardRow>(`/v1/quality/standards/${id}/enabled`, {
      enabled: status === 'enabled' ? 1 : 0,
    })
    return toQualityStandard(row)
  }
  return mockUpdateQualityStandardStatus(id, status)
}
