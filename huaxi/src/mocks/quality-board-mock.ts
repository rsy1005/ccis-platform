import type {
  QualityActionKey,
  QualityBoardData,
  QualityBoardKpi,
  QualityBoardTrendPoint,
  QualityIssueActionResponse,
  QualityIssueCreatePayload,
  QualityIssueDetail,
  QualityIssueFilter,
  QualityIssueRow,
  QualityIssueTimelineItem,
  QualitySourceSlice,
  QualityStatusKey,
} from '@/features/medical-quality/quality-board/types/quality-board'
import type { PageData, PageQuery } from '@/shared/types/page-result'
import { QUALITY_ACTION_LABELS } from '@/features/medical-quality/quality-board/constants/quality-board-theme'
import { mockDelay } from '@/mocks/mock-delay'
import { formatDate } from '@/utils/format-date'

/** 演示指标 */
const KPIS: QualityBoardKpi[] = [
  {
    key: 'closedRate',
    label: '问题闭环率',
    value: 36,
    suffix: '%',
    hint: '已闭环问题数 / 问题总数',
  },
  {
    key: 'onTimeRate',
    label: '整改按时完成率',
    value: 80,
    suffix: '%',
    hint: '按期限闭环问题数 / 已闭环问题数',
  },
  {
    key: 'foundCount',
    label: '当前发现问题数',
    value: 9,
    suffix: '项',
    hint: '当前未销号问题数',
  },
]

/** 问题来源分布，合计 14 条 */
const SOURCES: QualitySourceSlice[] = [
  { source: 'rule-warning', value: 4 },
  { source: 'green-channel', value: 3 },
  { source: 'qc-inspection', value: 3 },
  { source: 'complaint', value: 2 },
  { source: 'manual', value: 2 },
]

/** 近 8 周发现与销号 */
const TREND: QualityBoardTrendPoint[] = [
  { label: '8/31', found: 1, closed: 1 },
  { label: '9/7', found: 2, closed: 1 },
  { label: '9/14', found: 2, closed: 1 },
  { label: '9/21', found: 2, closed: 0 },
  { label: '9/28', found: 3, closed: 0 },
  { label: '10/5', found: 2, closed: 0 },
  { label: '10/12', found: 1, closed: 0 },
  { label: '10/19', found: 1, closed: 2 },
]

interface IssueSeed extends QualityIssueRow {
  description: string
  timeline: QualityIssueTimelineItem[]
}

