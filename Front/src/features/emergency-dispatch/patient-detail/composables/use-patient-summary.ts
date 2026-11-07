import type { Ref } from 'vue'
import type {
  NewsLevel,
  NewsRecord,
  PatientDetail,
  PatientOverview,
  PatientSummaryBlock,
  PatientSummaryOpinionItem,
  PatientSummaryRecordItem,
  PatientSummaryTodoItem,
  SummaryDimension,
  SummaryRiskLevel,
  SummarySource,
  SummaryTone,
  VitalSignsPoint,
} from '@/features/emergency-dispatch/patient-detail/types/patient-detail'
import { computed } from 'vue'
import { formatDate } from '@/utils/format-date'

const NEWS_LEVEL_LABELS: Record<NewsLevel, string> = {
  low: '低风险',
  medium: '中风险',
  high: '高风险',
}

const NEWS_LEVEL_RISK: Record<NewsLevel, SummaryRiskLevel> = {
  low: 'LOW',
  medium: 'MEDIUM',
  high: 'HIGH',
}

const RISK_LEVEL_LABELS: Record<SummaryRiskLevel, string> = {
  LOW: '低风险',
  MEDIUM: '中风险',
  HIGH: '高风险',
}

const RISK_LEVEL_TONES: Record<SummaryRiskLevel, SummaryTone> = {
  LOW: 'green',
  MEDIUM: 'orange',
  HIGH: 'red',
}

/** 待办原始状态码 → 中文；后端未收录的状态码原样展示。 */
const TODO_STATUS_LABELS: Record<string, string> = {
  PENDING: '待处理',
  PROCESSING: '处理中',
  COMPLETED: '已完成',
  CANCELLED: '已取消',
}

export interface PatientSummarySources {
  detail: Ref<PatientDetail | null>
  overview: Ref<PatientOverview | null>
  vitalSeries: Ref<VitalSignsPoint[]>
  newsHistory: Ref<NewsRecord[]>
}

function timeText(value: string) {
  return formatDate(value, 'MM-DD HH:mm')
}

/** 时间字段可能为空：空值当空串比较，避免排序时抛错中断整页渲染。 */
function sortByTimeDesc<T>(rows: T[], pick: (row: T) => string | null | undefined): T[] {
  return [...rows].sort((a, b) => (pick(b) ?? '').localeCompare(pick(a) ?? ''))
}

function deltaText(latest?: number, earliest?: number, unit = ''): string {
  if (latest === undefined || earliest === undefined) {
    return ''
  }
  const delta = Number((latest - earliest).toFixed(1))
  if (delta === 0) {
    return '持平'
  }
  return `${delta > 0 ? '↑' : '↓'}${Math.abs(delta)}${unit}`
}

function todoStatusLabel(status: string): string {
  return TODO_STATUS_LABELS[status] ?? status
}

/** 信息块条数说明：摘要每块最多 5 条。 */
function blockCountText(count: number, truncated: boolean): string {
  return truncated ? `${count} 项（仅显示最近 5 条）` : `${count} 项`
}

