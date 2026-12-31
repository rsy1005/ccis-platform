import type {
  QualityActionKey,
  QualityBoardData,
  QualityIssueActionResponse,
  QualityIssueCreatePayload,
  QualityIssueDetail,
  QualityIssueFilter,
  QualityIssueRow,
  QualityIssueTimelineItem,
  QualitySourceKey,
  QualityStatusKey,
} from '@/features/medical-quality/quality-board/types/quality-board'
import type { PageData, PageQuery } from '@/shared/types/page-result'
import { QUALITY_ACTION_LABELS } from '@/features/medical-quality/quality-board/constants/quality-board-theme'
import {
  mockCreateQualityIssue,
  mockQualityBoard,
  mockQualityIssueAction,
  mockQualityIssueDetail,
  mockQualityIssues,
} from '@/mocks/quality-board-mock'
import { isMockEnabled } from '@/utils/env'
import { formatDate } from '@/utils/format-date'
import { httpGet, httpPost, httpPut } from '@/utils/request'

export type {
  QualityActionKey,
  QualityBoardData,
  QualityIssueActionResponse,
  QualityIssueCreatePayload,
  QualityIssueDetail,
  QualityIssueFilter,
  QualityIssueRow,
  QualityIssueTimelineItem,
  QualitySourceKey,
  QualityStatusKey,
}

/** 后端问题来源枚举 */
type BackendIssueSource = 'MANUAL' | 'RULE'

/** 后端问题状态枚举 */
type BackendIssueStatus = 'PENDING' | 'PROCESSING' | 'RESOLVED' | 'CLOSED'

/** 后端处理日志动作枚举 */
type BackendLogAction = 'CREATE' | 'PROCESS' | 'CLOSE' | 'REOPEN'

/** 后端整改问题行结构（GET /v1/quality/issues 行字段） */
interface BackendIssueRow {
  id: string
  issueNo: string
  title: string
  description: string
  dept: string
  source: BackendIssueSource
  status: BackendIssueStatus
  handler: string
  deadline: string | null
  createdByName: string
  createdAt: string
}

/** 后端整改问题详情（行字段 + 处理日志） */
interface BackendIssueDetail extends BackendIssueRow {
  ruleId: number | null
  processRemark: string | null
  logs: Array<{
    id: number
    action: BackendLogAction
    detail: string
    operator: string
    createdAt: string
  }>
}

/** 后端统计概览结构（GET /v1/quality/statistics/overview） */
interface BackendOverview {
  totalIssues: number
  openIssues: number
  resolvedIssues: number
  resolvedRatio: number
  overdueIssues: number
  ruleTriggered: number
  avgResolveMinutes: number
  ruleMatchCount: number
}

/** 后端状态 → 前端状态映射 */
const STATUS_MAP: Record<BackendIssueStatus, QualityStatusKey> = {
  PENDING: 'pending',
  PROCESSING: 'rectifying',
  RESOLVED: 'reviewing',
  CLOSED: 'closed',
}

/** 前端状态 → 后端状态映射（列表筛选参数） */
const STATUS_TO_BACKEND: Record<QualityStatusKey, BackendIssueStatus> = {
  pending: 'PENDING',
  rectifying: 'PROCESSING',
  reviewing: 'RESOLVED',
  closed: 'CLOSED',
}

/** 前端状态 → 可执行动作（与 mock 状态机一致） */
const STATUS_ACTIONS: Record<QualityStatusKey, QualityActionKey[]> = {
  pending: ['start'],
  rectifying: ['submit-review'],
  reviewing: ['close'],
  closed: [],
}

/** 后端来源 → 前端来源映射 */
const SOURCE_MAP: Record<BackendIssueSource, QualitySourceKey> = {
  RULE: 'rule-warning',
  MANUAL: 'manual',
}

/** 处理日志动作文案 */
const LOG_ACTION_LABELS: Record<BackendLogAction, string> = {
  CREATE: '登记问题',
  PROCESS: '整改处理',
  CLOSE: '确认销号',
  REOPEN: '重新打开',
}

/** 处理日志动作对应的时间线色调 */
const LOG_ACTION_TONES: Record<BackendLogAction, QualityIssueTimelineItem['tone']> = {
  CREATE: 'default',
  PROCESS: 'warning',
  CLOSE: 'success',
  REOPEN: 'danger',
}

/** 整改动作对应的处理备注（process 接口必填 remark） */
const ACTION_REMARK_TEXT: Record<Exclude<QualityActionKey, 'close'>, string> = {
  start: '开始整改',
  'submit-review': '提交复评',
}

/** 比例字段归一为百分数：后端可能返回 0-1 小数或已乘 100 的百分数 */
function toPercent(value: number) {
  if (value <= 1) {
    return Number((value * 100).toFixed(1))
  }
  return Number(value.toFixed(1))
}

function todayText() {
  return formatDate(new Date(), 'YYYY-MM-DD')
}