/** 整改问题种子数据：14 条，其中 5 条已销号 */
const ISSUES: IssueSeed[] = [
  {
    id: 'ZG02600014',
    title: 'ICU 个体阈值未按周期复核',
    description: '个体阈值要求至少每 7 天复核一次并留痕，实际 2 张床位超期未复核。',
    source: 'rule-warning',
    level: 'minor',
    owner: '马俊（演示）',
    department: '成安县人民医院 · 重症医学科',
    foundAt: '2026/10/12 08:20:00',
    dueAt: '2026/10/26 17:00:00',
    status: 'rectifying',
    overdue: false,
    timeline: [
      { time: '2026/10/12 08:20:00', text: '规则引擎检出问题并登记', tone: 'default' },
      { time: '2026/10/13 09:10:00', text: '已指派马俊（演示）整改', tone: 'default' },
      { time: '2026/10/15 10:30:00', text: '开始整改', tone: 'warning' },
    ],
  },
  {
    id: 'ZG02600013',
    title: '卒中患者到院至 CT 开始时间波动大',
    description: '目标 ≤25 分钟且个案例差异 ≤10 分钟，实际夜间最长 39 分钟。',
    source: 'green-channel',
    level: 'general',
    owner: '周强（演示）',
    department: '成安县人民医院 · 神经内科',
    foundAt: '2026/10/11 08:40:00',
    dueAt: '2026/10/24 17:00:00',
    status: 'pending',
    overdue: false,
    timeline: [
      { time: '2026/10/11 08:40:00', text: '绿色通道超时触发整改', tone: 'danger' },
      { time: '2026/10/12 09:00:00', text: '已派发至周强（演示）', tone: 'default' },
    ],
  },
  {
    id: 'ZG02600012',
    title: '应急演练记录归档不及时',
    description: '演练资料要求结束后 5 个工作日内归档，实际分别延迟 12 天与 9 天。',
    source: 'qc-inspection',
    level: 'minor',
    owner: '何静（演示）',
    department: '成安县人民医院 · 急诊科',
    foundAt: '2026/10/8 09:00:00',
    dueAt: '2026/10/18 17:00:00',
    status: 'pending',
    overdue: true,
    timeline: [
      { time: '2026/10/8 09:00:00', text: '质控检查发现问题并登记', tone: 'danger' },
      { time: '2026/10/8 10:00:00', text: '已派发至何静（演示）', tone: 'default' },
    ],
  },
  {
    id: 'ZG02600009',
    title: '院内预警未按测评-干预-复评顺序结案',
    description: '预警结案必须依次留有测评、干预、复评记录，实际缺干预记录。',
    source: 'rule-warning',
    level: 'general',
    owner: '郑重（演示）',
    department: '成安县人民医院 · 呼吸与危重症医学科',
    foundAt: '2026/10/2 09:00:00',
    dueAt: '2026/10/14 17:00:00',
    status: 'rectifying',
    overdue: true,
    timeline: [
      { time: '2026/10/2 09:00:00', text: '规则引擎检出问题并登记', tone: 'default' },
      { time: '2026/10/3 09:20:00', text: '已指派郑重（演示）整改', tone: 'default' },
      { time: '2026/10/6 14:10:00', text: '开始整改', tone: 'warning' },
    ],
  },
  {
    id: 'ZG02600007',
    title: '创伤中心启动响应超时',
    description: '严重创伤预警要求 5 分钟内团队集结到位，实际分别 8 分钟与 11 分钟。',
    source: 'green-channel',
    level: 'severe',
    owner: '周强（演示）',
    department: '成安县人民医院 · 急诊科',
    foundAt: '2026/9/30 09:00:00',
    dueAt: '2026/10/14 17:00:00',
    status: 'reviewing',
    overdue: true,
    timeline: [
      { time: '2026/9/30 09:00:00', text: '绿色通道超时触发整改', tone: 'danger' },
      { time: '2026/10/2 08:30:00', text: '开始整改', tone: 'warning' },
      { time: '2026/10/9 16:00:00', text: '提交复评，等待复核', tone: 'default' },
    ],
  },
  {
    id: 'ZG02600006',
    title: 'ICU 导管相关血流感染预警处置超时',
    description: '预警要求 30 分钟内响应、2 小时内完成评估，实际响应 55 分钟。',
    source: 'rule-warning',
    level: 'severe',
    owner: '马俊（演示）',
    department: '成安县人民医院 · 重症医学科',
    foundAt: '2026/9/28 09:00:00',
    dueAt: '2026/10/18 17:00:00',
    status: 'rectifying',
    overdue: true,
    timeline: [
      { time: '2026/9/28 09:00:00', text: '规则引擎检出问题并登记', tone: 'danger' },
      { time: '2026/9/29 09:00:00', text: '已指派马俊（演示）整改', tone: 'default' },
      { time: '2026/10/3 11:00:00', text: '开始整改', tone: 'warning' },
    ],
  },
  {
    id: 'ZG02600008',
    title: '床旁设备巡检记录缺失',
    description: '巡检要求每班一次并留痕，实际两周内 4 台设备共缺 21 班次记录。',
    source: 'qc-inspection',
    level: 'general',
    owner: '马俊（演示）',
    department: '成安县人民医院 · 重症医学科',
    foundAt: '2026/9/24 09:00:00',
    dueAt: '2026/9/30 17:00:00',
    status: 'rectifying',
    overdue: true,
    timeline: [
      { time: '2026/9/24 09:00:00', text: '质控检查发现问题并登记', tone: 'default' },
      { time: '2026/9/25 09:30:00', text: '已指派马俊（演示）整改', tone: 'default' },
      { time: '2026/9/28 15:20:00', text: '开始整改', tone: 'warning' },
    ],
  },
  {
    id: 'ZG02600010',
    title: '转运交接单字段填写不完整',
    description: '交接单关键字段应 100% 填写，实际完整率 67%。',
    source: 'manual',
    level: 'minor',
    owner: '吴桂芳（演示）',
    department: '内江市东兴区卫生室 · 消化内科',
    foundAt: '2026/9/22 09:00:00',
    dueAt: '2026/10/17 17:00:00',
    status: 'pending',
    overdue: true,
    timeline: [
      { time: '2026/9/22 09:00:00', text: '人工登记整改问题', tone: 'default' },
      { time: '2026/9/23 09:00:00', text: '已派发至吴桂芳（演示）', tone: 'default' },
    ],
  },
  {
    id: 'ZG02600011',
    title: '基层上报响应时长反馈集中',
    description: '协同协议承诺 15 分钟内回复接收意见，实际中位 25 分钟。',
    source: 'complaint',
    level: 'general',
    owner: '郑琪（演示）',
    department: '内江市第一人民医院 · 急诊科',
    foundAt: '2026/9/16 09:00:00',
    dueAt: '2026/10/21 17:00:00',
    status: 'pending',
    overdue: true,
    timeline: [
      { time: '2026/9/16 09:00:00', text: '投诉反馈转整改问题', tone: 'danger' },
      { time: '2026/9/17 10:00:00', text: '已派发至郑琪（演示）', tone: 'default' },
    ],
  },
  {
    id: 'ZG02600005',
    title: '手卫生依从性抽检未达标',
    description: '手卫生依从性要求 ≥90%，本次抽检为 78%，重点为夜班时段。',
    source: 'qc-inspection',
    level: 'general',
    owner: '吴桂芳（演示）',
    department: '内江市东兴区卫生室 · 消化内科',
    foundAt: '2026/9/15 09:00:00',
    dueAt: '2026/9/30 17:00:00',
    status: 'closed',
    overdue: false,
    timeline: [
      { time: '2026/9/15 09:00:00', text: '质控检查发现问题并登记', tone: 'default' },
      { time: '2026/9/18 09:00:00', text: '开始整改', tone: 'warning' },
      { time: '2026/9/26 16:00:00', text: '完成整改并提交复评', tone: 'default' },
      { time: '2026/9/29 10:00:00', text: '复评通过，确认销号', tone: 'success' },
    ],
  },
  {
    id: 'ZG02600004',
    title: '胸痛患者首次医疗接触时间超时',
    description: '目标首次医疗接触 ≤10 分钟，实际 3 例平均 16 分钟。',
    source: 'green-channel',
    level: 'severe',
    owner: '周强（演示）',
    department: '成安县人民医院 · 心血管、内分泌内科',
    foundAt: '2026/9/10 09:00:00',
    dueAt: '2026/9/24 17:00:00',
    status: 'closed',
    overdue: false,
    timeline: [
      { time: '2026/9/10 09:00:00', text: '绿色通道超时触发整改', tone: 'danger' },
      { time: '2026/9/12 09:00:00', text: '开始整改', tone: 'warning' },
      { time: '2026/9/20 15:00:00', text: '完成整改并提交复评', tone: 'default' },
      { time: '2026/9/23 09:30:00', text: '复评通过，确认销号', tone: 'success' },
    ],
  },
  {
    id: 'ZG02600003',
    title: '院前预警短信未及时送达',
    description: '院前预警要求 1 分钟内送达接诊医生，实际存在 4 分钟延迟。',
    source: 'rule-warning',
    level: 'minor',
    owner: '郑重（演示）',
    department: '成安县人民医院 · 呼吸与危重症医学科',
    foundAt: '2026/9/8 09:00:00',
    dueAt: '2026/9/22 17:00:00',
    status: 'closed',
    overdue: false,
    timeline: [
      { time: '2026/9/8 09:00:00', text: '规则引擎检出问题并登记', tone: 'default' },
      { time: '2026/9/9 10:00:00', text: '开始整改', tone: 'warning' },
      { time: '2026/9/18 11:00:00', text: '完成整改并提交复评', tone: 'default' },
      { time: '2026/9/21 09:00:00', text: '复评通过，确认销号', tone: 'success' },
    ],
  },
  {
    id: 'ZG02600002',
    title: '门诊转住院交接信息缺失',
    description: '转住院交接单要求填写过敏史与用药情况，实际缺失率 18%。',
    source: 'manual',
    level: 'minor',
    owner: '郑琪（演示）',
    department: '内江市第一人民医院 · 急诊科',
    foundAt: '2026/9/3 09:00:00',
    dueAt: '2026/9/17 17:00:00',
    status: 'closed',
    overdue: false,
    timeline: [
      { time: '2026/9/3 09:00:00', text: '人工登记整改问题', tone: 'default' },
      { time: '2026/9/5 09:00:00', text: '开始整改', tone: 'warning' },
      { time: '2026/9/12 14:00:00', text: '完成整改并提交复评', tone: 'default' },
      { time: '2026/9/16 10:00:00', text: '复评通过，确认销号', tone: 'success' },
    ],
  },
  {
    id: 'ZG02600001',
    title: '患者投诉候诊时间过长',
    description: '投诉反映急诊候诊超过 2 小时，需优化分诊与叫号流程。',
    source: 'complaint',
    level: 'general',
    owner: '何静（演示）',
    department: '成安县人民医院 · 急诊科',
    foundAt: '2026/8/31 09:00:00',
    dueAt: '2026/9/14 17:00:00',
    status: 'closed',
    overdue: false,
    timeline: [
      { time: '2026/8/31 09:00:00', text: '投诉反馈转整改问题', tone: 'danger' },
      { time: '2026/9/2 09:00:00', text: '开始整改', tone: 'warning' },
      { time: '2026/9/9 16:00:00', text: '完成整改并提交复评', tone: 'default' },
      { time: '2026/9/13 11:00:00', text: '复评通过，确认销号', tone: 'success' },
    ],
  },
]