function buildVitalsDimension(
  vitalSigns: PatientOverview['vitalSigns'],
  vitalSeries: VitalSignsPoint[],
): SummaryDimension | null {
  const latest = vitalSeries[vitalSeries.length - 1] ?? null
  const earliest = vitalSeries[0] ?? null

  if (!latest && !vitalSigns) {
    return null
  }

  const source = latest ?? vitalSigns
  const parts: string[] = []
  const hrDelta = deltaText(latest?.heartRate, earliest?.heartRate)
  const spo2Delta = deltaText(latest?.oxygenSaturation, earliest?.oxygenSaturation)

  if (source?.heartRate !== undefined) {
    parts.push(`心率 ${source.heartRate} 次/分${hrDelta ? `（较 24h 前 ${hrDelta}）` : ''}`)
  }
  if (source?.systolicPressure !== undefined && source?.diastolicPressure !== undefined) {
    parts.push(`血压 ${source.systolicPressure}/${source.diastolicPressure} mmHg`)
  }
  if (source?.oxygenSaturation !== undefined) {
    parts.push(`SpO₂ ${source.oxygenSaturation}%${spo2Delta ? `（${spo2Delta}）` : ''}`)
  }
  if (source?.temperature !== undefined) {
    parts.push(`体温 ${source.temperature.toFixed(1)}℃`)
  }

  const sources: SummarySource[] = [...vitalSeries]
    .slice(-3)
    .reverse()
    .map((point) => ({
      id: `vitals-${point.measuredAt}`,
      at: timeText(point.measuredAt),
      tag: '体征时序',
      text: `T ${point.temperature ?? '—'}℃ · HR ${point.heartRate ?? '—'} · RR ${point.respiratoryRate ?? '—'} · BP ${point.systolicPressure ?? '—'}/${point.diastolicPressure ?? '—'} · SpO₂ ${point.oxygenSaturation ?? '—'}%`,
    }))

  if (sources.length === 0 && vitalSigns) {
    sources.push({
      id: 'vitals-snapshot',
      at: vitalSigns.measuredAt ? timeText(vitalSigns.measuredAt) : undefined,
      tag: vitalSigns.source || '监护设备',
      text: `T ${vitalSigns.temperature ?? '—'}℃ · HR ${vitalSigns.heartRate ?? '—'} · RR ${vitalSigns.respiratoryRate ?? '—'} · BP ${vitalSigns.systolicPressure ?? '—'}/${vitalSigns.diastolicPressure ?? '—'} · SpO₂ ${vitalSigns.oxygenSaturation ?? '—'}%`,
    })
  }

  return {
    key: 'vitals',
    title: '体征趋势',
    headline: parts.join(' · ') || '暂未采集生命体征',
    meta:
      vitalSeries.length > 0
        ? `近 24 小时 · ${vitalSeries.length} 个采样点`
        : vitalSigns?.measuredAt
          ? timeText(vitalSigns.measuredAt)
          : '—',
    tone: 'blue',
    count: sources.length,
    sources,
    sourceTab: vitalSeries.length > 0 ? 'vital-trend' : 'overview',
  }
}

/** 检查 / 处置块：条目只有标题、内容、时间与来源系统。 */
function buildRecordDimension(
  key: 'exams' | 'treatments',
  title: string,
  block: PatientSummaryBlock<PatientSummaryRecordItem>,
): SummaryDimension | null {
  if (block.items.length === 0) {
    return null
  }

  const rows = sortByTimeDesc(block.items, (row) => row.occurredAt ?? '')
  const latest = rows[0]
  const sources: SummarySource[] = rows.slice(0, 3).map((row) => ({
    id: `${key}-${row.id}`,
    at: row.occurredAt ? timeText(row.occurredAt) : undefined,
    tag: row.sourceSystem || title,
    text: row.content || row.title,
  }))

  return {
    key,
    title,
    headline: latest
      ? `${latest.title}${latest.content ? `：${latest.content}` : ''}`
      : `暂无${title}记录`,
    meta: `${blockCountText(block.items.length, block.truncated)} · 最新 ${latest.occurredAt ? timeText(latest.occurredAt) : '—'}`,
    tone: key === 'exams' ? 'green' : 'blue',
    count: block.items.length,
    sources,
    sourceTab: 'overview',
  }
}

function buildOpinionsDimension(
  block: PatientSummaryBlock<PatientSummaryOpinionItem>,
): SummaryDimension | null {
  if (block.items.length === 0) {
    return null
  }

  const rows = sortByTimeDesc(block.items, (row) => row.recordedAt ?? '')
  const latest = rows[0]
  const sources: SummarySource[] = rows.slice(0, 3).map((row) => ({
    id: `opinions-${row.id}`,
    at: row.recordedAt ? timeText(row.recordedAt) : undefined,
    tag: '会诊意见',
    text: row.content,
    actor: row.recorderName ?? undefined,
  }))

  return {
    key: 'opinions',
    title: '会诊意见',
    headline: `${latest.recorderName ?? '会诊'}：${latest.content}`,
    meta: `${blockCountText(block.items.length, block.truncated)} · 最新 ${latest.recordedAt ? timeText(latest.recordedAt) : '—'}`,
    tone: 'blue',
    count: block.items.length,
    sources,
    sourceTab: 'overview',
  }
}

