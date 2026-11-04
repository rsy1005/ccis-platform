import type { ClinicalRecord } from '@/features/emergency-dispatch/patient-detail/api/patient-clinical-records-api'
import type { MedicationRecordItem } from '@/features/emergency-dispatch/patient-detail/api/patient-medication-records-api'
import type { NursingRecordItem } from '@/features/emergency-dispatch/patient-detail/api/patient-nursing-records-api'
import { ref } from 'vue'
import { fetchClinicalRecords } from '@/features/emergency-dispatch/patient-detail/api/patient-clinical-records-api'
import { fetchMedicationRecords } from '@/features/emergency-dispatch/patient-detail/api/patient-medication-records-api'
import { fetchNursingRecords } from '@/features/emergency-dispatch/patient-detail/api/patient-nursing-records-api'

/**
 * 患者详情「病程记录 / 用药记录 / 护理记录」三个 Tab 的加载层。
 * 三个接口独立封装，这里并行加载，共用同一个 loading 状态。
 */
export function usePatientRecords() {
  const clinicalRecords = ref<ClinicalRecord[]>([])
  const medicationRecords = ref<MedicationRecordItem[]>([])
  const nursingRecords = ref<NursingRecordItem[]>([])
  const loading = ref(false)
  /** 请求失败时置位，三个 Tab 据此区分「没有数据」和「加载失败」。 */
  const failed = ref(false)

  async function load(id: number) {
    loading.value = true
    failed.value = false
    try {
      const [clinicalPage, medicationPage, nursingPage] = await Promise.all([
        fetchClinicalRecords(id, { pageNum: 1, pageSize: 100 }),
        fetchMedicationRecords(id, { pageNum: 1, pageSize: 100 }),
        fetchNursingRecords(id, { pageNum: 1, pageSize: 100 }),
      ])
      clinicalRecords.value = clinicalPage.list
      medicationRecords.value = medicationPage.list
      nursingRecords.value = nursingPage.list
    } catch {
      clinicalRecords.value = []
      medicationRecords.value = []
      nursingRecords.value = []
      failed.value = true
    } finally {
      loading.value = false
    }
  }

  return { clinicalRecords, medicationRecords, nursingRecords, loading, failed, load }
}
