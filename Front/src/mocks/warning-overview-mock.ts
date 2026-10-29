import type {
  WarningDeptItem,
  WarningFocusRow,
  WarningKpiItem,
  WarningLedgerRow,
  WarningScreeningOverview,
  WarningTrendPoint,
} from '@/features/hospital-warning/warning-overview/types/warning-overview'
import { mockDelay } from '@/mocks/mock-delay'

/**
 * 预警总览演示数据。
 * 字段仅用于跑通页面，不能当作正式接口字段。
 */

/** 科室选项，供筛选栏使用 */
export const mockWarningDepartments = [
  '急诊科',
  '心血管内科',
  '神经内科',
  '呼吸与危重症医学科',
  '重症医学科',
  '消化内科',
] as const

/** 等级选项，供筛选栏使用 */
export const mockWarningSeverityOptions = [
  { value: 'critical', label: '高危' },
  { value: 'major', label: '中危' },
  { value: 'minor', label: '低危' },
] as const

/** 状态文案 */
export const mockWarningStatusLabels = {
  pending: '待处置',
  processing: '处置中',
  handled: '已处置',
  ignored: '已忽略',
} as const

const kpiItems: WarningKpiItem[] = [
  {
    key: 'total',
    label: '预警总数',
    value: 328,
    unit: '条',
    delta: -12.4,
    tone: 'primary',
    hint: '近 7 日累计触发',
  },
  {
    key: 'critical',
    label: '高危预警',
    value: 46,
    unit: '条',
    delta: 8.7,
    tone: 'danger',
    hint: '需 30 分钟内响应',
  },
  {
    key: 'pending',
    label: '待处置',
    value: 37,
    unit: '条',
    delta: -5.1,
    tone: 'warning',
    hint: '超时未处置将自动升级',
  },
  {
    key: 'handled',
    label: '处置完成率',
    value: 88,
    unit: '%',
    delta: 3.2,
    tone: 'success',
    hint: '目标值 ≥ 90%',
  },
]

const trendPoints: WarningTrendPoint[] = [
  { label: '10-16', total: 38, critical: 6, handled: 33 },
  { label: '10-17', total: 45, critical: 7, handled: 40 },
  { label: '10-18', total: 52, critical: 9, handled: 45 },
  { label: '10-19', total: 41, critical: 5, handled: 38 },
  { label: '10-20', total: 49, critical: 8, handled: 43 },
  { label: '10-21', total: 55, critical: 7, handled: 50 },
  { label: '10-22', total: 48, critical: 4, handled: 45 },
]

const deptItems: WarningDeptItem[] = [
  {
    key: 'emergency',
    name: '急诊科',
    total: 96,
    pending: 14,
    critical: 18,
    handledRate: 85,
  },
  {
    key: 'icu',
    name: '重症医学科',
    total: 74,
    pending: 9,
    critical: 15,
    handledRate: 88,
  },
  {
    key: 'cardiology',
    name: '心血管内科',
    total: 58,
    pending: 6,
    critical: 7,
    handledRate: 90,
  },
  {
    key: 'respiratory',
    name: '呼吸与危重症医学科',
    total: 44,
    pending: 5,
    critical: 4,
    handledRate: 89,
  },
  {
    key: 'neurology',
    name: '神经内科',
    total: 33,
    pending: 2,
    critical: 1,
    handledRate: 94,
  },
  {
    key: 'gastroenterology',
    name: '消化内科',
    total: 23,
    pending: 1,
    critical: 1,
    handledRate: 96,
  },
]

const screeningOverview: WarningScreeningOverview = {
  monitoredCount: 1286,
  triggeredCount: 328,
  confirmedCount: 96,
  items: [
    { key: 'vitals', name: '生命体征异常', hits: 214, confirmed: 62, hitRate: 29 },
    { key: 'labs', name: '检验指标危急值', hits: 156, confirmed: 41, hitRate: 26 },
    { key: 'score', name: '评分模型触发', hits: 123, confirmed: 58, hitRate: 47 },
    { key: 'medication', name: '用药合理性', hits: 88, confirmed: 24, hitRate: 27 },
    { key: 'ward', name: '病区巡视异常', hits: 63, confirmed: 19, hitRate: 30 },
  ],
}

