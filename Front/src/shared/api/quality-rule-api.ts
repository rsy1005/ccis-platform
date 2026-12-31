import type {
  IndicatorCategory,
  IndicatorPageData,
  IndicatorQuery,
  QualityIndicator,
  QualityRule,
  RuleDetail,
  RuleLevel,
  RuleOperator,
  RulePageData,
  RulePayload,
  RuleQuery,
  RuleRunPageData,
  RuleRunQuery,
  RuleRunRecord,
  RuleStatus,
  RuleSummary,
  RuleTestResult,
} from '@/features/medical-quality/quality-rules/types/quality-rule'
import type { PageData } from '@/shared/types/page-result'
import {
  mockCreateQualityRule,
  mockQualityIndicatorOptions,
  mockQualityIndicators,
  mockQualityRuleDetail,
  mockQualityRuleRunDetail,
  mockQualityRuleRuns,
  mockQualityRules,
  mockRunQualityRule,
  mockTestQualityRule,
  mockUpdateQualityRule,
  mockUpdateQualityRuleStatus,
} from '@/mocks/quality-rule-mock'
import { isMockEnabled } from '@/utils/env'
import { formatDate } from '@/utils/format-date'
import { httpGet, httpPost, httpPut } from '@/utils/request'

export type {
  IndicatorCategory,
  IndicatorPageData,
  IndicatorQuery,
  QualityIndicator,
  QualityRule,
  RuleDetail,
  RuleLevel,
  RuleOperator,
  RulePageData,
  RulePayload,
  RuleQuery,
  RuleRunPageData,
  RuleRunQuery,
  RuleRunRecord,
  RuleStatus,
  RuleSummary,
  RuleTestResult,
}

/** 后端规则严重级别枚举 */
type BackendSeverity = 'REMIND' | 'WARNING' | 'BLOCK'

/** 后端运行触发方式枚举 */
type BackendRunType = 'MANUAL' | 'SCHEDULED'

/** 后端运行状态枚举 */
type BackendRunStatus = 'SUCCESS' | 'FAILED'

/** 后端指标结构（GET /v1/quality/rules/metrics 行字段） */
interface BackendMetricRow {
  metric: string
  label: string
  unit: string
}

/** 后端规则触发条件结构 */
interface BackendRuleCondition {
  metric: string
  metricLabel: string
  operator: string
  value: number
}

/** 后端质控规则行结构（GET /v1/quality/rules 行字段） */
interface BackendRuleRow {
  id: number
  name: string
  standardId: number | null
  severity: BackendSeverity
  condition: BackendRuleCondition | null
  remark: string
  enabled: 0 | 1
  createdByName: string
  createdAt: string
}

/** 后端规则运行记录行结构（GET /v1/quality/rules/{id}/runs 行字段） */
interface BackendRuleRunRow {
  id: number
  ruleId: number
  runType: BackendRunType
  status: BackendRunStatus
  matched: 0 | 1
  metricValue: number
  detail: string
  operator: string
  createdAt: string
}

/** 后端试跑 / 执行结果结构（POST dry-run / execute 响应字段） */
interface BackendRunResult {
  ruleId: number
  runType: string
  status: BackendRunStatus
  matched: boolean
  metric: string
  metricLabel: string
  metricValue: number
  threshold: number
  operator: string
  detail: string
  issueId: number | null
}

/** 严重级别映射：BLOCK 阻断最严 → 1 级，WARNING 预警 → 2 级，REMIND 提醒 → 3 级 */
const SEVERITY_TO_LEVEL: Record<BackendSeverity, RuleLevel> = {
  BLOCK: 'level1',
  WARNING: 'level2',
  REMIND: 'level3',
}

const LEVEL_TO_SEVERITY: Record<RuleLevel, BackendSeverity> = {
  level1: 'BLOCK',
  level2: 'WARNING',
  level3: 'REMIND',
}

/** 全量拉取上限：摘要统计与运行记录合并需要规则全量名单 */
const RULE_LIST_FETCH_SIZE = 200

/** 单规则运行记录拉取上限 */
const RULE_RUN_FETCH_SIZE = 50

/** 后端运算符 → 前端枚举（未知值回退到大于） */
function toOperator(value: string): RuleOperator {
  if (value === 'gte' || value === 'lt' || value === 'lte' || value === 'eq' || value === 'neq') {
    return value
  }
  return 'gt'
}

/** 后端指标 → 组件指标结构（后端无分类/来源/说明字段，分类统一按「其他」） */
function toIndicator(row: BackendMetricRow): QualityIndicator {
  const category: IndicatorCategory = 'other'
  return {
    code: row.metric,
    name: row.label,
    category,
    source: '',
    unit: row.unit,
    description: '',
    enabled: true,
  }
}

