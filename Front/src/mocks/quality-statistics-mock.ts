import type {
  DoctorQualityQuery,
  DoctorQualityStat,
  QualityDimension,
  QualityDimensionData,
  QualityDimensionQuery,
  QualityDimensionRow,
  QualityExportRequest,
  QualityExportTask,
  QualityKpiItem,
  QualityPeriod,
  QualityReportQuery,
  QualityReportRow,
  QualityStatisticsData,
  QualityStatusSlice,
  QualityTrendPoint,
  StandardComplianceData,
  StandardComplianceQuery,
} from '@/features/medical-quality/quality-statistics/types/quality-statistics'
import { mockDelay } from '@/mocks/mock-delay'
import { getStandardComplianceRate, getStandardComplianceRows } from '@/mocks/quality-standard-mock'

/** 演示指标：问题闭环率、按时完成率、标准达标率按质控结果推导 */
const KPIS: QualityKpiItem[] = [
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
    key: 'standardRate',
    label: '标准达标率',
    value: 82,
    suffix: '%',
    hint: '达标检查项 / 总检查项',
  },
  {
    key: 'weekFound',
    label: '本周发现问题数',
    value: 0,
    suffix: '项',
    hint: '本周一 00:00 起累计登记问题数',
  },
]

/** 问题状态分布：合计 14 条，已销号 5 条对应 35.7% 闭环率 */
const STATUS_SLICES: QualityStatusSlice[] = [
  { label: '已销号', value: 5 },
  { label: '整改中', value: 4 },
  { label: '待整改', value: 3 },
  { label: '待复评', value: 2 },
]

interface TrendPreset {
  periodLabel: string
  trend: QualityTrendPoint[]
}

const TREND_PRESETS: Record<Exclude<QualityPeriod, 'custom'>, TrendPreset> = {
  week: {
    periodLabel: '近 8 周（8/31 - 10/23）',
    trend: [
      { label: '8/31', found: 1, closed: 1 },
      { label: '9/7', found: 2, closed: 1 },
      { label: '9/14', found: 1, closed: 2 },
      { label: '9/21', found: 2, closed: 0 },
      { label: '9/28', found: 3, closed: 0 },
      { label: '10/5', found: 2, closed: 0 },
      { label: '10/12', found: 1, closed: 0 },
      { label: '10/19', found: 0, closed: 0 },
    ],
  },
  day: {
    periodLabel: '近 7 日（10/17 - 10/23）',
    trend: [
      { label: '10/17', found: 2, closed: 1 },
      { label: '10/18', found: 1, closed: 0 },
      { label: '10/19', found: 3, closed: 2 },
      { label: '10/20', found: 0, closed: 1 },
      { label: '10/21', found: 1, closed: 0 },
      { label: '10/22', found: 2, closed: 1 },
      { label: '10/23', found: 1, closed: 0 },
    ],
  },
  month: {
    periodLabel: '近 6 月（5/1 - 10/23）',
    trend: [
      { label: '5 月', found: 4, closed: 2 },
      { label: '6 月', found: 3, closed: 1 },
      { label: '7 月', found: 5, closed: 3 },
      { label: '8 月', found: 2, closed: 2 },
      { label: '9 月', found: 6, closed: 3 },
      { label: '10 月', found: 4, closed: 2 },
    ],
  },
}

