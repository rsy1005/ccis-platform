import type {
  IndicatorPageData,
  IndicatorQuery,
  QualityIndicator,
  QualityRule,
  RuleDetail,
  RulePageData,
  RulePayload,
  RuleQuery,
  RuleRunPageData,
  RuleRunQuery,
  RuleRunRecord,
  RuleSample,
  RuleSummary,
  RuleTestResult,
} from '@/features/medical-quality/quality-rules/types/quality-rule'
import { mockDelay } from '@/mocks/mock-delay'
import { INDICATORS } from '@/mocks/quality-rule-indicators'

const RULES: QualityRule[] = [
  {
    id: 1,
    code: 'R-001',
    name: '卒中 CT 启动超时预警',
    indicatorCode: 'IND_CT',
    indicatorName: '到院至 CT 开始时长',
    level: 'level2',
    operator: 'gt',
    threshold: 25,
    window: '24h',
    scope: '神经内科',
    status: 'enabled',
    description: '卒中患者到院至 CT 开始超过 25 分钟时触发质控预警。',
    updatedAt: '2026/10/12 09:10',
    updatedBy: '质控科',
    lastRunAt: '2026/10/28 08:00',
    matchCount: 3,
  },
  {
    id: 2,
    code: 'R-002',
    name: '胸痛门球时间超时预警',
    indicatorCode: 'IND_D2B',
    indicatorName: '门球时间',
    level: 'level1',
    operator: 'gt',
    threshold: 90,
    window: '24h',
    scope: '急诊科',
    status: 'enabled',
    description: '胸痛患者门球时间超过 90 分钟时触发严重级别预警。',
    updatedAt: '2026/10/9 14:20',
    updatedBy: '质控科',
    lastRunAt: '2026/10/28 08:05',
    matchCount: 2,
  },
  {
    id: 3,
    code: 'R-003',
    name: '术前抗菌药物时机不规范',
    indicatorCode: 'IND_ANTIBIOTIC',
    indicatorName: '术前预防用药时机',
    level: 'level2',
    operator: 'gt',
    threshold: 60,
    window: '30d',
    scope: '全院',
    status: 'enabled',
    description: '术前预防用药距切皮超过 60 分钟或未在切皮前给药时触发。',
    updatedAt: '2026/9/30 10:40',
    updatedBy: '药学部',
    lastRunAt: '2026/10/28 08:10',
    matchCount: 4,
  },
  {
    id: 4,
    code: 'R-004',
    name: '手卫生依从率偏低',
    indicatorCode: 'IND_HAND',
    indicatorName: '手卫生依从率',
    level: 'level3',
    operator: 'lt',
    threshold: 85,
    window: '7d',
    scope: '全院',
    status: 'enabled',
    description: '近 7 天手卫生依从率低于 85% 时触发提醒。',
    updatedAt: '2026/9/26 16:00',
    updatedBy: '院感科',
    lastRunAt: '2026/10/28 08:15',
    matchCount: 5,
  },
  {
    id: 5,
    code: 'R-005',
    name: '病历关键字段缺失',
    indicatorCode: 'IND_RECORD',
    indicatorName: '病历关键字段完整率',
    level: 'level2',
    operator: 'lt',
    threshold: 95,
    window: '7d',
    scope: '全院',
    status: 'disabled',
    description: '病历关键字段完整率低于 95% 时生成整改问题。',
    updatedAt: '2026/9/20 11:30',
    updatedBy: '病案室',
    lastRunAt: '—',
    matchCount: 0,
  },
  {
    id: 6,
    code: 'R-006',
    name: '危急值处置超时',
    indicatorCode: 'IND_CRITICAL',
    indicatorName: '危急值处置及时率',
    level: 'level1',
    operator: 'lt',
    threshold: 90,
    window: '24h',
    scope: '全院',
    status: 'enabled',
    description: '危急值 30 分钟内处置率低于 90% 时触发预警。',
    updatedAt: '2026/10/6 08:50',
    updatedBy: '医务科',
    lastRunAt: '2026/10/28 08:20',
    matchCount: 1,
  },
  {
    id: 7,
    code: 'R-007',
    name: '基层上报响应超时',
    indicatorCode: 'IND_TRANSFER',
    indicatorName: '基层上报响应时长',
    level: 'level3',
    operator: 'gt',
    threshold: 15,
    window: '7d',
    scope: '基层机构',
    status: 'disabled',
    description: '基层上报后接收机构超过 15 分钟未反馈时触发提醒。',
    updatedAt: '2026/9/16 09:40',
    updatedBy: '区域协同办',
    lastRunAt: '—',
    matchCount: 0,
  },
]