const focusRows: WarningFocusRow[] = [
  {
    id: 1,
    patientId: 2001,
    patientNo: 'PAT-20261022-031',
    patientName: '陈建国',
    gender: 'male',
    age: 68,
    departmentName: '急诊科',
    bedNo: '03床',
    warningName: '生命体征异常',
    severity: 'critical',
    description: '血氧饱和度持续低于 90%，血压下降',
    triggeredAt: '2026-10-22T14:32:00',
    processing: true,
  },
  {
    id: 2,
    patientId: 2002,
    patientNo: 'PAT-20261022-028',
    patientName: '李秀兰',
    gender: 'female',
    age: 74,
    departmentName: '重症医学科',
    bedNo: '11床',
    warningName: '评分模型触发',
    severity: 'critical',
    description: 'NEWS 评分达到 7 分，病情恶化风险高',
    triggeredAt: '2026-10-22T13:05:00',
    processing: true,
  },
  {
    id: 3,
    patientId: 2003,
    patientNo: 'PAT-20261022-025',
    patientName: '王志强',
    gender: 'male',
    age: 61,
    departmentName: '心血管内科',
    bedNo: '08床',
    warningName: '检验指标危急值',
    severity: 'major',
    description: '肌钙蛋白显著升高，提示急性心肌损伤',
    triggeredAt: '2026-10-22T11:47:00',
    processing: false,
  },
  {
    id: 4,
    patientId: 2004,
    patientNo: 'PAT-20261022-019',
    patientName: '赵敏',
    gender: 'female',
    age: 57,
    departmentName: '呼吸与危重症医学科',
    bedNo: '15床',
    warningName: '生命体征异常',
    severity: 'major',
    description: '呼吸频率持续高于 28 次/分',
    triggeredAt: '2026-10-22T10:18:00',
    processing: false,
  },
  {
    id: 5,
    patientId: 2005,
    patientNo: 'PAT-20261022-014',
    patientName: '刘建军',
    gender: 'male',
    age: 45,
    departmentName: '急诊科',
    bedNo: '22床',
    warningName: '病区巡视异常',
    severity: 'minor',
    description: '连续两次巡视记录缺失，需核实患者状态',
    triggeredAt: '2026-10-22T09:30:00',
    processing: false,
  },
]

const ledgerRows: WarningLedgerRow[] = [
  {
    id: 1,
    warningNo: 'WRN-20261022-018',
    severity: 'critical',
    departmentName: '急诊科',
    warningName: '生命体征异常',
    status: 'processing',
    handlerName: '张伟',
    triggeredAt: '2026-10-22T14:32:00',
    handledAt: null,
  },
  {
    id: 2,
    warningNo: 'WRN-20261022-017',
    severity: 'critical',
    departmentName: '重症医学科',
    warningName: '评分模型触发',
    status: 'pending',
    handlerName: '陈静',
    triggeredAt: '2026-10-22T13:05:00',
    handledAt: null,
  },
  {
    id: 3,
    warningNo: 'WRN-20261022-015',
    severity: 'major',
    departmentName: '心血管内科',
    warningName: '检验指标危急值',
    status: 'handled',
    handlerName: '李敏',
    triggeredAt: '2026-10-22T11:47:00',
    handledAt: '2026-10-22T12:20:00',
  },
  {
    id: 4,
    warningNo: 'WRN-20261022-012',
    severity: 'major',
    departmentName: '呼吸与危重症医学科',
    warningName: '生命体征异常',
    status: 'handled',
    handlerName: '王芳',
    triggeredAt: '2026-10-22T10:18:00',
    handledAt: '2026-10-22T10:55:00',
  },
  {
    id: 5,
    warningNo: 'WRN-20261022-009',
    severity: 'minor',
    departmentName: '急诊科',
    warningName: '病区巡视异常',
    status: 'handled',
    handlerName: '何医生',
    triggeredAt: '2026-10-22T09:30:00',
    handledAt: '2026-10-22T09:58:00',
  },
  {
    id: 6,
    warningNo: 'WRN-20261021-044',
    severity: 'minor',
    departmentName: '神经内科',
    warningName: '用药合理性',
    status: 'ignored',
    handlerName: '杨护士',
    triggeredAt: '2026-10-21T20:11:00',
    handledAt: '2026-10-21T20:40:00',
  },
]

/** 读取 KPI 指标卡数据 */
export async function mockWarningKpis() {
  await mockDelay(200)
  return kpiItems
}

/** 读取预警趋势数据 */
export async function mockWarningTrend() {
  await mockDelay(200)
  return trendPoints
}

/** 读取科室预警分布数据 */
export async function mockWarningDepartmentsStat() {
  await mockDelay(200)
  return deptItems
}

/** 读取筛查概览数据 */
export async function mockWarningScreening() {
  await mockDelay(200)
  return screeningOverview
}

/** 读取重点关注患者数据 */
export async function mockWarningFocusPatients() {
  await mockDelay(200)
  return focusRows
}

/** 读取预警台账数据 */
export async function mockWarningLedger() {
  await mockDelay(200)
  return ledgerRows
}
