import type {
  WarningActionKey,
  WarningActionResponse,
  WarningAgeBucket,
  WarningAnalysisCategory,
  WarningDashboardData,
  WarningDeptRankItem,
  WarningFilterState,
  WarningFunnelStep,
  WarningIndicatorMatrix,
  WarningKpiItem,
  WarningLedgerDetail,
  WarningLedgerFilter,
  WarningLedgerRow,
  WarningPatientAnalysis,
  WarningScope,
  WarningSeverity,
  WarningStatusKey,
  WarningTrendPoint,
} from '@/features/hospital-warning/warning-overview/types/warning-overview'
import type { PageData, PageQuery } from '@/shared/types/page-result'
import { WARNING_ACTION_LABELS } from '@/features/hospital-warning/warning-overview/constants/warning-theme'
import {
  mockWarningAction,
  mockWarningDetail,
  mockWarningFunnel,
  mockWarningLedger,
} from '@/mocks/warning-ledger-mock'
import { mockWarningDashboard } from '@/mocks/warning-overview-dashboard-mock'
import {
  mockWarningDepartments,
  mockWarningKpis,
  mockWarningSeverityOptions,
  mockWarningTrend,
} from '@/mocks/warning-overview-mock'
import { isMockEnabled } from '@/utils/env'
import { formatDate } from '@/utils/format-date'
import { httpGet, httpPost } from '@/utils/request'

export type { WarningLedgerFilter, WarningLedgerRow }

/** 筛选栏选项（科室名单 + 等级选项） */
export interface WarningFilterOptions {
  departments: readonly string[]
  severity: readonly { value: string; label: string }[]
}

/** 预警总览一次性数据包：仪表盘区块 + KPI + 趋势 + 闭环漏斗 */
export interface WarningOverviewPackage {
  dashboard: WarningDashboardData
  kpis: WarningKpiItem[]
  trend: WarningTrendPoint[]
  funnel: WarningFunnelStep[]
}

/* ---------- 后端 DTO（字段以《院内预警模块接口文档》为准） ---------- */

/** GET /v1/warnings 台账行（后端契约） */
interface LedgerRowDto {
  id: string
  warningNo: string
  severity: string | null
  category: string | null
  warningName: string
  patientId: string | null
  patientName: string | null
  gender: string | null
  age: number | null
  orgName: string | null
  deptId: string | null
  deptName: string | null
  bedNo: string | null
  triggerMetric: string | null
  status: string | null
  handlerName: string | null
  triggeredAt: string | null
  handledAt: string | null
  version: number
}

/** GET /v1/warnings/{id} 详情（后端契约） */
interface WarningDetailDto extends LedgerRowDto {
  description: string | null
  triggerValue: string | null
  threshold: string | null
  patient: {
    patientId: string | null
    patientNo: string | null
    name: string | null
    gender: string | null
    age: number | null
    bedNo: string | null
  }
  timeline: Array<{
    action: string
    fromStatus: string | null
    toStatus: string | null
    operatorName: string | null
    content: string | null
    occurredAt: string | null
  }>
}

/** POST /v1/warnings/{id}/actions 返回（后端契约） */
interface WarningActionDto {
  id: string
  warningNo: string
  action: string
  status: string | null
  handlerName: string | null
  handledAt: string | null
  version: number
  updatedAt: string | null
}

/** GET /v1/warnings/overview（后端契约） */
interface WarningOverviewDto {
  periodLabel: string
  kpis: {
    total: number
    critical: number
    pending: number
    handledRate: number
    delta: { total: number; critical: number; pending: number; handledRate: number }
  }
  trend: Array<{ date: string; total: number; critical: number; handled: number }>
  departmentDistribution: Array<{
    deptId: string
    deptName: string | null
    total: number
    pending: number
    critical: number
    handledRate: number
  }>
  screening: {
    monitoredCount: number
    triggeredCount: number
    confirmedCount: number
    categoryHits: Array<{ category: string; count: number }>
  }
  closureFunnel: { triggered: number; acknowledged: number; processing: number; closed: number }
  updatedAt: string
}

/** GET /v1/warnings/departments 行（后端契约） */
interface DepartmentSummaryDto {
  deptId: string
  deptName: string | null
  total: number
  pending: number
  processing: number
  closed: number
  overdue: number
}

