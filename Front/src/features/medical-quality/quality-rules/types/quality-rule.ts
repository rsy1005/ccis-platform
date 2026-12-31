/** 规则启停状态 */
export type RuleStatus = 'enabled' | 'disabled'

/** 规则级别 */
export type RuleLevel = 'level1' | 'level2' | 'level3'

/** 条件运算符 */
export type RuleOperator = 'gt' | 'gte' | 'lt' | 'lte' | 'eq' | 'neq'

/** 统计窗口 */
export type RuleWindow = '24h' | '7d' | '30d' | 'cycle'

/** 指标分类 */
export type IndicatorCategory = 'timeliness' | 'safety' | 'completeness' | 'efficiency' | 'other'

/** 执行触发方式 */
export type RunTrigger = 'manual' | 'schedule'

/** 执行状态 */
export type RunStatus = 'success' | 'partial' | 'failed'

/** 质控指标 */
export interface QualityIndicator {
  code: string
  name: string
  category: IndicatorCategory
  /** 数据来源 */
  source: string
  unit: string
  description: string
  enabled: boolean
}

/** 质控规则 */
export interface QualityRule {
  id: number
  code: string
  name: string
  indicatorCode: string
  indicatorName: string
  level: RuleLevel
  operator: RuleOperator
  threshold: number
  window: RuleWindow
  /** 适用范围，如全院、具体科室、基层机构 */
  scope: string
  status: RuleStatus
  description: string
  updatedAt: string
  updatedBy: string
  lastRunAt: string
  /** 最近一次匹配数 */
  matchCount: number
}

/** 规则列表查询 */
export interface RuleQuery {
  pageNum: number
  pageSize: number
  keyword?: string
  status?: RuleStatus | ''
  indicatorCode?: string | ''
}

/** 规则统计摘要 */
export interface RuleSummary {
  total: number
  enabled: number
  disabled: number
  lastRunAt: string
}

/** 规则列表响应 */
export interface RulePageData {
  list: QualityRule[]
  total: number
  summary: RuleSummary
}

/** 规则新增 / 修改入参 */
export interface RulePayload {
  name: string
  indicatorCode: string
  level: RuleLevel
  operator: RuleOperator
  threshold: number
  window: RuleWindow
  scope: string
  description: string
}

/** 试跑命中样本 */
export interface RuleSample {
  id: string
  patientName: string
  department: string
  value: number
  unit: string
  occurredAt: string
}

/** 规则试跑结果 */
export interface RuleTestResult {
  ruleId: number
  ruleName: string
  checkedCount: number
  matchedCount: number
  elapsedMs: number
  evaluatedAt: string
  samples: RuleSample[]
}

/** 规则执行记录 */
export interface RuleRunRecord {
  id: string
  ruleId: number
  ruleName: string
  trigger: RunTrigger
  status: RunStatus
  checkedCount: number
  matchedCount: number
  elapsedMs: number
  startedAt: string
  operator: string
  samples: RuleSample[]
}

/** 运行记录查询 */
export interface RuleRunQuery {
  pageNum: number
  pageSize: number
  keyword?: string
  ruleId?: number | ''
  status?: RunStatus | ''
}

/** 运行记录列表响应 */
export interface RuleRunPageData {
  list: RuleRunRecord[]
  total: number
}

/** 规则详情 */
export interface RuleDetail {
  rule: QualityRule
  indicator: QualityIndicator | null
  recentRecords: RuleRunRecord[]
}

/** 指标查询 */
export interface IndicatorQuery {
  pageNum: number
  pageSize: number
  keyword?: string
  category?: IndicatorCategory | ''
}

/** 指标列表响应 */
export interface IndicatorPageData {
  list: QualityIndicator[]
  total: number
}
