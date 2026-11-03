import type {
  ConsultationOpinion,
  ExaminationRecord,
  PendingItem,
  TreatmentRecord,
} from '@/features/emergency-dispatch/patient-detail/types/patient-detail'
import { ref } from 'vue'
import {
  mockConsultationOpinions,
  mockExaminationRecords,
  mockPendingItems,
  mockTreatmentRecords,
} from '@/mocks/patient-detail-mock'

/**
 * 概览扩展数据（检查 / 处置 / 会诊意见 / 未完成事项）的加载层。
 * 与详情主数据分开加载，供概览 Tab 与顶部统一摘要共同消费。
 */
export function usePatientOverview() {
  const examinations = ref<ExaminationRecord[]>([])
  const treatments = ref<TreatmentRecord[]>([])
  const opinions = ref<ConsultationOpinion[]>([])
  const pendingItems = ref<PendingItem[]>([])
  const loading = ref(false)

  async function load(id: number) {
    loading.value = true
    try {
      const [examRows, treatmentRows, opinionRows, pendingRows] = await Promise.all([
        mockExaminationRecords(id),
        mockTreatmentRecords(id),
        mockConsultationOpinions(id),
        mockPendingItems(id),
      ])
      examinations.value = examRows
      treatments.value = treatmentRows
      opinions.value = opinionRows
      pendingItems.value = pendingRows
    } catch {
      examinations.value = []
      treatments.value = []
      opinions.value = []
      pendingItems.value = []
    } finally {
      loading.value = false
    }
  }

  return { examinations, treatments, opinions, pendingItems, loading, load }
}