/* ---------- 枚举映射（后端英文码 ↔ 页面展示键，唯一出口） ---------- */

const SEVERITY_MAP: Record<string, WarningSeverity> = {
  CRITICAL: 'critical',
  MAJOR: 'major',
  MINOR: 'minor',
}

const STATUS_MAP: Record<string, WarningStatusKey> = {
  PENDING: 'pending',
  PROCESSING: 'processing',
  HANDLED: 'closed',
  IGNORED: 'ignored',
}

/** 页面动作键 → 后端 action 编码（以 WarningActionService 实现为准，不得虚构） */
const ACTION_CODE_MAP: Record<WarningActionKey, string> = {
  confirm: 'ACKNOWLEDGE',
  process: 'PROCESS',
  close: 'CLOSE',
  escalate: 'ESCALATE',
  ignore: 'IGNORE',
}

/** 后端 action 编码 → 页面动作键（用于取动作中文名） */
const ACTION_KEY_BY_CODE: Record<string, WarningActionKey> = {
  ACKNOWLEDGE: 'confirm',
  PROCESS: 'process',
  CLOSE: 'close',
  ESCALATE: 'escalate',
  IGNORE: 'ignore',
}

/** 后端时间线动作 → 页面文案 */
const TIMELINE_ACTION_LABELS: Record<string, string> = {
  ACKNOWLEDGE: '确认预警',
  PROCESS: '开始处理',
  CLOSE: '闭环',
  ESCALATE: '升级',
  IGNORE: '忽略',
}

const CATEGORY_LABELS: Record<string, string> = {
  LAB_CRITICAL: '检验危急值',
  VASOACTIVE: '血管活性药物',
  VITAL_NEWS: '体征 / NEWS 预警',
  OTHER: '其他',
}

const CATEGORY_TONES: WarningAnalysisCategory['tone'][] = ['danger', 'warning', 'primary', 'info']

/** 科室名 → 科室 ID 索引：真实模式下按科室名筛选时换算成 deptId 下发 */
let departmentIndex: Map<string, string> = new Map()

function toSeverity(value: string | null): WarningSeverity {
  return (value !== null && SEVERITY_MAP[value]) || 'minor'
}

function toStatusKey(value: string | null): WarningStatusKey {
  return (value !== null && STATUS_MAP[value]) || 'pending'
}

/** 台账行 DTO → 页面行（组件类型不动，差异在 api 层归一） */
function toLedgerRow(dto: LedgerRowDto): WarningLedgerRow {
  return {
    id: dto.id,
    patientId: dto.patientId !== null ? Number(dto.patientId) : 0,
    patientName: dto.patientName ?? '未知患者',
    departmentKey: dto.deptId ?? '',
    departmentName: dto.deptName ?? '—',
    severity: toSeverity(dto.severity),
    indicator: dto.triggerMetric ?? dto.warningName,
    summary: dto.warningName,
    status: toStatusKey(dto.status),
    createdAt: dto.triggeredAt ?? '',
    owner: dto.handlerName ?? '未分配',
    handledAt: dto.handledAt,
  }
}

/** 预警台账 · GET /v1/warnings（服务端分页与筛选） */
export async function fetchWarningLedger(
  query: PageQuery & WarningLedgerFilter,
): Promise<PageData<WarningLedgerRow>> {
  if (!isMockEnabled()) {
    const params: Record<string, number | string> = {
      pageNum: query.pageNum,
      pageSize: query.pageSize,
    }
    // 真实模式下按科室名筛选：换算成 deptId 下发；空筛选不下发
    const deptId = query.department ? departmentIndex.get(query.department) : undefined
    if (deptId) {
      params.deptId = deptId
    }
    if (query.severity) {
      params.severity = query.severity.toUpperCase()
    }
    const data = await httpGet<{ pageNum: number; pageSize: number; total: number; list: LedgerRowDto[] }>(
      '/v1/warnings',
      { params },
    )
    return { list: (data.list ?? []).map(toLedgerRow), total: data.total ?? 0 }
  }
  return mockWarningLedger(query)
}

/** GIS 大屏等场景的简要台账行（首页少量数据，不分页） */
export async function fetchWarningLedgerRows(): Promise<WarningLedgerRow[]> {
  const page = await fetchWarningLedger({ pageNum: 1, pageSize: 6, department: '', severity: '' })
  return page.list
}