/** 状态对应的可执行动作 */
const NEXT_ACTIONS: Record<QualityStatusKey, QualityActionKey[]> = {
  pending: ['start'],
  rectifying: ['submit-review'],
  reviewing: ['close'],
  closed: [],
}

/** 动作状态机 */
const TRANSITIONS: Record<QualityActionKey, { from: QualityStatusKey; to: QualityStatusKey }> = {
  start: { from: 'pending', to: 'rectifying' },
  'submit-review': { from: 'rectifying', to: 'reviewing' },
  close: { from: 'reviewing', to: 'closed' },
}

function toRow(seed: IssueSeed): QualityIssueRow {
  return {
    id: seed.id,
    title: seed.title,
    source: seed.source,
    level: seed.level,
    status: seed.status,
    owner: seed.owner,
    department: seed.department,
    foundAt: seed.foundAt,
    dueAt: seed.dueAt,
    overdue: seed.overdue,
  }
}

function toDetail(seed: IssueSeed): QualityIssueDetail {
  return {
    ...toRow(seed),
    description: seed.description,
    actions: NEXT_ACTIONS[seed.status],
    timeline: seed.timeline.map((item) => ({ ...item })),
  }
}

/** 质控整改看板概览 · GET /qc/board */
export async function mockQualityBoard(): Promise<QualityBoardData> {
  await mockDelay(200)
  return {
    periodLabel: '2026-08-31 至 2026-10-25',
    dataCutoffAt: '2026-10-29 18:00:00',
    summary: {
      total: ISSUES.length,
      closed: ISSUES.filter((item) => item.status === 'closed').length,
      overdueOpen: ISSUES.filter((item) => item.overdue && item.status !== 'closed').length,
    },
    kpis: KPIS,
    sources: SOURCES,
    trend: TREND,
  }
}

