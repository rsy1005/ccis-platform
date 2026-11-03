import type {
  WarningAgeBucket,
  WarningAnalysisCategory,
  WarningCoverage,
  WarningDashboardData,
  WarningDeptRankItem,
  WarningDisposalBoard,
  WarningDisposalPatient,
  WarningIndicatorMatrix,
  WarningPatientAnalysis,
  WarningScope,
  WarningTodayStat,
} from '@/features/hospital-warning/warning-overview/types/warning-overview'
import { mockDelay } from '@/mocks/mock-delay'

/**
 * 预警总览仪表盘演示数据。
 * 字段仅用于跑通页面，不能当作正式接口字段。
 */

/** 每日筛查覆盖 */
const coverage: WarningCoverage = {
  departments: [
    { key: 'cardio', name: '心血管、内分泌内科' },
    { key: 'emergency', name: '急诊科' },
    { key: 'icu', name: '重症医学科' },
    { key: 'resp', name: '呼吸内科' },
    { key: 'neuro', name: '神经内科' },
    { key: 'general', name: '普外科' },
    { key: 'county-emergency', name: '威远县人民医院 · 急诊科' },
    { key: 'town-general', name: '连界镇卫生院 · 全科诊室' },
  ],
  organizations: [
    { key: 'huaxi', name: '四川大学华西医院', level: '院内' },
    { key: 'weiyuan', name: '威远县人民医院', level: '县域' },
    { key: 'lianjie', name: '连界镇中心卫生院', level: '县域' },
    { key: 'xinchang', name: '新场镇卫生院', level: '县域' },
    { key: 'zhengxi', name: '镇西镇卫生院', level: '县域' },
  ],
  systems: [
    { key: 'his', name: 'HIS 系统', desc: '医院信息系统', tone: 'blue' },
    { key: 'cis', name: 'CIS 系统', desc: '临床信息系统', tone: 'green' },
    { key: 'lis', name: 'LIS 系统', desc: '实验室信息系统', tone: 'violet' },
    { key: 'nis', name: 'NIS 系统', desc: '护理信息系统', tone: 'pink' },
  ],
}

/** 今日筛查指标 */
const todayStats: WarningTodayStat[] = [
  { key: 'inpatients', label: '住院人数', value: '1,286', unit: '人', tone: 'primary' },
  { key: 'scans', label: '数据筛查', value: '3,842', unit: '次', tone: 'info' },
  { key: 'alerts', label: '产生预警', value: '328', unit: '条', tone: 'danger' },
  { key: 'handled', label: '已处置', value: '291', unit: '条', tone: 'success' },
  { key: 'focus', label: '重点关注', value: '12', unit: '人', tone: 'warning' },
  { key: 'realtime', label: '实时采集', value: '已接入', unit: '', tone: 'success' },
]

/** 科室预警排行 */
const ranking: WarningDeptRankItem[] = [
  { key: 'icu', name: '重症医学科', organization: '四川大学华西医院', count: 5 },
  { key: 'emergency', name: '急诊科', organization: '威远县人民医院', count: 4 },
  { key: 'cardio', name: '心血管、内分泌内科', organization: '威远县人民医院', count: 2 },
  { key: 'resp', name: '呼吸内科', organization: '威远县人民医院', count: 1 },
  { key: 'neuro', name: '神经内科', organization: '威远县人民医院', count: 1 },
  { key: 'general', name: '普外科', organization: '连界镇中心卫生院', count: 1 },
  { key: 'town-general', name: '全科诊室', organization: '连界镇卫生院', count: 1 },
]

/** 每日筛查分析 */
const analysis: WarningAnalysisCategory[] = [
  { key: 'news', name: '体征 / NEWS 预警', patients: 6, pending: 3, tone: 'danger' },
  { key: 'lab-critical', name: '检验危急值', patients: 3, pending: 1, tone: 'warning' },
  { key: 'vasoactive', name: '血管活性药物', patients: 1, pending: 1, tone: 'primary' },
  { key: 'coagulation', name: '凝血指标异常', patients: 2, pending: 0, tone: 'info' },
]