/** 预警详情 · GET /v1/warnings/{id}（详情单独请求，不复用列表字段） */
export async function fetchWarningDetail(id: string): Promise<WarningLedgerDetail> {
  if (!isMockEnabled()) {
    const dto = await httpGet<WarningDetailDto>(`/v1/warnings/${id}`)
    return {
      ...toLedgerRow(dto),
      // 后端详情未提供 NEWS 与五项体征，置空不伪造
      news: null,
      vitals: { respiration: null, spo2: null, heartRate: null, temperature: null, systolic: null },
      timeline: (dto.timeline ?? []).map((item) => ({
        time: item.occurredAt ?? '',
        text: item.content
          ? `${TIMELINE_ACTION_LABELS[item.action] ?? item.action}：${item.content}`
          : (TIMELINE_ACTION_LABELS[item.action] ?? item.action),
        tone: item.action === 'CLOSE' ? 'success' : 'danger',
      })),
    }
  }
  return mockWarningDetail(id)
}

/** 处置动作 · POST /v1/warnings/{id}/actions（version 乐观锁，先取详情再提交） */
export async function submitWarningAction(
  id: string,
  action: WarningActionKey,
): Promise<WarningActionResponse> {
  if (!isMockEnabled()) {
    const detail = await httpGet<WarningDetailDto>(`/v1/warnings/${id}`)
    const result = await httpPost<WarningActionDto>(`/v1/warnings/${id}/actions`, {
      action: ACTION_CODE_MAP[action],
      // 后端约定：忽略动作必须填写原因；此处先传空说明，页面后续补充原因输入
      content: '',
      version: detail.version,
    })
    return {
      id: result.id,
      status: toStatusKey(result.status),
      handledAt: result.handledAt,
      owner: result.handlerName ?? '未分配',
      actionLabel: WARNING_ACTION_LABELS[ACTION_KEY_BY_CODE[result.action] ?? action],
      time: result.updatedAt ?? formatDate(new Date()),
    }
  }
  return mockWarningAction(id, action)
}

/** 预警总览 · GET /v1/warnings/overview + 组装仪表盘区块 */
export async function fetchWarningOverview(
  filter: WarningFilterState,
): Promise<WarningOverviewPackage> {
  if (!isMockEnabled()) {
    const params: Record<string, string> = { period: filter.range }
    if (filter.department) {
      const deptId = departmentIndex.get(filter.department)
      if (deptId) {
        params.deptId = deptId
      }
    }
    if (filter.severity) {
      params.severity = filter.severity.toUpperCase()
    }
    const overview = await httpGet<WarningOverviewDto>('/v1/warnings/overview', { params })
    const packageData = assembleOverview(overview)
    // 记录科室名 → deptId 索引，供后续筛选换算
    departmentIndex = new Map(
      overview.departmentDistribution
        .filter((item) => item.deptName !== null)
        .map((item) => [item.deptName as string, item.deptId]),
    )
    return packageData
  }

  const [kpiData, trendData, dashboardData, funnelData] = await Promise.all([
    mockWarningKpis(),
    mockWarningTrend(),
    mockWarningDashboard(),
    mockWarningFunnel(),
  ])
  return { dashboard: dashboardData, kpis: kpiData, trend: trendData, funnel: funnelData }
}