/** 后端整改问题行 → 组件行结构（后端无级别字段，统一按「一般」展示） */
function toIssueRow(row: BackendIssueRow): QualityIssueRow {
  return {
    id: row.id,
    title: row.title,
    source: SOURCE_MAP[row.source],
    level: 'general',
    status: STATUS_MAP[row.status],
    owner: row.handler ?? '',
    department: row.dept ?? '',
    foundAt: row.createdAt,
    dueAt: row.deadline ?? '',
    overdue:
      row.deadline !== null &&
      row.deadline !== '' &&
      row.deadline < todayText() &&
      row.status !== 'CLOSED',
  }
}

/** 后端整改问题详情 → 组件详情结构（动作按状态推导，时间线来自处理日志） */
function toIssueDetail(row: BackendIssueDetail): QualityIssueDetail {
  const status = STATUS_MAP[row.status]
  return {
    ...toIssueRow(row),
    description: row.description ?? '',
    actions: STATUS_ACTIONS[status],
    timeline: row.logs.map((log) => ({
      time: log.createdAt,
      text: log.detail
        ? `${LOG_ACTION_LABELS[log.action]}：${log.detail}`
        : LOG_ACTION_LABELS[log.action],
      tone: LOG_ACTION_TONES[log.action],
    })),
  }
}

/** 质控整改看板概览 · 真实分支复用统计概览接口（后端缺省统计近 30 天） */
export async function fetchQualityBoard(): Promise<QualityBoardData> {
  if (!isMockEnabled()) {
    const overview = await httpGet<BackendOverview>('/v1/quality/statistics/overview')
    const endDate = todayText()
    const start = new Date()
    start.setDate(start.getDate() - 29)
    const manualCount = Math.max(0, overview.totalIssues - overview.ruleTriggered)
    return {
      periodLabel: `${formatDate(start, 'YYYY-MM-DD')} 至 ${endDate}`,
      dataCutoffAt: formatDate(new Date()),
      summary: {
        total: overview.totalIssues,
        closed: overview.resolvedIssues,
        overdueOpen: overview.overdueIssues,
      },
      kpis: [
        {
          key: 'closedRate',
          label: '问题闭环率',
          value: toPercent(overview.resolvedRatio),
          suffix: '%',
          hint: '已闭环问题数 / 问题总数',
        },
        {
          key: 'foundCount',
          label: '当前发现问题数',
          value: overview.openIssues,
          suffix: '项',
          hint: '当前未销号问题数',
        },
      ],
      sources: [
        { source: 'rule-warning', value: overview.ruleTriggered },
        { source: 'manual', value: manualCount },
      ],
      trend: [],
    }
  }
  return mockQualityBoard()
}

/** 整改问题列表 · GET /v1/quality/issues（后端不支持来源/级别/超期筛选，忽略对应参数） */
export async function fetchQualityIssues(
  query: PageQuery & QualityIssueFilter,
): Promise<PageData<QualityIssueRow>> {
  if (!isMockEnabled()) {
    const params: Record<string, string | number> = {
      pageNum: query.pageNum,
      pageSize: query.pageSize,
    }
    const keyword = (query.keyword ?? '').trim()
    if (keyword) {
      params.keyword = keyword
    }
    if (query.status) {
      params.status = STATUS_TO_BACKEND[query.status]
    }
    const page = await httpGet<PageData<BackendIssueRow>>('/v1/quality/issues', { params })
    return { list: page.list.map(toIssueRow), total: page.total }
  }
  return mockQualityIssues(query)
}

/** 整改问题详情 · GET /v1/quality/issues/{id} */
export async function fetchQualityIssueDetail(id: string): Promise<QualityIssueDetail> {
  if (!isMockEnabled()) {
    const detail = await httpGet<BackendIssueDetail>(`/v1/quality/issues/${id}`)
    return toIssueDetail(detail)
  }
  return mockQualityIssueDetail(id)
}

/** 新增整改问题 · POST /v1/quality/issues（来源/级别由后端固定，截止时间仅保留日期） */
export async function createQualityIssue(
  payload: QualityIssueCreatePayload,
): Promise<QualityIssueDetail> {
  if (!isMockEnabled()) {
    const detail = await httpPost<BackendIssueDetail>('/v1/quality/issues', {
      title: payload.title,
      description: payload.description,
      dept: payload.department,
      handler: payload.owner,
      deadline: payload.dueAt ? payload.dueAt.slice(0, 10) : undefined,
    })
    return toIssueDetail(detail)
  }
  return mockCreateQualityIssue(payload)
}

/** 整改动作 · start/submit-review 走 process（需备注），close 走销号接口 */
export async function executeQualityIssueAction(
  id: string,
  action: QualityActionKey,
): Promise<QualityIssueActionResponse> {
  if (!isMockEnabled()) {
    const detail =
      action === 'close'
        ? await httpPut<BackendIssueDetail>(`/v1/quality/issues/${id}/close`)
        : await httpPut<BackendIssueDetail>(`/v1/quality/issues/${id}/process`, {
            remark: ACTION_REMARK_TEXT[action],
          })
    return {
      id: detail.id,
      status: STATUS_MAP[detail.status],
      actionLabel: QUALITY_ACTION_LABELS[action],
      time: formatDate(new Date()),
    }
  }
  return mockQualityIssueAction(id, action)
}
