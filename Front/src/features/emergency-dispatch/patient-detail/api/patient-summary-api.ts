import type {
  PatientDetail,
  PatientOverview,
  PatientSummary,
  PatientSummaryBlock,
  PatientSummaryOpinionItem,
  PatientSummaryQuery,
  PatientSummaryRecordItem,
  PatientSummaryTodoItem,
  PatientSummaryWarningItem,
  PatientVitalSigns,
  SummaryRiskLevel,
} from '@/features/emergency-dispatch/patient-detail/types/patient-detail'
import type {
  Gender,
  PatientRow,
  PatientStage,
} from '@/features/emergency-dispatch/patient-list/types/patient'
import { mockPatientSummary } from '@/mocks/patient-detail-mock'
import { isMockEnabled } from '@/utils/env'
import { httpGet } from '@/utils/request'

/** 后端性别编码 → 页面性别；未知编码统一按未知处理。 */
const GENDER: Record<string, Gender> = {
  MALE: 'male',
  FEMALE: 'female',
  UNKNOWN: 'unknown',
}

/** 后端业务阶段 → 页面阶段。 */
const STAGE: Record<string, PatientStage> = {
  PENDING: 'pending',
  PROCESSING: 'treating',
  DONE: 'discharged',
}

/**
 * 摘要要聚合体征、记录、意见等多个来源，慢于普通查询；
 * 单独放宽超时，避免和其它页面的 15s 共用一套时限。
 */
const SUMMARY_TIMEOUT_MS = 30_000

/**
 * 患者统一情况摘要 · GET /v1/patients/{patientId}/summary。
 * 详情页的患者身份与主诉以本接口为准，避免用演示数据串到别的患者。
 */
export function fetchPatientSummary(
  patientId: number,
  query: PatientSummaryQuery = {},
): Promise<PatientSummary> {
  if (!isMockEnabled()) {
    // silent：失败原因由详情页在空态里展示，避免再弹一条通用提示。
    return httpGet<PatientSummary>(`/v1/patients/${patientId}/summary`, {
      params: query,
      timeout: SUMMARY_TIMEOUT_MS,
      silent: true,
    })
  }
  return mockPatientSummary(patientId)
}

type RawRecord = Record<string, unknown>

function asRecord(value: unknown): RawRecord {
  return value !== null && typeof value === 'object' ? (value as RawRecord) : {}
}

function text(value: unknown): string | null {
  return typeof value === 'string' && value.length > 0 ? value : null
}

function numberOrUndefined(value: unknown): number | undefined {
  if (typeof value === 'number') {
    return Number.isFinite(value) ? value : undefined
  }
  if (typeof value === 'string' && value.trim() !== '') {
    const parsed = Number(value)
    return Number.isFinite(parsed) ? parsed : undefined
  }
  return undefined
}

/** 摘要 → 详情页主数据；病历、评分、转诊等记录由各 Tab 的独立接口加载。 */
export function toPatientDetail(summary: PatientSummary): PatientDetail {
  // header 缺失时不阻断页面，主诉按空处理。
  const header = summary.header as Partial<PatientSummary['header']> | undefined
  const patient: PatientRow = {
    id: Number(summary.patientId),
    patientNo: summary.patientNo ?? '',
    name: summary.name,
    gender: GENDER[summary.gender] ?? 'unknown',
    age: summary.age ?? 0,
    phone: '',
    organizationName: '',
    departmentName: '',
    bedNo: null,
    chiefComplaint: header?.chiefComplaint ?? '',
    relatedEventNo: null,
    stage: STAGE[summary.stage] ?? 'pending',
    createdAt: '',
    identityStatus: summary.identityStatus,
  }

  return {
    patient,
    caseRecords: [],
    medicationRecords: [],
    nursingRecords: [],
    patientScores: [],
    referralRecords: [],
    dispatchRecords: [],
  }
}

/** 摘要风险等级缺省或非法时按无等级处理。 */
function toRiskLevel(value: string | null): SummaryRiskLevel | null {
  return value === 'LOW' || value === 'MEDIUM' || value === 'HIGH' ? value : null
}

function sourceNames(raw: unknown): string[] {
  if (!Array.isArray(raw)) {
    return []
  }
  return raw
    .map((source) => (typeof source === 'string' ? source : text(asRecord(source).system)))
    .filter((name): name is string => name !== null)
}

/**
 * 取一个信息块。
 * 后端实现以对象返回（EXAM/TREATMENT…），接口文档示例以数组返回（key 字段），两种都兼容，
 * 避免服务端版本差异导致整页渲染失败。
 */
