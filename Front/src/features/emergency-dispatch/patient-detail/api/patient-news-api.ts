import type {
  NewsLevel,
  NewsRecord,
} from '@/features/emergency-dispatch/patient-detail/types/patient-detail'
import { mockNewsHistory } from '@/mocks/patient-detail-mock'
import { isMockEnabled } from '@/utils/env'
import { httpGet } from '@/utils/request'

/** NEWS 评分历史查询参数 · 接口文档 4.4.12 */
export interface NewsHistoryQuery {
  startTime?: string
  endTime?: string
  pageNum?: number
  pageSize?: number
}

/** NEWS 评分风险等级 · 接口文档 4.4.12 */
export type NewsRiskLevel = 'LOW' | 'LOW_MEDIUM' | 'MEDIUM' | 'HIGH'

/** NEWS 评分历史记录 · 接口文档 4.4.12 */
export interface NewsHistoryRecord {
  id: string
  totalScore: number
  riskLevel: NewsRiskLevel
  source: 'SYSTEM' | 'HIS'
  ruleVersion: string
  insufficientData: boolean
  /** 后端时间为空时可能返回 null，映射层按空串处理。 */
  calculatedAt: string | null
}

/** NEWS 评分历史查询响应 · 接口文档 4.4.12 */
export interface NewsHistoryPage {
  pageNum: number
  pageSize: number
  total: number
  list: NewsHistoryRecord[]
}

const NEWS_LEVEL_OF_RISK: Record<NewsRiskLevel, NewsLevel> = {
  LOW: 'low',
  LOW_MEDIUM: 'low',
  MEDIUM: 'medium',
  HIGH: 'high',
}

function byCalculatedAtAsc(a: NewsHistoryRecord, b: NewsHistoryRecord) {
  return new Date(a.calculatedAt ?? 0).getTime() - new Date(b.calculatedAt ?? 0).getTime()
}

/** NEWS 评分历史查询 · GET /v1/patients/{patientId}/news/history；mock 开启时返回本地演示数据。 */
export async function fetchNewsHistory(
  patientId: number,
  query: NewsHistoryQuery = {},
): Promise<NewsHistoryPage> {
  if (!isMockEnabled()) {
    return httpGet<NewsHistoryPage>(`/v1/patients/${patientId}/news/history`, {
      params: query,
      silent: true,
    })
  }

  const rows = await mockNewsHistory(patientId)
  const all: NewsHistoryRecord[] = [...rows]
    .sort((a, b) => new Date(a.scoredAt).getTime() - new Date(b.scoredAt).getTime())
    .map((row) => ({
      id: String(row.id),
      totalScore: row.score,
      riskLevel: row.level === 'high' ? 'HIGH' : row.level === 'medium' ? 'MEDIUM' : 'LOW',
      source: 'SYSTEM',
      ruleVersion: 'NEWS2-2026',
      insufficientData: false,
      calculatedAt: row.scoredAt,
    }))
  const pageNum = query.pageNum ?? 1
  const pageSize = query.pageSize ?? 20
  const start = (pageNum - 1) * pageSize
  return {
    pageNum,
    pageSize,
    total: all.length,
    list: all.slice(start, start + pageSize),
  }
}

/** 映射为页面 NEWS 历史记录，按评分时间倒序（组件按最新在前展示）。 */
export function toNewsRecords(page: NewsHistoryPage): NewsRecord[] {
  return [...page.list]
    .sort(byCalculatedAtAsc)
    .reverse()
    .map((item) => ({
      id: Number(item.id),
      scoredAt: item.calculatedAt ?? '',
      score: item.totalScore,
      // 后端出现未收录的风险等级时按低危展示：面板按等级查色板，缺值会直接抛错。
      level: NEWS_LEVEL_OF_RISK[item.riskLevel] ?? 'low',
      scorerName: '',
      note: item.insufficientData ? '数据不足' : '',
    }))
}
