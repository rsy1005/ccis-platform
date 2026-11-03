import type { Ref } from 'vue'
import type {
  ConsultationOpinion,
  ExaminationRecord,
  NewsLevel,
  NewsRecord,
  PatientDetail,
  PatientVitalSigns,
  PendingItem,
  PendingLevel,
  SummaryDimension,
  SummarySource,
  SummaryTone,
  TreatmentRecord,
  VitalSignsPoint,
} from '@/features/emergency-dispatch/patient-detail/types/patient-detail'
import { computed } from 'vue'
import { formatDate } from '@/utils/format-date'

const NEWS_LEVEL_LABELS: Record<NewsLevel, string> = {
  low: '低风险',
  medium: '中风险',
  high: '高风险',
}

const PENDING_LEVEL_LABELS: Record<PendingLevel, string> = {
  high: '紧急',
  medium: '一般',
  low: '低优先',
}

const PENDING_LEVEL_TONES: Record<PendingLevel, SummaryTone> = {
  high: 'red',
  medium: 'orange',
  low: 'gray',
}

const PENDING_LEVEL_ORDER: Record<PendingLevel, number> = {
  high: 0,
  medium: 1,
  low: 2,
}

export interface PatientSummarySources {
  detail: Ref<PatientDetail | null>
  vitalSigns: Ref<PatientVitalSigns | null>
  vitalSeries: Ref<VitalSignsPoint[]>
  newsHistory: Ref<NewsRecord[]>
  examinations: Ref<ExaminationRecord[]>
  treatments: Ref<TreatmentRecord[]>
  opinions: Ref<ConsultationOpinion[]>
  pendingItems: Ref<PendingItem[]>
}

function timeText(value: string) {
  return formatDate(value, 'MM-DD HH:mm')
}