/** 后端规则行 → 组件规则结构（后端无编码/窗口/范围/最近执行字段，取默认值展示） */
function toRule(row: BackendRuleRow): QualityRule {
  return {
    id: row.id,
    code: '',
    name: row.name,
    indicatorCode: row.condition?.metric ?? '',
    indicatorName: row.condition?.metricLabel ?? '',
    level: SEVERITY_TO_LEVEL[row.severity],
    operator: toOperator(row.condition?.operator ?? 'gt'),
    threshold: row.condition?.value ?? 0,
    window: 'cycle',
    scope: '',
    status: row.enabled === 1 ? 'enabled' : 'disabled',
    description: row.remark ?? '',
    updatedAt: row.createdAt,
    updatedBy: row.createdByName ?? '',
    lastRunAt: '—',
    matchCount: 0,
  }
}

/** 后端运行记录行 → 组件运行记录结构（ruleName 由规则名单补齐，样本明细后端未提供） */
function toRuleRunRecord(row: BackendRuleRunRow, ruleNames: Map<number, string>): RuleRunRecord {
  return {
    id: String(row.id),
    ruleId: row.ruleId,
    ruleName: ruleNames.get(row.ruleId) ?? '',
    trigger: row.runType === 'MANUAL' ? 'manual' : 'schedule',
    status: row.status === 'FAILED' ? 'failed' : 'success',
    checkedCount: 0,
    matchedCount: row.matched,
    elapsedMs: 0,
    startedAt: row.createdAt,
    operator: row.operator ?? '',
    samples: [],
  }
}

/** 后端试跑 / 执行结果 → 组件试跑结果结构 */
function toTestResult(result: BackendRunResult): RuleTestResult {
  return {
    ruleId: result.ruleId,
    ruleName: '',
    checkedCount: 0,
    matchedCount: result.matched ? 1 : 0,
    elapsedMs: 0,
    evaluatedAt: formatDate(new Date()),
    samples: [],
  }
}

function buildRuleParams(query: RuleQuery): Record<string, string | number> {
  const params: Record<string, string | number> = {
    pageNum: query.pageNum,
    pageSize: query.pageSize,
  }
  const keyword = (query.keyword ?? '').trim()
  if (keyword) {
    params.keyword = keyword
  }
  if (query.status === 'enabled') {
    params.enabled = 1
  }
  if (query.status === 'disabled') {
    params.enabled = 0
  }
  return params
}

/** 规则表单可选指标 · GET /v1/quality/rules/metrics */
export async function fetchQualityIndicatorOptions(): Promise<QualityIndicator[]> {
  if (!isMockEnabled()) {
    const metrics = await httpGet<BackendMetricRow[]>('/v1/quality/rules/metrics')
    return metrics.map(toIndicator)
  }
  return mockQualityIndicatorOptions()
}

/** 指标清单分页 · 真实分支基于全量指标在前端完成筛选与分页（后端指标接口不支持查询参数） */
export async function fetchQualityIndicatorPage(
  query: IndicatorQuery,
): Promise<IndicatorPageData> {
  if (!isMockEnabled()) {
    const all = await fetchQualityIndicatorOptions()
    const keyword = (query.keyword ?? '').trim().toLowerCase()
    const filtered = all.filter((indicator) => {
      if (keyword && !`${indicator.code} ${indicator.name}`.toLowerCase().includes(keyword)) {
        return false
      }
      if (query.category && indicator.category !== query.category) {
        return false
      }
      return true
    })
    return {
      list: filtered.slice((query.pageNum - 1) * query.pageSize, query.pageNum * query.pageSize),
      total: filtered.length,
    }
  }
  return mockQualityIndicators(query)
}

/** 规则列表 · GET /v1/quality/rules（后端不支持按指标筛选；摘要统计来自并行的全量请求） */
export async function fetchQualityRulePage(query: RuleQuery): Promise<RulePageData> {
  if (!isMockEnabled()) {
    const [page, all] = await Promise.all([
      httpGet<PageData<BackendRuleRow>>('/v1/quality/rules', { params: buildRuleParams(query) }),
      httpGet<PageData<BackendRuleRow>>('/v1/quality/rules', {
        params: { pageNum: 1, pageSize: RULE_LIST_FETCH_SIZE },
      }),
    ])
    const enabled = all.list.filter((row) => row.enabled === 1).length
    const summary: RuleSummary = {
      total: all.total,
      enabled,
      disabled: all.total - enabled,
      lastRunAt: '—',
    }
    return { list: page.list.map(toRule), total: page.total, summary }
  }
  return mockQualityRules(query)
}

/** 规则详情 · 后端未提供详情接口，基于列表行 + 指标清单 + 最近运行记录组装 */
export async function fetchQualityRuleDetail(rule: QualityRule): Promise<RuleDetail> {
  if (!isMockEnabled()) {
    const [metrics, runs] = await Promise.all([
      httpGet<BackendMetricRow[]>('/v1/quality/rules/metrics'),
      httpGet<PageData<BackendRuleRunRow>>(`/v1/quality/rules/${rule.id}/runs`, {
        params: { pageNum: 1, pageSize: 5 },
      }),
    ])
    const metric = metrics.find((item) => item.metric === rule.indicatorCode) ?? null
    return {
      rule,
      indicator: metric ? toIndicator(metric) : null,
      recentRecords: runs.list.map((row) =>
        toRuleRunRecord(row, new Map([[rule.id, rule.name]])),
      ),
    }
  }
  return mockQualityRuleDetail(rule.id)
}