/** 处置闭环患者 */
const disposalPatients: WarningDisposalPatient[] = [
  {
    id: 1,
    patientId: 2001,
    name: '陈建国',
    departmentName: '急诊科',
    departmentKey: 'emergency',
    news: 7,
    status: '待测评',
    severity: 'critical',
    stage: 'high-risk',
    vitals: { respiration: null, spo2: null, heartRate: null, temperature: null, systolic: null },
  },
  {
    id: 2,
    patientId: 1106,
    name: '赵德海',
    departmentName: '重症医学科',
    departmentKey: 'icu',
    news: null,
    status: '待测评',
    severity: 'critical',
    stage: 'high-risk',
    vitals: { respiration: null, spo2: null, heartRate: null, temperature: null, systolic: null },
  },
  {
    id: 3,
    patientId: 1107,
    name: '刘芳',
    departmentName: '重症医学科',
    departmentKey: 'icu',
    news: 4,
    status: '待测评',
    severity: 'major',
    stage: 'high-risk',
    vitals: { respiration: 20, spo2: 95, heartRate: 98, temperature: 37, systolic: 104 },
  },
  {
    id: 4,
    patientId: 1102,
    name: '罗永强',
    departmentName: '急诊科',
    departmentKey: 'emergency',
    news: 3,
    status: '待测评',
    severity: 'major',
    stage: 'high-risk',
    vitals: { respiration: 18, spo2: 92, heartRate: 88, temperature: 37, systolic: 112 },
  },
  {
    id: 5,
    patientId: 1108,
    name: '李国强',
    departmentName: '重症医学科',
    departmentKey: 'icu',
    news: 2,
    status: '待测评',
    severity: 'major',
    stage: 'high-risk',
    vitals: { respiration: 22, spo2: 91, heartRate: 76, temperature: 37, systolic: 96 },
  },
  {
    id: 6,
    patientId: 1103,
    name: '周德福',
    departmentName: '神经内科',
    departmentKey: 'neuro',
    news: 4,
    status: '干预中',
    severity: 'major',
    stage: 'nurse',
    vitals: { respiration: 19, spo2: 94, heartRate: 90, temperature: 37, systolic: 130 },
  },
  {
    id: 7,
    patientId: 1104,
    name: '赵桂英',
    departmentName: '急诊科',
    departmentKey: 'emergency',
    news: 3,
    status: '干预中',
    severity: 'major',
    stage: 'nurse',
    vitals: { respiration: 21, spo2: 93, heartRate: 102, temperature: 38, systolic: 105 },
  },
  {
    id: 8,
    patientId: 2002,
    name: '李秀兰',
    departmentName: '重症医学科',
    departmentKey: 'icu',
    news: 7,
    status: '干预中',
    severity: 'critical',
    stage: 'nurse',
    vitals: { respiration: 26, spo2: 88, heartRate: 112, temperature: 38, systolic: 92 },
  },
  {
    id: 9,
    patientId: 1101,
    name: '何秀英',
    departmentName: '重症医学科',
    departmentKey: 'icu',
    news: 5,
    status: '待干预',
    severity: 'critical',
    stage: 'doctor',
    vitals: { respiration: 24, spo2: 90, heartRate: 108, temperature: 36, systolic: 88 },
  },
  {
    id: 10,
    patientId: 2003,
    name: '王志强',
    departmentName: '心血管、内分泌内科',
    departmentKey: 'cardio',
    news: 5,
    status: '待干预',
    severity: 'critical',
    stage: 'doctor',
    vitals: { respiration: 18, spo2: 96, heartRate: 88, temperature: 37, systolic: 150 },
  },
  {
    id: 11,
    patientId: 2004,
    name: '赵敏',
    departmentName: '呼吸内科',
    departmentKey: 'resp',
    news: 6,
    status: '待干预',
    severity: 'critical',
    stage: 'doctor',
    vitals: { respiration: 28, spo2: 89, heartRate: 96, temperature: 37, systolic: 118 },
  },
  {
    id: 12,
    patientId: 2005,
    name: '刘建军',
    departmentName: '急诊科',
    departmentKey: 'emergency',
    news: 3,
    status: '已闭环',
    severity: 'minor',
    stage: 'review',
    vitals: { respiration: 17, spo2: 97, heartRate: 80, temperature: 36, systolic: 122 },
  },
]