function sortByTimeDesc<T>(rows: T[], pick: (row: T) => string): T[] {
  return [...rows].sort((a, b) => pick(b).localeCompare(pick(a)))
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

function riskToneOf(level: string): SummaryTone {
  if (level.includes('高')) {
    return 'red'
  }
  if (level.includes('中')) {
    return 'orange'
  }
  return 'gray'
}

function buildVitalsDimension(
  vitalSigns: PatientVitalSigns | null,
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

function buildExamsDimension(examinations: ExaminationRecord[]): SummaryDimension | null {
  if (examinations.length === 0) {
    return null
  }

  const latest = sortByTimeDesc(examinations, (row) => row.examinedAt)[0]
  const sources: SummarySource[] = sortByTimeDesc(examinations, (row) => row.examinedAt)
    .slice(0, 3)
    .map((row) => ({
      id: `exams-${row.id}`,
      at: timeText(row.examinedAt),
      tag: `${row.category} · ${row.departmentName}`,
      text: row.conclusion || row.status,
      actor: row.departmentName,
    }))

  return {
    key: 'exams',
    title: '检查',
    headline: latest ? `${latest.examName}：${latest.conclusion || latest.status}` : '暂无检查记录',
    meta: `${examinations.length} 项 · 最新 ${timeText(latest.examinedAt)}`,
    tone: examinations.some((row) => row.status === '待出报告') ? 'orange' : 'green',
    count: examinations.length,
    sources,
    sourceTab: 'overview',
  }
}

function buildTreatmentsDimension(treatments: TreatmentRecord[]): SummaryDimension | null {
  if (treatments.length === 0) {
    return null
  }

  const latest = sortByTimeDesc(treatments, (row) => row.treatedAt)[0]
  const sources: SummarySource[] = sortByTimeDesc(treatments, (row) => row.treatedAt)
    .slice(0, 3)
    .map((row) => ({
      id: `treatments-${row.id}`,
      at: timeText(row.treatedAt),
      tag: `${row.category} · ${row.status}`,
      text: row.content,
      actor: row.operatorName,
    }))

  return {
    key: 'treatments',
    title: '处置',
    headline: latest ? latest.content : '暂无处置记录',
    meta: `${treatments.length} 项 · 最新 ${timeText(latest.treatedAt)}`,
    tone: treatments.some((row) => row.status === '待执行') ? 'orange' : 'blue',
    count: treatments.length,
    sources,
    sourceTab: 'overview',
  }
}

function buildOpinionsDimension(opinions: ConsultationOpinion[]): SummaryDimension | null {
  if (opinions.length === 0) {
    return null
  }

  const latest = sortByTimeDesc(opinions, (row) => row.consultedAt)[0]
  const sources: SummarySource[] = sortByTimeDesc(opinions, (row) => row.consultedAt)
    .slice(0, 3)
    .map((row) => ({
      id: `opinions-${row.id}`,
      at: timeText(row.consultedAt),
      tag: `${row.departmentName} · ${row.expertTitle}`,
      text: row.opinion,
      actor: row.expertName,
    }))

  return {
    key: 'opinions',
    title: '会诊意见',
    headline: latest ? `${latest.expertName}：${latest.opinion}` : '暂无会诊意见',
    meta: `${opinions.length} 条 · 最新 ${timeText(latest.consultedAt)}`,
    tone: 'blue',
    count: opinions.length,
    sources,
    sourceTab: 'overview',
  }
}

function buildRisksDimension(
  detail: PatientDetail,
  newsHistory: NewsRecord[],
): SummaryDimension | null {
  const latestNews = sortByTimeDesc(newsHistory, (row) => row.scoredAt)[0]
  const seenNames = new Set<string>()
  const scoreRows = [...detail.patientScores]
    .sort((a, b) => b.scoredAt.localeCompare(a.scoredAt))
    .filter((row) => {
      if (seenNames.has(row.itemName)) {
        return false
      }
      seenNames.add(row.itemName)
      return true
    })

  if (!latestNews && scoreRows.length === 0) {
    return null
  }

  const headlineParts: string[] = []
  if (latestNews) {
    headlineParts.push(`NEWS ${latestNews.score} 分（${NEWS_LEVEL_LABELS[latestNews.level]}）`)
  }
  const topScore = scoreRows.find((row) => row.level.includes('高')) ?? scoreRows[0]
  if (topScore) {
    headlineParts.push(`${topScore.itemName} ${topScore.score}（${topScore.level}）`)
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
  for (const row of scoreRows) {
    sources.push({
      id: `risks-score-${row.id}`,
      at: timeText(row.scoredAt),
      tag: '患者评分',
      text: `${row.itemName} ${row.score} · ${row.level}`,
      actor: row.scorerName,
    })
  }

  const hasHigh =
    latestNews?.level === 'high' || scoreRows.some((row) => riskToneOf(row.level) === 'red')
  const hasMedium =
    latestNews?.level === 'medium' || scoreRows.some((row) => riskToneOf(row.level) === 'orange')

  return {
    key: 'risks',
    title: '风险',
    headline: headlineParts.join(' · '),
    meta: `${sources.length} 项 · 最新 ${timeText((latestNews ? latestNews.scoredAt : scoreRows[0]?.scoredAt) ?? '')}`,
    tone: hasHigh ? 'red' : hasMedium ? 'orange' : 'green',
    count: sources.length,
    sources,
    sourceTab: latestNews ? 'news-history' : 'scores',
  }
}

function buildTodosDimension(pendingItems: PendingItem[]): SummaryDimension | null {
  if (pendingItems.length === 0) {
    return null
  }

  const rows = [...pendingItems].sort((a, b) => {
    const levelDiff = PENDING_LEVEL_ORDER[a.level] - PENDING_LEVEL_ORDER[b.level]
    if (levelDiff !== 0) {
      return levelDiff
    }
    return (a.dueAt ?? '').localeCompare(b.dueAt ?? '')
  })
  const highCount = rows.filter((row) => row.level === 'high').length
  const nextDue = rows.find((row) => row.dueAt)?.dueAt

  const sources: SummarySource[] = rows.slice(0, 3).map((row) => ({
    id: `todos-${row.id}`,
    at: row.dueAt ? timeText(row.dueAt) : undefined,
    tag: `${row.category} · ${PENDING_LEVEL_LABELS[row.level]}`,
    text: row.title,
    actor: row.ownerName,
  }))

  return {
    key: 'todos',
    title: '待办',
    headline: `${rows.length} 项待办${highCount > 0 ? `，${highCount} 项紧急` : ''}：${rows[0].title}`,
    meta: nextDue ? `最近截止 ${timeText(nextDue)}` : '暂无截止时间',
    tone: PENDING_LEVEL_TONES[rows[0].level],
    count: rows.length,
    sources,
    sourceTab: 'overview',
  }
}

/**
 * 顶部统一摘要：把分散在生命体征、检查、处置、会诊意见、风险和未完成事项里的
 * 关键结论压成每个维度一句话，并保留可展开的原始来源记录。
 * 身份与主诉由页头承担，摘要不重复渲染。
 */
export function usePatientSummary(sources: PatientSummarySources) {
  const dimensions = computed<SummaryDimension[]>(() => {
    const detail = sources.detail.value
    if (!detail) {
      return []
    }
    return [
      buildVitalsDimension(sources.vitalSigns.value, sources.vitalSeries.value),
      buildExamsDimension(sources.examinations.value),
      buildTreatmentsDimension(sources.treatments.value),
      buildOpinionsDimension(sources.opinions.value),
      buildRisksDimension(detail, sources.newsHistory.value),
      buildTodosDimension(sources.pendingItems.value),
    ].filter((dimension): dimension is SummaryDimension => dimension !== null)
  })

  return { dimensions }
}