/** 报表目录 */
const REPORTS: QualityReportRow[] = [
  {
    id: 1,
    code: 'QC_LEDGER',
    name: '质控整改台账',
    category: 'quality',
    content: '全院质量问题的登记、整改、复评与销号记录',
    dimension: '不限',
    formats: ['XLSX', 'CSV'],
  },
  {
    id: 2,
    code: 'EMERGENCY_TIMELINE',
    name: '急救时效统计',
    category: 'efficiency',
    content: '到院反应时长、现场处置时长、转运时长的分位统计',
    dimension: '日 / 周',
    formats: ['XLSX', 'CSV'],
    pending: true,
  },
  {
    id: 3,
    code: 'VOLUME',
    name: '业务量统计',
    category: 'volume',
    content: '门急诊人次、住院人次、手术台次与床位使用情况',
    dimension: '日 / 周 / 月',
    formats: ['XLSX', 'CSV'],
  },
  {
    id: 4,
    code: 'DISEASE_STRUCTURE',
    name: '病种结构分析',
    category: 'diagnosis',
    content: '重点病种收治量、占比与同比变化',
    dimension: '月',
    formats: ['XLSX', 'CSV'],
  },
  {
    id: 5,
    code: 'ORG_COLLAB',
    name: '机构协同统计',
    category: 'organization',
    content: '上下级机构转诊、会诊与远程协作量',
    dimension: '周 / 月',
    formats: ['XLSX', 'CSV'],
  },
  {
    id: 6,
    code: 'QC_DETAIL',
    name: '质控检查明细',
    category: 'quality',
    content: '按标准、科室、医生拆分的检查项达标情况',
    dimension: '周 / 月',
    formats: ['XLSX', 'CSV'],
  },
  {
    id: 7,
    code: 'GREEN_CHANNEL',
    name: '绿色通道时效统计',
    category: 'efficiency',
    content: '胸痛、卒中、创伤绿色通道各节点时长',
    dimension: '周 / 月',
    formats: ['XLSX', 'CSV'],
    pending: true,
  },
]

const DOCTOR_DEPARTMENTS = [
  '全部科室',
  '重症医学科',
  '急诊科',
  '心血管、内分泌内科',
  '消化内科',
  '呼吸与危重症医学科',
]

const DOCTOR_STATS: DoctorQualityStat[] = [
  {
    id: 1,
    doctor: '马俊（演示）',
    department: '重症医学科',
    issueCount: 6,
    severeIssueCount: 2,
    onTimeRate: 92,
    reworkRate: 8,
    standardRate: 88,
    avgRectifyHours: 26,
    updatedAt: '2026/10/23 09:20',
  },
  {
    id: 2,
    doctor: '周强（演示）',
    department: '急诊科',
    issueCount: 4,
    severeIssueCount: 1,
    onTimeRate: 96,
    reworkRate: 4,
    standardRate: 93,
    avgRectifyHours: 14,
    updatedAt: '2026/10/23 09:12',
  },
  {
    id: 3,
    doctor: '李敏（演示）',
    department: '心血管、内分泌内科',
    issueCount: 5,
    severeIssueCount: 1,
    onTimeRate: 89,
    reworkRate: 11,
    standardRate: 86,
    avgRectifyHours: 31,
    updatedAt: '2026/10/23 08:58',
  },
  {
    id: 4,
    doctor: '何静（演示）',
    department: '急诊科',
    issueCount: 8,
    severeIssueCount: 3,
    onTimeRate: 74,
    reworkRate: 25,
    standardRate: 71,
    avgRectifyHours: 58,
    updatedAt: '2026/10/22 17:40',
  },
  {
    id: 5,
    doctor: '吴桂芳（演示）',
    department: '消化内科',
    issueCount: 3,
    severeIssueCount: 0,
    onTimeRate: 94,
    reworkRate: 6,
    standardRate: 91,
    avgRectifyHours: 19,
    updatedAt: '2026/10/22 16:35',
  },
  {
    id: 6,
    doctor: '郑重（演示）',
    department: '呼吸与危重症医学科',
    issueCount: 5,
    severeIssueCount: 2,
    onTimeRate: 85,
    reworkRate: 15,
    standardRate: 82,
    avgRectifyHours: 37,
    updatedAt: '2026/10/22 15:26',
  },
  {
    id: 7,
    doctor: '郑琪（演示）',
    department: '急诊科',
    issueCount: 7,
    severeIssueCount: 2,
    onTimeRate: 68,
    reworkRate: 33,
    standardRate: 65,
    avgRectifyHours: 72,
    updatedAt: '2026/10/22 14:08',
  },
]

