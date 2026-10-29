import type {
  QualityBoardData,
  QualityBoardKpi,
  QualityBoardTrendPoint,
  QualityLevel,
  QualitySource,
  QualitySourceSlice,
  QualityTaskRow,
  QualityTaskStatus,
} from '@/features/medical-quality/quality-board/types/quality-board'
import { mockDelay } from '@/mocks/mock-delay'

/** 演示指标 */
const KPIS: QualityBoardKpi[] = [
  {
    key: 'closedRate',
    label: '问题闭环率',
    value: 35.7,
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
    value: 0,
    suffix: '项',
    hint: '本周一 00:00 起累计登记问题数',
  },
]

/** 问题来源分布，合计 14 条 */
const SOURCES: QualitySourceSlice[] = [
  { label: '规则预警', value: 4 },
  { label: '绿色通道超时', value: 3 },
  { label: '质控检查', value: 3 },
  { label: '投诉反馈', value: 2 },
  { label: '人工登记', value: 2 },
]

/** 近 8 周发现与销号 */
const TREND: QualityBoardTrendPoint[] = [
  { label: '8/31', found: 1, closed: 1 },
  { label: '9/7', found: 2, closed: 1 },
  { label: '9/14', found: 1, closed: 2 },
  { label: '9/21', found: 2, closed: 0 },
  { label: '9/28', found: 3, closed: 0 },
  { label: '10/5', found: 2, closed: 0 },
  { label: '10/12', found: 1, closed: 0 },
  { label: '10/19', found: 0, closed: 0 },
]

/** 整改任务：9 条未销号记录，其中 7 条已逾期 */
const TASKS: QualityTaskRow[] = [
  {
    id: 'ZG02600014',
    title: 'ICU 个体阈值未按周期复核',
    description: '个体阈值要求至少每 7 天复核一次并留痕，实际 2 张床位超期未复核。',
    source: '规则预警',
    level: '3 级 轻微',
    owner: '马俊（演示）',
    department: '成安县人民医院 · 重症医学科',
    foundAt: '2026/10/12 08:20:00',
    dueAt: '2026/10/26 17:00:00',
    status: '整改中',
    overdue: false,
  },
  {
    id: 'ZG02600013',
    title: '卒中患者到院至 CT 开始时间波动大',
    description: '目标 ≤25 分钟且个案例差异 ≤10 分钟，实际夜间最长 39 分钟。',
    source: '绿色通道超时',
    level: '2 级 一般',
    owner: '周强（演示）',
    department: '成安县人民医院 · 神经内科',
    foundAt: '2026/10/11 08:40:00',
    dueAt: '2026/10/24 17:00:00',
    status: '待整改',
    overdue: false,
  },
  {
    id: 'ZG02600012',
    title: '应急演练记录归档不及时',
    description: '演练资料要求结束后 5 个工作日内归档，实际分别延迟 12 天与 9 天。',
    source: '质控检查',
    level: '3 级 轻微',
    owner: '何静（演示）',
    department: '成安县人民医院 · 急诊科',
    foundAt: '2026/10/8 09:00:00',
    dueAt: '2026/10/18 17:00:00',
    status: '待整改',
    overdue: true,
  },
  {
    id: 'ZG02600009',
    title: '院内预警未按测评-干预-复评顺序结案',
    description: '预警结案必须依次留有测评、干预、复评记录，实际缺干预记录。',
    source: '规则预警',
    level: '2 级 一般',
    owner: '郑重（演示）',
    department: '成安县人民医院 · 呼吸与危重症医学科',
    foundAt: '2026/10/2 09:00:00',
    dueAt: '2026/10/14 17:00:00',
    status: '整改中',
    overdue: true,
  },
  {
    id: 'ZG02600007',
    title: '创伤中心启动响应超时',
    description: '严重创伤预警要求 5 分钟内团队集结到位，实际分别 8 分钟与 11 分钟。',
    source: '绿色通道超时',
    level: '1 级 严重',
    owner: '周强（演示）',
    department: '成安县人民医院 · 急诊科',
    foundAt: '2026/9/30 09:00:00',
    dueAt: '2026/10/14 17:00:00',
    status: '待复评',
    overdue: true,
  },
  {
    id: 'ZG02600006',
    title: 'ICU 导管相关血流感染预警处置超时',
    description: '预警要求 30 分钟内响应、2 小时内完成评估，实际响应 55 分钟。',
    source: '规则预警',
    level: '1 级 严重',
    owner: '马俊（演示）',
    department: '成安县人民医院 · 重症医学科',
    foundAt: '2026/9/28 09:00:00',
    dueAt: '2026/10/18 17:00:00',
    status: '整改中',
    overdue: true,
  },
  {
    id: 'ZG02600008',
    title: '床旁设备巡检记录缺失',
    description: '巡检要求每班一次并留痕，实际两周内 4 台设备共缺 21 班次记录。',
    source: '质控检查',
    level: '2 级 一般',
    owner: '马俊（演示）',
    department: '成安县人民医院 · 重症医学科',
    foundAt: '2026/9/24 09:00:00',
    dueAt: '2026/9/30 17:00:00',
    status: '整改中',
    overdue: true,
  },
  {
    id: 'ZG02600010',
    title: '转运交接单字段填写不完整',
    description: '交接单关键字段应 100% 填写，实际完整率 67%。',
    source: '人工登记',
    level: '3 级 轻微',
    owner: '吴桂芳（演示）',
    department: '内江市东兴区卫生室 · 消化内科',
    foundAt: '2026/9/22 09:00:00',
    dueAt: '2026/10/17 17:00:00',
    status: '待整改',
    overdue: true,
  },
  {
    id: 'ZG02600011',
    title: '基层上报响应时长反馈集中',
    description: '协同协议承诺 15 分钟内回复接收意见，实际中位 25 分钟。',
    source: '投诉反馈',
    level: '2 级 一般',
    owner: '郑琪（演示）',
    department: '内江市第一人民医院 · 急诊科',
    foundAt: '2026/9/16 09:00:00',
    dueAt: '2026/10/21 17:00:00',
    status: '待整改',
    overdue: true,
  },
]

const SOURCE_OPTIONS: QualitySource[] = [
  '规则预警',
  '绿色通道超时',
  '质控检查',
  '投诉反馈',
  '人工登记',
]

const LEVEL_OPTIONS: QualityLevel[] = ['1 级 严重', '2 级 一般', '3 级 轻微']

const STATUS_OPTIONS: QualityTaskStatus[] = ['整改中', '待整改', '待复评']

/**
 * 质控整改看板演示数据。
 * 内容按原型截图整理，接口就绪后替换。
 */
export async function mockQualityBoard(): Promise<QualityBoardData> {
  await mockDelay(200)
  return {
    summary: { total: 14, closed: 5, overdueOpen: 7 },
    kpis: KPIS,
    sources: SOURCES,
    trend: TREND,
    tasks: TASKS,
    sourceOptions: SOURCE_OPTIONS,
    levelOptions: LEVEL_OPTIONS,
    statusOptions: STATUS_OPTIONS,
  }
}