const MATCH_COUNTS: Record<number, number> = {
  1: 3,
  2: 2,
  3: 4,
  4: 5,
  5: 0,
  6: 1,
  7: 0,
}

const SAMPLE_PATIENTS = [
  { name: '王建国（演示）', department: '急诊科' },
  { name: '李秀兰（演示）', department: '神经内科' },
  { name: '张德明（演示）', department: '心血管内科' },
  { name: '陈晓红（演示）', department: '重症医学科' },
  { name: '刘志强（演示）', department: '呼吸与危重症医学科' },
]

function formatNow(withSeconds = false) {
  const date = new Date()
  const pad = (value: number) => String(value).padStart(2, '0')
  const base = `${date.getFullYear()}/${date.getMonth() + 1}/${date.getDate()} ${pad(date.getHours())}:${pad(date.getMinutes())}`
  return withSeconds ? `${base}:${pad(date.getSeconds())}` : base
}

function clone<T>(value: T): T {
  return JSON.parse(JSON.stringify(value)) as T
}

function indicatorOf(code: string) {
  return INDICATORS.find((item) => item.code === code) ?? null
}

function operatorValue(rule: QualityRule, index: number) {
  if (rule.operator === 'lt' || rule.operator === 'lte') {
    return Number((rule.threshold - (index + 1) * 2).toFixed(1))
  }
  return Number((rule.threshold + (index + 1) * 2).toFixed(1))
}

function buildSamples(rule: QualityRule, count: number): RuleSample[] {
  const indicator = indicatorOf(rule.indicatorCode)
  const unit = indicator?.unit ?? ''
  return SAMPLE_PATIENTS.slice(0, Math.min(count, SAMPLE_PATIENTS.length)).map(
    (patient, index) => ({
      id: `S${rule.id}${String(index + 1).padStart(2, '0')}`,
      patientName: patient.name,
      department: rule.scope === '全院' ? patient.department : rule.scope,
      value: operatorValue(rule, index),
      unit,
      occurredAt: `2026/10/28 ${String(7 + index).padStart(2, '0')}:${String(10 + index * 5).padStart(2, '0')}`,
    }),
  )
}

const RUNS: RuleRunRecord[] = [
  {
    id: 'RUN20261028006',
    ruleId: 4,
    ruleName: '手卫生依从率偏低',
    trigger: 'schedule',
    status: 'success',
    checkedCount: 36,
    matchedCount: 5,
    elapsedMs: 812,
    startedAt: '2026/10/28 08:15',
    operator: '系统定时任务',
    samples: buildSamples(RULES[3], 5),
  },
  {
    id: 'RUN20261028005',
    ruleId: 3,
    ruleName: '术前抗菌药物时机不规范',
    trigger: 'schedule',
    status: 'partial',
    checkedCount: 210,
    matchedCount: 4,
    elapsedMs: 1240,
    startedAt: '2026/10/28 08:10',
    operator: '系统定时任务',
    samples: buildSamples(RULES[2], 4),
  },
  {
    id: 'RUN20261028004',
    ruleId: 2,
    ruleName: '胸痛门球时间超时预警',
    trigger: 'schedule',
    status: 'success',
    checkedCount: 64,
    matchedCount: 2,
    elapsedMs: 436,
    startedAt: '2026/10/28 08:05',
    operator: '系统定时任务',
    samples: buildSamples(RULES[1], 2),
  },
  {
    id: 'RUN20261028003',
    ruleId: 1,
    ruleName: '卒中 CT 启动超时预警',
    trigger: 'schedule',
    status: 'success',
    checkedCount: 128,
    matchedCount: 3,
    elapsedMs: 528,
    startedAt: '2026/10/28 08:00',
    operator: '系统定时任务',
    samples: buildSamples(RULES[0], 3),
  },
  {
    id: 'RUN20261028002',
    ruleId: 6,
    ruleName: '危急值处置超时',
    trigger: 'schedule',
    status: 'success',
    checkedCount: 300,
    matchedCount: 1,
    elapsedMs: 967,
    startedAt: '2026/10/28 08:20',
    operator: '系统定时任务',
    samples: buildSamples(RULES[5], 1),
  },
  {
    id: 'RUN20261027001',
    ruleId: 3,
    ruleName: '术前抗菌药物时机不规范',
    trigger: 'manual',
    status: 'success',
    checkedCount: 180,
    matchedCount: 4,
    elapsedMs: 1105,
    startedAt: '2026/10/27 15:20',
    operator: '张敏（演示）',
    samples: buildSamples(RULES[2], 4),
  },
]