const DIMENSION_ROWS: Record<QualityDimension, QualityDimensionRow[]> = {
  department: [
    { key: 'icu', name: '重症医学科', found: 3, closed: 1, closedRate: 33, overdue: 2 },
    { key: 'emergency', name: '急诊科', found: 3, closed: 1, closedRate: 33, overdue: 2 },
    { key: 'neuro', name: '神经内科', found: 2, closed: 1, closedRate: 50, overdue: 1 },
    { key: 'resp', name: '呼吸与危重症医学科', found: 2, closed: 1, closedRate: 50, overdue: 1 },
    { key: 'cardio', name: '心血管、内分泌内科', found: 2, closed: 1, closedRate: 50, overdue: 1 },
    { key: 'digest', name: '消化内科', found: 1, closed: 0, closedRate: 0, overdue: 0 },
    { key: 'general', name: '普外科', found: 1, closed: 0, closedRate: 0, overdue: 0 },
  ],
  doctor: [
    { key: 'ma', name: '马俊（演示）', found: 3, closed: 1, closedRate: 33, overdue: 2 },
    { key: 'zhou', name: '周强（演示）', found: 3, closed: 1, closedRate: 33, overdue: 2 },
    { key: 'he', name: '何静（演示）', found: 2, closed: 1, closedRate: 50, overdue: 1 },
    { key: 'wu', name: '吴桂芳（演示）', found: 2, closed: 1, closedRate: 50, overdue: 1 },
    { key: 'zheng', name: '郑重（演示）', found: 2, closed: 1, closedRate: 50, overdue: 1 },
    { key: 'li', name: '李敏（演示）', found: 2, closed: 0, closedRate: 0, overdue: 0 },
    { key: 'zhengqi', name: '郑琪（演示）', found: 1, closed: 0, closedRate: 0, overdue: 0 },
  ],
  source: [
    { key: 'rule', name: '规则预警', found: 4, closed: 1, closedRate: 25, overdue: 2 },
    { key: 'green', name: '绿色通道超时', found: 3, closed: 1, closedRate: 33, overdue: 2 },
    { key: 'check', name: '质控检查', found: 3, closed: 1, closedRate: 33, overdue: 2 },
    { key: 'complaint', name: '投诉反馈', found: 2, closed: 1, closedRate: 50, overdue: 1 },
    { key: 'manual', name: '人工登记', found: 2, closed: 1, closedRate: 50, overdue: 0 },
  ],
  level: [
    { key: 'high', name: '1 级 严重', found: 3, closed: 1, closedRate: 33, overdue: 2 },
    { key: 'medium', name: '2 级 一般', found: 7, closed: 2, closedRate: 29, overdue: 3 },
    { key: 'low', name: '3 级 轻微', found: 4, closed: 2, closedRate: 50, overdue: 2 },
  ],
}

interface ExportTaskRecord {
  task: QualityExportTask
  createdMs: number
}

const EXPORT_TASKS = new Map<string, ExportTaskRecord>()
let exportSequence = 0

function paginate<T>(rows: T[], pageNum: number, pageSize: number) {
  const start = (pageNum - 1) * pageSize
  return {
    list: rows.slice(start, start + pageSize),
    total: rows.length,
  }
}

function nowLabel() {
  return new Date().toLocaleString('zh-CN', { hour12: false })
}

function dateStamp() {
  const date = new Date()
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const day = String(date.getDate()).padStart(2, '0')
  return `${date.getFullYear()}${month}${day}`
}

/**
 * 业务统计概览演示数据。
 * 切换周期时返回对应的周期文案与走势。
 */
export async function mockQualityStatistics(period: QualityPeriod): Promise<QualityStatisticsData> {
  await mockDelay(200)
  const preset = period === 'custom' ? TREND_PRESETS.week : TREND_PRESETS[period]
  const compliance = getStandardComplianceRate()
  return {
    periodLabel: preset.periodLabel,
    kpis: KPIS.map((item) =>
      item.key === 'standardRate'
        ? {
            ...item,
            value: compliance.rate,
            hint: `达标检查项 / 总检查项（${compliance.passed}/${compliance.total}）`,
          }
        : item,
    ),
    statusSlices: STATUS_SLICES,
    trend: preset.trend,
    doctorDepartmentOptions: DOCTOR_DEPARTMENTS,
  }
}