/** 整改问题列表 · GET /qc/issues（服务端分页与筛选） */
export async function mockQualityIssues(
  query: PageQuery & QualityIssueFilter,
): Promise<PageData<QualityIssueRow>> {
  await mockDelay(200)
  const {
    pageNum,
    pageSize,
    keyword = '',
    source = '',
    level = '',
    status = '',
    overdueOnly = false,
  } = query
  const key = keyword.trim().toLowerCase()
  const filtered = ISSUES.filter((item) => {
    if (key) {
      const text = `${item.id} ${item.title} ${item.owner}`.toLowerCase()
      if (!text.includes(key)) {
        return false
      }
    }
    if (source && item.source !== source) {
      return false
    }
    if (level && item.level !== level) {
      return false
    }
    if (status && item.status !== status) {
      return false
    }
    if (overdueOnly && !item.overdue) {
      return false
    }
    return true
  })
  const start = (pageNum - 1) * pageSize
  return {
    list: filtered.slice(start, start + pageSize).map(toRow),
    total: filtered.length,
  }
}

/** 整改问题详情 · GET /qc/issues/{id} */
export async function mockQualityIssueDetail(id: string): Promise<QualityIssueDetail> {
  await mockDelay(160)
  const seed = ISSUES.find((item) => item.id === id)
  if (!seed) {
    throw new Error('整改问题不存在')
  }
  return toDetail(seed)
}