let ruleSequence = 8
let runSequence = 7

function buildRuleSummary(): RuleSummary {
  const latest =
    RUNS.map((record) => record.startedAt)
      .sort()
      .at(-1) ?? '—'
  return {
    total: RULES.length,
    enabled: RULES.filter((rule) => rule.status === 'enabled').length,
    disabled: RULES.filter((rule) => rule.status === 'disabled').length,
    lastRunAt: latest,
  }
}

/** 指标清单 · GET /qc/indicators */
export async function mockQualityIndicators(query: IndicatorQuery): Promise<IndicatorPageData> {
  await mockDelay(180)
  const keyword = (query.keyword ?? '').trim().toLowerCase()
  const filtered = INDICATORS.filter((indicator) => {
    if (keyword) {
      const text = `${indicator.code} ${indicator.name} ${indicator.source}`.toLowerCase()
      if (!text.includes(keyword)) {
        return false
      }
    }
    if (query.category && indicator.category !== query.category) {
      return false
    }
    return true
  })
  const start = (query.pageNum - 1) * query.pageSize
  return {
    list: clone(filtered.slice(start, start + query.pageSize)),
    total: filtered.length,
  }
}

/** 规则表单可选指标 · 全量 */
export async function mockQualityIndicatorOptions(): Promise<QualityIndicator[]> {
  await mockDelay(120)
  return clone(INDICATORS)
}

/** 规则列表 · GET /qc/rules */
export async function mockQualityRules(query: RuleQuery): Promise<RulePageData> {
  await mockDelay(180)
  const keyword = (query.keyword ?? '').trim().toLowerCase()
  const filtered = RULES.filter((rule) => {
    if (keyword) {
      const text = `${rule.code} ${rule.name} ${rule.indicatorName} ${rule.scope}`.toLowerCase()
      if (!text.includes(keyword)) {
        return false
      }
    }
    if (query.status && rule.status !== query.status) {
      return false
    }
    if (query.indicatorCode && rule.indicatorCode !== query.indicatorCode) {
      return false
    }
    return true
  })
  const start = (query.pageNum - 1) * query.pageSize
  return {
    list: clone(filtered.slice(start, start + query.pageSize)),
    total: filtered.length,
    summary: buildRuleSummary(),
  }
}

/** 规则详情 · GET /qc/rules/{id} */
export async function mockQualityRuleDetail(id: number): Promise<RuleDetail> {
  await mockDelay(150)
  const rule = RULES.find((item) => item.id === id)
  if (!rule) {
    throw new Error('质控规则不存在')
  }
  return {
    rule: clone(rule),
    indicator: clone(indicatorOf(rule.indicatorCode)),
    recentRecords: clone(
      RUNS.filter((record) => record.ruleId === id)
        .sort((a, b) => b.startedAt.localeCompare(a.startedAt))
        .slice(0, 5),
    ),
  }
}

function validateRulePayload(payload: RulePayload) {
  if (!payload.name.trim()) {
    throw new Error('请填写规则名称')
  }
  const indicator = indicatorOf(payload.indicatorCode)
  if (!indicator) {
    throw new Error('请选择质控指标')
  }
  if (!Number.isFinite(payload.threshold) || payload.threshold < 0) {
    throw new Error('触发条件值必须为不小于 0 的数字')
  }
  if (!payload.scope.trim()) {
    throw new Error('请填写适用范围')
  }
  return indicator
}

/** 新增规则 · POST /qc/rules */
export async function mockCreateQualityRule(payload: RulePayload): Promise<QualityRule> {
  await mockDelay(200)
  const indicator = validateRulePayload(payload)
  if (RULES.some((rule) => rule.name === payload.name.trim())) {
    throw new Error('规则名称已存在')
  }
  const id = ruleSequence
  ruleSequence += 1
  const rule: QualityRule = {
    id,
    code: `R-${String(id).padStart(3, '0')}`,
    name: payload.name.trim(),
    indicatorCode: indicator.code,
    indicatorName: indicator.name,
    level: payload.level,
    operator: payload.operator,
    threshold: payload.threshold,
    window: payload.window,
    scope: payload.scope.trim(),
    status: 'enabled',
    description: payload.description.trim(),
    updatedAt: formatNow(),
    updatedBy: '当前用户（演示）',
    lastRunAt: '—',
    matchCount: 0,
  }
  RULES.unshift(rule)
  return clone(rule)
}