/** 风险 = 最新 NEWS + 未闭环预警。 */
function buildRisksDimension(
  overview: PatientOverview,
  newsHistory: NewsRecord[],
): SummaryDimension | null {
  const latestNews = sortByTimeDesc(newsHistory, (row) => row.scoredAt)[0]
  const score = overview.latestNewsScore ?? latestNews?.score ?? null
  const risk = overview.latestNewsRisk ?? (latestNews ? NEWS_LEVEL_RISK[latestNews.level] : null)
  const warnings = overview.risks.items

  if (score === null && warnings.length === 0) {
    return null
  }

  const headlineParts: string[] = []
  if (score !== null) {
    headlineParts.push(`NEWS ${score} 分${risk ? `（${RISK_LEVEL_LABELS[risk]}）` : ''}`)
  }
  if (warnings.length > 0) {
    headlineParts.push(`未闭环预警 ${warnings.length} 项：${warnings[0].warningName ?? '—'}`)
  }

  const sources: SummarySource[] = []
  if (latestNews) {
    sources.push({
      id: 'risks-news',
      at: timeText(latestNews.scoredAt),
      tag: 'NEWS',
      text: `${latestNews.score} 分 · ${NEWS_LEVEL_LABELS[latestNews.level]}`,
      actor: latestNews.scorerName,
    })
  }
  for (const warning of warnings) {
    sources.push({
      id: `risks-warning-${warning.id}`,
      at: warning.triggeredAt ? timeText(warning.triggeredAt) : undefined,
      tag: warning.severity ?? '预警',
      text: warning.warningName ?? warning.description ?? '—',
      actor: warning.status ?? undefined,
    })
  }

  const level = overview.riskLevel ?? risk

  return {
    key: 'risks',
    title: '风险',
    headline: headlineParts.join(' · '),
    meta: `${sources.length} 项 · 最新 ${latestNews ? timeText(latestNews.scoredAt) : warnings[0]?.triggeredAt ? timeText(warnings[0].triggeredAt) : '—'}`,
    tone: level ? RISK_LEVEL_TONES[level] : 'gray',
    count: sources.length,
    sources,
    sourceTab: score !== null ? 'news-history' : 'overview',
  }
}

/** 待办块：检验未回报 + 转运未完成。 */
function buildTodosDimension(
  block: PatientSummaryBlock<PatientSummaryTodoItem>,
): SummaryDimension | null {
  if (block.items.length === 0) {
    return null
  }

  const pendingCount = block.items.filter((row) => row.status === 'PENDING').length
  const nextDue = block.items.find((row) => row.dueAt)?.dueAt
  const sources: SummarySource[] = block.items.slice(0, 3).map((row) => ({
    id: `todos-${row.id}`,
    at: row.dueAt ? timeText(row.dueAt) : undefined,
    tag: todoStatusLabel(row.status),
    text: row.item,
  }))

  return {
    key: 'todos',
    title: '待办',
    headline: `${block.items.length} 项待办${pendingCount > 0 ? `，${pendingCount} 项未处理` : ''}：${block.items[0].item}`,
    meta: nextDue
      ? `最近截止 ${timeText(nextDue)}`
      : blockCountText(block.items.length, block.truncated),
    tone: pendingCount > 0 ? 'orange' : 'blue',
    count: block.items.length,
    sources,
    sourceTab: 'overview',
  }
}

/**
 * 顶部统一摘要：把摘要接口里的生命体征、检查、处置、会诊意见、风险和待办
 * 压成每个维度一句话，并保留可展开的原始来源记录。
 * 身份与主诉由页头承担，摘要不重复渲染。
 */
export function usePatientSummary(sources: PatientSummarySources) {
  const dimensions = computed<SummaryDimension[]>(() => {
    if (!sources.detail.value) {
      return []
    }
    const overview = sources.overview.value
    return [
      buildVitalsDimension(overview?.vitalSigns ?? null, sources.vitalSeries.value),
      overview ? buildRecordDimension('exams', '检查', overview.exams) : null,
      overview ? buildRecordDimension('treatments', '处置', overview.treatments) : null,
      overview ? buildOpinionsDimension(overview.opinions) : null,
      overview ? buildRisksDimension(overview, sources.newsHistory.value) : null,
      overview ? buildTodosDimension(overview.todos) : null,
    ].filter((dimension): dimension is SummaryDimension => dimension !== null)
  })

  return { dimensions }
}
