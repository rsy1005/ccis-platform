import type {
  WarningActionKey,
  WarningActionResponse,
  WarningFunnelStep,
  WarningLedgerDetail,
  WarningLedgerFilter,
  WarningLedgerRow,
  WarningStatusKey,
  WarningTimelineItem,
  WarningVitals,
} from '@/features/hospital-warning/warning-overview/types/warning-overview'
import type { PageData, PageQuery } from '@/shared/types/page-result'
import { WARNING_ACTION_LABELS } from '@/features/hospital-warning/warning-overview/constants/warning-theme'
import { mockDelay } from '@/mocks/mock-delay'
import { formatDate } from '@/utils/format-date'

/**
 * 预警台账演示数据。
 * 覆盖列表、详情、处置动作与闭环漏斗，仅用于跑通页面，不作为正式接口字段。
 */

interface LedgerSeed extends WarningLedgerRow {
  news: number | null
  vitals: WarningVitals
}

const rows: LedgerSeed[] = [
  {
    id: 'W-20261028-014',
    patientId: 2001,
    patientName: '陈建国',
    departmentKey: 'cardio',
    departmentName: '心血管、内分泌内科',
    severity: 'critical',
    indicator: '肌钙蛋白 I',
    summary: '肌钙蛋白 I 12.5 ng/mL，心电图 V1-V4 ST 段抬高，疑似急性心肌梗死。',
    status: 'pending',
    createdAt: '2026-10-28 10:42',
    owner: '李医生',
    handledAt: null,
    news: 6,
    vitals: { respiration: 24, spo2: 92, heartRate: 118, temperature: 37, systolic: 96 },
  },
  {
    id: 'W-20261028-013',
    patientId: 1101,
    patientName: '何秀英',
    departmentKey: 'emergency',
    departmentName: '急诊科',
    severity: 'critical',
    indicator: 'GCS',
    summary: 'GCS 7 分，SpO2 88%，呼吸抑制，已触发院前危急预警。',
    status: 'processing',
    createdAt: '2026-10-28 10:31',
    owner: '王护士',
    handledAt: null,
    news: 8,
    vitals: { respiration: 10, spo2: 88, heartRate: 132, temperature: 36, systolic: 88 },
  },
  {
    id: 'W-20261028-012',
    patientId: 2004,
    patientName: '赵敏',
    departmentKey: 'icu',
    departmentName: '重症医学科',
    severity: 'major',
    indicator: 'NEWS 评分',
    summary: 'NEWS 7 分，乳酸 4.6 mmol/L，血压进行性下降。',
    status: 'processing',
    createdAt: '2026-10-28 10:18',
    owner: '张医生',
    handledAt: '2026-10-28 10:26',
    news: 7,
    vitals: { respiration: 28, spo2: 90, heartRate: 126, temperature: 39, systolic: 84 },
  },
  {
    id: 'W-20261028-011',
    patientId: 2003,
    patientName: '王志强',
    departmentKey: 'resp',
    departmentName: '呼吸内科',
    severity: 'major',
    indicator: 'SpO2',
    summary: 'SpO2 88%，呼吸 30 次/分，氧疗后无改善。',
    status: 'pending',
    createdAt: '2026-10-28 10:05',
    owner: '未分配',
    handledAt: null,
    news: 5,
    vitals: { respiration: 30, spo2: 88, heartRate: 112, temperature: 38, systolic: 108 },
  },
  {
    id: 'W-20261028-010',
    patientId: 2005,
    patientName: '刘建军',
    departmentKey: 'neuro',
    departmentName: '神经内科',
    severity: 'critical',
    indicator: 'NIHSS',
    summary: 'NIHSS 12 分，右侧肢体肌力 0 级，发病 90 分钟内。',
    status: 'closed',
    createdAt: '2026-10-28 09:52',
    owner: '刘医生',
    handledAt: '2026-10-28 10:01',
    news: 6,
    vitals: { respiration: 20, spo2: 95, heartRate: 96, temperature: 37, systolic: 156 },
  },
  {
    id: 'W-20261028-009',
    patientId: 1103,
    patientName: '周德福',
    departmentKey: 'town-general',
    departmentName: '镇西镇卫生院',
    severity: 'minor',
    indicator: '心率',
    summary: '心率 132 次/分、血压 92/56 mmHg，基层采集数据触发低危预警。',
    status: 'escalated',
    createdAt: '2026-10-28 09:40',
    owner: '基层医生',
    handledAt: null,
    news: null,
    vitals: { respiration: null, spo2: 94, heartRate: 132, temperature: null, systolic: 92 },
  },
  {
    id: 'W-20261028-008',
    patientId: 1102,
    patientName: '罗永强',
    departmentKey: 'county-emergency',
    departmentName: '威远县人民医院',
    severity: 'major',
    indicator: '凝血功能',
    summary: 'D-二聚体 5.8 mg/L，凝血酶原时间延长。',
    status: 'ignored',
    createdAt: '2026-10-28 09:25',
    owner: '陈医生',
    handledAt: null,
    news: 3,
    vitals: { respiration: 18, spo2: 97, heartRate: 84, temperature: 36, systolic: 124 },
  },
  {
    id: 'W-20261028-007',
    patientId: 2002,
    patientName: '李秀兰',
    departmentKey: 'general',
    departmentName: '普外科',
    severity: 'minor',
    indicator: '体温',
    summary: '体温 39.6℃，术后第 2 天，需排查感染。',
    status: 'closed',
    createdAt: '2026-10-28 09:12',
    owner: '孙医生',
    handledAt: '2026-10-28 09:20',
    news: 4,
    vitals: { respiration: 22, spo2: 96, heartRate: 104, temperature: 40, systolic: 112 },
  },
  {
    id: 'W-20261028-006',
    patientId: 1104,
    patientName: '赵桂英',
    departmentKey: 'town-general',
    departmentName: '连界镇卫生院',
    severity: 'major',
    indicator: 'NEWS 评分',
    summary: 'NEWS 6 分，血氧 91%，建议上转县域医院。',
    status: 'processing',
    createdAt: '2026-10-28 08:58',
    owner: '基层医生',
    handledAt: '2026-10-28 09:06',
    news: 6,
    vitals: { respiration: 26, spo2: 91, heartRate: 108, temperature: 38, systolic: 100 },
  },
  {
    id: 'W-20261028-005',
    patientId: 1106,
    patientName: '赵德海',
    departmentKey: 'county-emergency',
    departmentName: '威远县人民医院',
    severity: 'critical',
    indicator: '血管活性药物',
    summary: '去甲肾上腺素 0.12 μg/kg/min 持续泵入，血压仍低于目标值。',
    status: 'closed',
    createdAt: '2026-10-28 08:40',
    owner: '陈医生',
    handledAt: '2026-10-28 08:52',
    news: null,
    vitals: { respiration: 24, spo2: 93, heartRate: 128, temperature: 37, systolic: 78 },
  },
]