function toBackendRulePayload(payload: RulePayload) {
  return {
    name: payload.name.trim(),
    severity: LEVEL_TO_SEVERITY[payload.level],
    condition: {
      metric: payload.indicatorCode,
      operator: payload.operator,
      value: payload.threshold,
    },
    remark: payload.description,
  }
}

/** 新增规则 · POST /v1/quality/rules（standardId 前端表单未涉及，暂不上报） */
export async function createQualityRule(payload: RulePayload): Promise<QualityRule> {
  if (!isMockEnabled()) {
    const row = await httpPost<BackendRuleRow>('/v1/quality/rules', toBackendRulePayload(payload))
    return toRule(row)
  }
  return mockCreateQualityRule(payload)
}

/** 修改规则 · PUT /v1/quality/rules/{id} */
export async function updateQualityRule(
  id: number,
  payload: RulePayload,
): Promise<QualityRule> {
  if (!isMockEnabled()) {
    const row = await httpPut<BackendRuleRow>(
      `/v1/quality/rules/${id}`,
      toBackendRulePayload(payload),
    )
    return toRule(row)
  }
  return mockUpdateQualityRule(id, payload)
}

/** 规则启停 · PUT /v1/quality/rules/{id}/enabled */
export async function updateQualityRuleEnabled(
  id: number,
  status: RuleStatus,
): Promise<QualityRule> {
  if (!isMockEnabled()) {
    const row = await httpPut<BackendRuleRow>(`/v1/quality/rules/${id}/enabled`, {
      enabled: status === 'enabled' ? 1 : 0,
    })
    return toRule(row)
  }
  return mockUpdateQualityRuleStatus(id, status)
}

/** 规则试跑 · POST /v1/quality/rules/{id}/dry-run */
export async function testQualityRule(id: number): Promise<RuleTestResult> {
  if (!isMockEnabled()) {
    const result = await httpPost<BackendRunResult>(`/v1/quality/rules/${id}/dry-run`)
    return toTestResult(result)
  }
  return mockTestQualityRule(id)
}

/** 手动执行 · POST /v1/quality/rules/{id}/execute */
export async function executeQualityRule(id: number): Promise<RuleRunRecord> {
  if (!isMockEnabled()) {
    const result = await httpPost<BackendRunResult>(`/v1/quality/rules/${id}/execute`)
    return {
      id: '',
      ruleId: result.ruleId,
      ruleName: '',
      trigger: 'manual',
      status: result.status === 'FAILED' ? 'failed' : 'success',
      checkedCount: 0,
      matchedCount: result.matched ? 1 : 0,
      elapsedMs: 0,
      startedAt: formatDate(new Date()),
      operator: '',
      samples: [],
    }
  }
  return mockRunQualityRule(id)
}

/**
 * 运行记录列表 · 后端仅提供单规则运行记录接口（GET /v1/quality/rules/{id}/runs），
 * 跨规则列表在前端合并各规则记录后统一排序、筛选与分页。
 */
export async function fetchQualityRuleRuns(query: RuleRunQuery): Promise<RuleRunPageData> {
  if (!isMockEnabled()) {
    const rulesPage = await httpGet<PageData<BackendRuleRow>>('/v1/quality/rules', {
      params: { pageNum: 1, pageSize: RULE_LIST_FETCH_SIZE },
    })
    const targets = query.ruleId
      ? rulesPage.list.filter((row) => row.id === query.ruleId)
      : rulesPage.list
    const ruleNames = new Map(rulesPage.list.map((row) => [row.id, row.name]))
    const settled = await Promise.allSettled(
      targets.map((row) =>
        httpGet<PageData<BackendRuleRunRow>>(`/v1/quality/rules/${row.id}/runs`, {
          params: { pageNum: 1, pageSize: RULE_RUN_FETCH_SIZE },
        }),
      ),
    )
    const records = settled
      .flatMap((item) => (item.status === 'fulfilled' ? item.value.list : []))
      .map((row) => toRuleRunRecord(row, ruleNames))
      .sort((a, b) => b.startedAt.localeCompare(a.startedAt))
    const keyword = (query.keyword ?? '').trim().toLowerCase()
    const filtered = records.filter((record) => {
      if (keyword && !record.ruleName.toLowerCase().includes(keyword)) {
        return false
      }
      if (query.status && record.status !== query.status) {
        return false
      }
      return true
    })
    return {
      list: filtered.slice(
        (query.pageNum - 1) * query.pageSize,
        query.pageNum * query.pageSize,
      ),
      total: filtered.length,
    }
  }
  return mockQualityRuleRuns(query)
}

/** 运行记录详情 · 后端未提供记录详情接口，直接返回列表行 */
export async function fetchQualityRuleRunDetail(record: RuleRunRecord): Promise<RuleRunRecord> {
  if (!isMockEnabled()) {
    return record
  }
  return mockQualityRuleRunDetail(record.id)
}
