import type { NewsRiskLevel } from '@/features/emergency-dispatch/patient-detail/api/patient-news-api'
import type { NewsRecord } from '@/features/emergency-dispatch/patient-detail/types/patient-detail'
import { mockNewsHistory } from '@/mocks/patient-detail-mock'
import { isMockEnabled } from '@/utils/env'
import { httpGet } from '@/utils/request'

/** NEWS 评分单项 · 接口文档 4.4.11 */
export interface LatestNewsItem {
  itemCode: string
  itemName: string
  value: string
  score: number
}

/** 最新 NEWS 评分 · 接口文档 4.4.11 */
export interface LatestNewsScore {
  id: string
  patientId: string
  totalScore: number
  riskLevel: NewsRiskLevel
  items: LatestNewsItem[]
  ruleVersion: string
  source: 'SYSTEM' | 'HIS'
  insufficientData: boolean
  /** 后端时间为空时可能返回 null，映射层按空串处理。 */
  calculatedAt: string | null
}

const NEWS_LEVEL_OF_RISK: Record<NewsRiskLevel, NewsRecord['level']> = {
  LOW: 'low',
  LOW_MEDIUM: 'low',
  MEDIUM: 'medium',
  HIGH: 'high',
}

/** 获取最新 NEWS 评分 · GET /v1/patients/{patientId}/news/latest；mock 开启时返回本地演示数据。 */
export async function fetchLatestNewsScore(patientId: number): Promise<LatestNewsScore | null> {
  if (!isMockEnabled()) {
    return httpGet<LatestNewsScore>(`/v1/patients/${patientId}/news/latest`, { silent: true })
  }

  const rows = await mockNewsHistory(patientId)
  const latest = [...rows].sort((a, b) => b.scoredAt.localeCompare(a.scoredAt))[0]
  if (!latest) {
    return null
  }
  return {
    id: String(latest.id),
    patientId: String(patientId),
    totalScore: latest.score,
    riskLevel:
      latest.level === 'high' ? 'HIGH' : latest.level === 'medium' ? 'MEDIUM' : 'LOW',
    items: [],
    ruleVersion: 'NEWS2-2026',
    source: 'SYSTEM',
    insufficientData: false,
    calculatedAt: latest.scoredAt,
  }
}

/** 映射为风险评估区块展示用的 NEWS 记录。 */
export function toLatestNewsRecord(score: LatestNewsScore): NewsRecord {
  return {
    id: Number(score.id),
    scoredAt: score.calculatedAt ?? '',
    score: score.totalScore,
    // 未收录的风险等级按低危兜底，避免下游面板按等级查表时抛错。
    level: NEWS_LEVEL_OF_RISK[score.riskLevel] ?? 'low',
    scorerName: '',
    note: score.insufficientData ? '数据不足' : '',
  }
}