function toRow(seed: LedgerSeed): WarningLedgerRow {
  return {
    id: seed.id,
    patientId: seed.patientId,
    patientName: seed.patientName,
    departmentKey: seed.departmentKey,
    departmentName: seed.departmentName,
    severity: seed.severity,
    indicator: seed.indicator,
    summary: seed.summary,
    status: seed.status,
    createdAt: seed.createdAt,
    owner: seed.owner,
    handledAt: seed.handledAt,
  }
}

/** 依据状态生成时间线，避免为每条预警单独维护 */
function buildTimeline(seed: LedgerSeed): WarningTimelineItem[] {
  const timeline: WarningTimelineItem[] = [
    { time: seed.createdAt, text: `触发预警：${seed.indicator}`, tone: 'danger' },
  ]
  if (seed.status === 'ignored') {
    timeline.push({ time: seed.createdAt, text: '已忽略该预警', tone: 'default' })
    return timeline
  }
  if (seed.status !== 'pending') {
    timeline.push({ time: seed.createdAt, text: `${seed.owner} 已确认预警`, tone: 'default' })
  }
  if (seed.handledAt) {
    timeline.push({ time: seed.handledAt, text: '完成床旁处置并记录', tone: 'default' })
  }
  if (seed.status === 'closed') {
    timeline.push({ time: seed.handledAt ?? seed.createdAt, text: '预警已闭环', tone: 'success' })
  }
  if (seed.status === 'escalated') {
    timeline.push({
      time: seed.handledAt ?? seed.createdAt,
      text: '已升级上报上级医院',
      tone: 'danger',
    })
  }
  return timeline
}

/** 台账列表 · GET /api/v1/warnings（服务端分页与筛选） */
export async function mockWarningLedger(
  query: PageQuery & WarningLedgerFilter,
): Promise<PageData<WarningLedgerRow>> {
  await mockDelay(200)
  const { pageNum, pageSize, department = '', severity = '' } = query
  const filtered = rows.filter(
    (item) =>
      (!department || item.departmentName === department) &&
      (!severity || item.severity === severity),
  )
  const start = (pageNum - 1) * pageSize
  return {
    list: filtered.slice(start, start + pageSize).map(toRow),
    total: filtered.length,
  }
}

/** 预警详情 · GET /api/v1/warnings/{id} */
export async function mockWarningDetail(id: string): Promise<WarningLedgerDetail> {
  await mockDelay(160)
  const seed = rows.find((item) => item.id === id)
  if (!seed) {
    throw new Error('预警不存在')
  }
  return {
    ...toRow(seed),
    news: seed.news,
    vitals: { ...seed.vitals },
    timeline: buildTimeline(seed),
  }
}

/** 闭环漏斗 */
export async function mockWarningFunnel(): Promise<WarningFunnelStep[]> {
  await mockDelay(180)
  return [
    { key: 'total', name: '触发预警', value: 328 },
    { key: 'confirmed', name: '已确认', value: 312 },
    { key: 'handled', name: '已处置', value: 291 },
    { key: 'closed', name: '已闭环', value: 264 },
  ]
}

const TRANSITIONS: Record<WarningActionKey, { from: WarningStatusKey[]; to: WarningStatusKey }> = {
  confirm: { from: ['pending'], to: 'processing' },
  process: { from: ['processing'], to: 'processing' },
  close: { from: ['processing'], to: 'closed' },
  escalate: { from: ['pending', 'processing'], to: 'escalated' },
  ignore: { from: ['pending'], to: 'ignored' },
}

/** 处置动作 · POST /api/v1/warnings/{id}/actions */
export async function mockWarningAction(
  id: string,
  action: WarningActionKey,
): Promise<WarningActionResponse> {
  await mockDelay(220)
  const seed = rows.find((item) => item.id === id)
  if (!seed) {
    throw new Error('预警不存在')
  }
  const transition = TRANSITIONS[action]
  if (!transition.from.includes(seed.status)) {
    throw new Error('当前状态不支持该操作')
  }
  const time = formatDate(new Date())
  seed.status = transition.to
  if (action === 'process' && !seed.handledAt) {
    seed.handledAt = time
  }
  if (action === 'confirm' && seed.owner === '未分配') {
    seed.owner = '当前用户'
  }
  return {
    id: seed.id,
    status: seed.status,
    handledAt: seed.handledAt,
    owner: seed.owner,
    actionLabel: WARNING_ACTION_LABELS[action],
    time,
  }
}