/** 报表目录 · GET /quality/reports */
export async function mockQualityReports(
  query: QualityReportQuery,
): Promise<{ list: QualityReportRow[]; total: number }> {
  await mockDelay(180)
  const filtered = REPORTS.filter(
    (row) => query.category === 'all' || row.category === query.category,
  )
  const result = paginate(filtered, query.pageNum, query.pageSize)
  return {
    list: result.list.map((row) => ({ ...row, formats: [...row.formats] })),
    total: result.total,
  }
}

/** 标准达标率 · GET /qc/statistics/standards */
export async function mockStandardComplianceStats(
  query: StandardComplianceQuery,
): Promise<StandardComplianceData> {
  await mockDelay(180)
  const keyword = query.keyword.trim().toLowerCase()
  const rows = getStandardComplianceRows().map((row) => ({
    ...row,
    actualRate: row.checkItemCount
      ? Number(((row.passedItemCount / row.checkItemCount) * 100).toFixed(1))
      : 0,
  }))
  const filtered = keyword
    ? rows.filter((row) =>
        `${row.code} ${row.name} ${row.applicableScope}`.toLowerCase().includes(keyword),
      )
    : rows
  const result = paginate(filtered, query.pageNum, query.pageSize)
  const totalItems = rows.reduce((sum, row) => sum + row.checkItemCount, 0)
  const totalPassed = rows.reduce((sum, row) => sum + row.passedItemCount, 0)
  return {
    list: result.list.map((row) => ({ ...row })),
    total: result.total,
    overallRate: totalItems ? Number(((totalPassed / totalItems) * 100).toFixed(1)) : 0,
  }
}

/** 医生质控统计 · GET /quality/doctors */
export async function mockDoctorQualityStats(
  query: DoctorQualityQuery,
): Promise<{ list: DoctorQualityStat[]; total: number }> {
  await mockDelay(180)
  const keyword = query.keyword.trim().toLowerCase()
  const filtered = DOCTOR_STATS.filter((row) => {
    if (query.department !== '全部科室' && row.department !== query.department) {
      return false
    }
    if (!keyword) {
      return true
    }
    return `${row.doctor} ${row.department}`.toLowerCase().includes(keyword)
  })
  const result = paginate(filtered, query.pageNum, query.pageSize)
  return {
    list: result.list.map((row) => ({ ...row })),
    total: result.total,
  }
}

/** 维度明细 · GET /qc/statistics/dimensions */
export async function mockQualityDimensionStats(
  query: QualityDimensionQuery,
): Promise<QualityDimensionData> {
  await mockDelay(180)
  const result = paginate(DIMENSION_ROWS[query.dimension], query.pageNum, query.pageSize)
  return {
    dimension: query.dimension,
    list: result.list.map((row) => ({ ...row })),
    total: result.total,
  }
}

/** 创建导出任务 · POST /qc/reports/{code}/export */
export async function mockCreateQualityExport(
  request: QualityExportRequest,
): Promise<QualityExportTask> {
  await mockDelay(180)
  exportSequence += 1
  const task: QualityExportTask = {
    taskId: `EXP${String(exportSequence).padStart(4, '0')}`,
    name: request.reportName,
    format: request.format,
    status: 'running',
    progress: 0,
    fileName: `${request.reportName}_${dateStamp()}.${request.format.toLowerCase()}`,
    downloadUrl: '',
    createdAt: nowLabel(),
  }
  EXPORT_TASKS.set(task.taskId, { task, createdMs: Date.now() })
  return { ...task }
}

/** 导出任务进度 · GET /qc/reports/export-tasks/{taskId} */
export async function mockQualityExportTask(taskId: string): Promise<QualityExportTask> {
  await mockDelay(80)
  const record = EXPORT_TASKS.get(taskId)
  if (!record) {
    throw new Error('导出任务不存在')
  }
  const progress = Math.min(100, Math.round((Date.now() - record.createdMs) / 25))
  const completed = progress >= 100
  const task: QualityExportTask = {
    ...record.task,
    progress,
    status: completed ? 'completed' : 'running',
    downloadUrl: completed ? `/mock-exports/${taskId}/${record.task.fileName}` : '',
  }
  record.task = task
  return { ...task }
}
