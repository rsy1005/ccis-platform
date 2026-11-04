import type { NewsRecord } from '@/features/emergency-dispatch/patient-detail/types/patient-detail'
import { ref } from 'vue'
import { fetchNewsHistory, toNewsRecords } from '@/features/emergency-dispatch/patient-detail/api/patient-news-api'
import {
  fetchLatestNewsScore,
  toLatestNewsRecord,
} from '@/features/emergency-dispatch/patient-detail/api/patient-news-latest-api'

/**
 * NEWS 数据加载层：历史列表与最新一条分别取两个接口。
 * 最新评分接口无数据时，回退到历史列表中的最新记录。
 */
export function usePatientNews() {
  const newsHistory = ref<NewsRecord[]>([])
  const latestNews = ref<NewsRecord | null>(null)
  const newsLoading = ref(false)
  const latestLoading = ref(false)

  async function load(id: number) {
    newsLoading.value = true
    latestLoading.value = true
    try {
      const [historyPage, latestScore] = await Promise.all([
        fetchNewsHistory(id, { pageNum: 1, pageSize: 100 }),
        fetchLatestNewsScore(id),
      ])
      const rows = toNewsRecords(historyPage)
      newsHistory.value = rows
      latestNews.value = latestScore ? toLatestNewsRecord(latestScore) : (rows[0] ?? null)
    } catch {
      newsHistory.value = []
      latestNews.value = null
    } finally {
      newsLoading.value = false
      latestLoading.value = false
    }
  }

  return { newsHistory, latestNews, newsLoading, latestLoading, load }
}