/** 总览聚合 → 仪表盘数据包（后端缺失维度置空数组，不伪造） */
function assembleOverview(overview: WarningOverviewDto): WarningOverviewPackage {
  const kpis: WarningKpiItem[] = [
    {
      key: 'total',
      label: '预警总数',
      value: overview.kpis.total,
      unit: '条',
      delta: overview.kpis.delta.total,
      tone: 'primary',
      hint: `${overview.periodLabel}新增预警`,
    },
    {
      key: 'critical',
      label: '高危预警',
      value: overview.kpis.critical,
      unit: '条',
      delta: overview.kpis.delta.critical,
      tone: 'danger',
      hint: '高危等级预警数',
    },
    {
      key: 'pending',
      label: '待处置',
      value: overview.kpis.pending,
      unit: '条',
      delta: overview.kpis.delta.pending,
      tone: 'warning',
      hint: '当前待处置预警数',
    },
    {
      key: 'handledRate',
      label: '处置闭环率',
      value: Math.round(overview.kpis.handledRate * 100),
      unit: '%',
      delta: Math.round(overview.kpis.delta.handledRate * 100),
      tone: 'success',
      hint: '已闭环 / 已忽略占比',
    },
  ]

  const trend: WarningTrendPoint[] = (overview.trend ?? []).map((point) => ({
    label: point.date.slice(5),
    total: point.total,
    critical: point.critical,
    handled: point.handled,
  }))

  const ranking: WarningDeptRankItem[] = (overview.departmentDistribution ?? []).map((item) => ({
    key: item.deptId,
    name: item.deptName ?? '未知科室',
    organization: '—',
    count: item.total,
  }))

  const analysis: WarningAnalysisCategory[] = (overview.screening.categoryHits ?? []).map(
    (hit, index) => ({
      key: hit.category,
      name: CATEGORY_LABELS[hit.category] ?? hit.category,
      patients: hit.count,
      pending: 0,
      tone: CATEGORY_TONES[index % CATEGORY_TONES.length] ?? 'info',
    }),
  )

  const funnelSteps = overview.closureFunnel
  const funnel: WarningFunnelStep[] = [
    { key: 'total', name: '触发预警', value: funnelSteps.triggered },
    { key: 'confirmed', name: '已确认', value: funnelSteps.acknowledged },
    { key: 'handled', name: '处置中', value: funnelSteps.processing },
    { key: 'closed', name: '已闭环', value: funnelSteps.closed },
  ]

  const matrix: WarningIndicatorMatrix = {
    dates: (overview.trend ?? []).slice(-12).map((point) => point.date.slice(5)),
    rows: [
      {
        key: 'critical',
        name: '危急值预警',
        tone: 'danger',
        values: (overview.trend ?? []).slice(-12).map((point) => point.critical),
      },
      {
        key: 'handled',
        name: '已闭环',
        tone: 'success',
        values: (overview.trend ?? []).slice(-12).map((point) => point.handled),
      },
    ],
  }

  const patientAnalysis: WarningPatientAnalysis = {
    total: overview.screening.triggeredCount,
    updatedAt: overview.updatedAt,
    categories: (overview.screening.categoryHits ?? []).map((hit) => ({
      key: hit.category,
      name: CATEGORY_LABELS[hit.category] ?? hit.category,
      value: hit.count,
    })),
  }

  const scope: WarningScope = {
    organizations: 0,
    departments: (overview.departmentDistribution ?? []).length,
    beds: overview.screening.monitoredCount,
    updatedAt: overview.updatedAt.slice(11, 16) || overview.updatedAt,
  }

  const dashboard: WarningDashboardData = {
    // 覆盖范围、今日筛查、处置患者、年龄分布后端暂无对应维度，置空不伪造
    coverage: { departments: [], organizations: [], systems: [] },
    todayStats: [],
    ranking,
    analysis,
    disposal: {
      updatedAt: overview.updatedAt,
      stages: [
        { key: 'high-risk', name: '触发预警', hint: '周期内触发总数', count: funnelSteps.triggered, badge: '触发', tone: 'danger' },
        { key: 'nurse', name: '已确认', hint: '确认进入处置流程', count: funnelSteps.acknowledged, badge: '已确认', tone: 'warning' },
        { key: 'doctor', name: '处理中', hint: '处置进行中', count: funnelSteps.processing, badge: '处理中', tone: 'primary' },
        { key: 'review', name: '已闭环', hint: '处置完成闭环', count: funnelSteps.closed, badge: '已闭环', tone: 'success' },
      ],
      patients: [],
    },
    matrix,
    patientAnalysis,
    ages: [] as WarningAgeBucket[],
    scope,
  }

  return { dashboard, kpis, trend, funnel }
}

/** 筛选栏选项（科室名单 + 等级选项） */
export async function fetchWarningFilterOptions(): Promise<WarningFilterOptions> {
  if (!isMockEnabled()) {
    const rows = await httpGet<DepartmentSummaryDto[]>('/v1/warnings/departments')
    const departments = rows
      .map((row) => row.deptName)
      .filter((name): name is string => name !== null && name !== '')
    return { departments, severity: mockWarningSeverityOptions }
  }
  return { departments: mockWarningDepartments, severity: mockWarningSeverityOptions }
}