/** 新增整改问题 · POST /qc/issues */
export async function mockCreateQualityIssue(
  payload: QualityIssueCreatePayload,
): Promise<QualityIssueDetail> {
  await mockDelay(220)
  const maxNo = ISSUES.reduce((max, item) => {
    const no = Number(item.id.slice(-5))
    return Number.isNaN(no) ? max : Math.max(max, no)
  }, 0)
  const now = new Date()
  const time = formatDate(now)
  const seed: IssueSeed = {
    id: `ZG026${String(maxNo + 1).padStart(5, '0')}`,
    title: payload.title,
    description: payload.description,
    source: payload.source,
    level: payload.level,
    owner: payload.owner,
    department: payload.department,
    foundAt: time,
    dueAt: payload.dueAt,
    status: 'pending',
    overdue: new Date(payload.dueAt).getTime() < now.getTime(),
    timeline: [
      { time, text: '登记整改问题', tone: 'default' },
      { time, text: `已派发至${payload.owner}`, tone: 'default' },
    ],
  }
  ISSUES.unshift(seed)
  return toDetail(seed)
}

/** 整改问题处理 · POST /qc/issues/{id}/actions */
export async function mockQualityIssueAction(
  id: string,
  action: QualityActionKey,
): Promise<QualityIssueActionResponse> {
  await mockDelay(220)
  const seed = ISSUES.find((item) => item.id === id)
  if (!seed) {
    throw new Error('整改问题不存在')
  }
  const transition = TRANSITIONS[action]
  if (transition.from !== seed.status) {
    throw new Error('当前状态不支持该操作')
  }
  const time = formatDate(new Date())
  seed.status = transition.to
  if (seed.status === 'closed') {
    seed.overdue = false
  }
  seed.timeline.push({
    time,
    text: QUALITY_ACTION_LABELS[action],
    tone: seed.status === 'closed' ? 'success' : 'warning',
  })
  return {
    id: seed.id,
    status: seed.status,
    actionLabel: QUALITY_ACTION_LABELS[action],
    time,
  }
}