/** 修改规则 · PUT /qc/rules/{id} */
export async function mockUpdateQualityRule(
  id: number,
  payload: RulePayload,
): Promise<QualityRule> {
  await mockDelay(200)
  const rule = RULES.find((item) => item.id === id)
  if (!rule) {
    throw new Error('质控规则不存在')
  }
  const indicator = validateRulePayload(payload)
  if (RULES.some((item) => item.id !== id && item.name === payload.name.trim())) {
    throw new Error('规则名称已存在')
  }
  rule.name = payload.name.trim()
  rule.indicatorCode = indicator.code
  rule.indicatorName = indicator.name
  rule.level = payload.level
  rule.operator = payload.operator
  rule.threshold = payload.threshold
  rule.window = payload.window
  rule.scope = payload.scope.trim()
  rule.description = payload.description.trim()
  rule.updatedAt = formatNow()
  rule.updatedBy = '当前用户（演示）'
  return clone(rule)
}

/** 规则启停 · PUT /qc/rules/{id}/status */
export async function mockUpdateQualityRuleStatus(
  id: number,
  status: QualityRule['status'],
): Promise<QualityRule> {
  await mockDelay(160)
  const rule = RULES.find((item) => item.id === id)
  if (!rule) {
    throw new Error('质控规则不存在')
  }
  rule.status = status
  rule.updatedAt = formatNow()
  rule.updatedBy = '当前用户（演示）'
  return clone(rule)
}

/** 规则试跑 · POST /qc/rules/{id}/test */
export async function mockTestQualityRule(id: number): Promise<RuleTestResult> {
  await mockDelay(260)
  const rule = RULES.find((item) => item.id === id)
  if (!rule) {
    throw new Error('质控规则不存在')
  }
  const matchedCount = MATCH_COUNTS[id] ?? 0
  return {
    ruleId: id,
    ruleName: rule.name,
    checkedCount: 120 + id * 20,
    matchedCount,
    elapsedMs: 520 + id * 43,
    evaluatedAt: formatNow(true),
    samples: buildSamples(rule, matchedCount),
  }
}

/** 手动执行 · POST /qc/rules/{id}/run */
export async function mockRunQualityRule(id: number): Promise<RuleRunRecord> {
  await mockDelay(300)
  const rule = RULES.find((item) => item.id === id)
  if (!rule) {
    throw new Error('质控规则不存在')
  }
  if (rule.status !== 'enabled') {
    throw new Error('规则已停用，请先启用后再执行')
  }
  const matchedCount = MATCH_COUNTS[id] ?? 0
  const checkedCount = 120 + id * 20
  const record: RuleRunRecord = {
    id: `RUN${formatNow().replace(/\D/g, '').slice(0, 8)}${String(runSequence).padStart(2, '0')}`,
    ruleId: rule.id,
    ruleName: rule.name,
    trigger: 'manual',
    status: 'success',
    checkedCount,
    matchedCount,
    elapsedMs: 680 + id * 51,
    startedAt: formatNow(),
    operator: '当前用户（演示）',
    samples: buildSamples(rule, matchedCount),
  }
  runSequence += 1
  RUNS.unshift(record)
  rule.lastRunAt = record.startedAt
  rule.matchCount = matchedCount
  return clone(record)
}

/** 运行记录列表 · GET /qc/rules/records */
export async function mockQualityRuleRuns(query: RuleRunQuery): Promise<RuleRunPageData> {
  await mockDelay(180)
  const keyword = (query.keyword ?? '').trim().toLowerCase()
  const filtered = RUNS.filter((record) => {
    if (keyword && !record.ruleName.toLowerCase().includes(keyword)) {
      return false
    }
    if (query.ruleId && record.ruleId !== query.ruleId) {
      return false
    }
    if (query.status && record.status !== query.status) {
      return false
    }
    return true
  }).sort((a, b) => b.startedAt.localeCompare(a.startedAt))
  const start = (query.pageNum - 1) * query.pageSize
  return {
    list: clone(filtered.slice(start, start + query.pageSize)),
    total: filtered.length,
  }
}

/** 运行记录详情 · GET /qc/rule-records/{id} */
export async function mockQualityRuleRunDetail(id: string): Promise<RuleRunRecord> {
  await mockDelay(140)
  const record = RUNS.find((item) => item.id === id)
  if (!record) {
    throw new Error('运行记录不存在')
  }
  return clone(record)
}