/** 处置闭环 */
const disposal: WarningDisposalBoard = {
  updatedAt: '2026-10-27 14:23',
  stages: [
    {
      key: 'high-risk',
      name: '高危预警',
      hint: '预警记录待复核',
      count: 5,
      badge: '待测评',
      tone: 'danger',
    },
    {
      key: 'nurse',
      name: '护士测评',
      hint: '测评与体征复核',
      count: 3,
      badge: '干预中',
      tone: 'warning',
    },
    {
      key: 'doctor',
      name: '医生干预',
      hint: '干预记录与复评',
      count: 3,
      badge: '待干预',
      tone: 'primary',
    },
    {
      key: 'review',
      name: '复评结论',
      hint: '处置完成 / 持续跟踪',
      count: 1,
      badge: '已闭环',
      tone: 'success',
    },
  ],
  patients: disposalPatients,
}

/** 预警指标矩阵 */
const matrix: WarningIndicatorMatrix = {
  dates: [
    '10-16',
    '10-17',
    '10-18',
    '10-19',
    '10-20',
    '10-21',
    '10-22',
    '10-23',
    '10-24',
    '10-25',
    '10-26',
    '10-27',
  ],
  rows: [
    {
      key: 'news',
      name: 'NEWS 关注',
      tone: 'danger',
      values: [17, 25, 27, 30, 23, 23, 20, 18, 31, 32, 24, 23],
    },
    {
      key: 'critical',
      name: '危急值',
      tone: 'warning',
      values: [22, 20, 17, 13, 10, 10, 10, 13, 17, 24, 20, 17],
    },
    {
      key: 'vasoactive',
      name: '血管活性药物',
      tone: 'primary',
      values: [17, 18, 21, 25, 30, 30, 33, 33, 26, 21, 18, 17],
    },
    {
      key: 'coagulation',
      name: '凝血异常',
      tone: 'info',
      values: [43, 38, 33, 28, 24, 22, 22, 24, 28, 32, 38, 42],
    },
    {
      key: 'handled',
      name: '处置完成',
      tone: 'success',
      values: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 1],
    },
  ],
}

/** 近 30 日患者分析 */
const patientAnalysis: WarningPatientAnalysis = {
  total: 12,
  updatedAt: '2026-10-27 14:20',
  categories: [
    { key: 'news', name: '体征 / NEWS 预警', value: 6 },
    { key: 'lab-critical', name: '检验危急值', value: 3 },
    { key: 'vasoactive', name: '血管活性药物', value: 1 },
    { key: 'coagulation', name: '凝血指标异常', value: 2 },
  ],
}

/** 危重患者年龄分布 */
const ages: WarningAgeBucket[] = [
  { label: '18岁', value: 2 },
  { label: '18-44岁', value: 6 },
  { label: '45-59岁', value: 14 },
  { label: '60-74岁', value: 22 },
  { label: '75-89岁', value: 17 },
  { label: '≥90岁', value: 5 },
]

/** 全域数据范围 */
const scope: WarningScope = {
  organizations: 5,
  departments: 8,
  beds: 132,
  updatedAt: '14:23',
}

/** 读取预警总览仪表盘全部区块数据 */
export async function mockWarningDashboard(): Promise<WarningDashboardData> {
  await mockDelay(220)
  return JSON.parse(
    JSON.stringify({
      coverage,
      todayStats,
      ranking,
      analysis,
      disposal,
      matrix,
      patientAnalysis,
      ages,
      scope,
    }),
  ) as WarningDashboardData
}