function blockOf(raw: unknown, key: string): PatientSummaryBlock<unknown> {
  if (Array.isArray(raw)) {
    const block = asRecord(raw.find((item) => asRecord(item).key === key))
    return {
      items: Array.isArray(block.items) ? block.items : [],
      truncated: block.truncated === true,
      sources: sourceNames(block.sources),
    }
  }
  const block = asRecord(asRecord(raw)[key])
  return {
    items: Array.isArray(block.items) ? block.items : [],
    truncated: block.truncated === true,
    sources: sourceNames(block.sources),
  }
}

function toRecordItem(raw: unknown): PatientSummaryRecordItem {
  const item = asRecord(raw)
  return {
    id: String(item.id ?? item.recordId ?? item.label ?? item.at ?? ''),
    title: text(item.title) ?? text(item.label) ?? '—',
    content: text(item.content) ?? text(item.value),
    occurredAt: text(item.occurredAt) ?? text(item.at),
    sourceSystem: text(item.sourceSystem) ?? text(item.system) ?? 'LOCAL',
  }
}

function toOpinionItem(raw: unknown): PatientSummaryOpinionItem {
  const item = asRecord(raw)
  return {
    id: String(item.id ?? item.consultationId ?? item.at ?? ''),
    consultationId: String(item.consultationId ?? item.id ?? ''),
    content: text(item.content) ?? text(item.value) ?? '',
    recorderName: text(item.recorderName) ?? text(item.label),
    recordedAt: text(item.recordedAt) ?? text(item.at),
  }
}

function toWarningItem(raw: unknown): PatientSummaryWarningItem {
  const item = asRecord(raw)
  return {
    id: String(item.id ?? item.warningNo ?? item.at ?? ''),
    warningNo: text(item.warningNo),
    severity: text(item.severity),
    warningName: text(item.warningName) ?? text(item.label),
    description: text(item.description) ?? text(item.value),
    triggeredAt: text(item.triggeredAt) ?? text(item.at),
    status: text(item.status),
  }
}

function toTodoItem(raw: unknown): PatientSummaryTodoItem {
  const item = asRecord(raw)
  return {
    id: String(item.id ?? item.item ?? item.at ?? ''),
    item: text(item.item) ?? text(item.title) ?? text(item.value) ?? '—',
    status: text(item.status) ?? 'PENDING',
    dueAt: text(item.dueAt) ?? text(item.at),
  }
}

function toBlock<T>(raw: unknown, key: string, map: (item: unknown) => T): PatientSummaryBlock<T> {
  const block = blockOf(raw, key)
  return {
    items: block.items.map(map),
    truncated: block.truncated,
    sources: block.sources,
  }
}

/**
 * 摘要 → 概览 Tab 视图。
 * 检查 / 处置 / 会诊意见 / 风险 / 待办直接用摘要信息块，每块最多 5 条；
 * 生命体征快照取 vitalsTrend.latest，时序曲线仍由 /vitals 接口单独加载。
 */
export function toPatientOverview(summary: PatientSummary): PatientOverview {
  const header = summary.header as Partial<PatientSummary['header']> | undefined
  const trend = summary.vitalsTrend as Partial<PatientSummary['vitalsTrend']> | undefined
  const latest = trend?.latest ? asRecord(trend.latest) : null
  const vitalSigns: PatientVitalSigns | null = latest
    ? {
        temperature: numberOrUndefined(latest.temp),
        heartRate: numberOrUndefined(latest.hr),
        respiratoryRate: numberOrUndefined(latest.rr),
        systolicPressure: numberOrUndefined(latest.sbp),
        diastolicPressure: numberOrUndefined(latest.dbp),
        oxygenSaturation: numberOrUndefined(latest.spo2),
        measuredAt: text(latest.measuredAt) ?? text(latest.recordedAt) ?? undefined,
      }
    : null

  const blocks = summary.blocks as unknown

  return {
    vitalSigns,
    exams: toBlock(blocks, 'EXAM', toRecordItem),
    treatments: toBlock(blocks, 'TREATMENT', toRecordItem),
    opinions: toBlock(blocks, 'OPINION', toOpinionItem),
    risks: toBlock(blocks, 'RISK', toWarningItem),
    todos: toBlock(blocks, 'TODO', toTodoItem),
    latestNewsScore: numberOrUndefined(header?.newsLatest) ?? null,
    latestNewsRisk: toRiskLevel(text(header?.newsRisk)),
    riskLevel: toRiskLevel(text(header?.riskLevel)),
    sourceSystems: sourceNames(summary.sources),
  }
}
