import type { GrassrootsConsultationRow } from '@/shared/api/grassroots-consultation-api'
import type { TransferRow } from '@/shared/api/hospital-transfer-api'
import { ElMessage } from 'element-plus'
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { ensureTransferFromConsultation } from '@/shared/api/hospital-transfer-api'
import { showActionError } from '@/utils/request'

/** 基层会诊队列的行操作：进入会诊工作区、发起患者转诊。 */
export function useConsultationQueueActions() {
  const router = useRouter()
  const transferDialogVisible = ref(false)
  const transferRow = ref<TransferRow | null>(null)
  const transferringId = ref('')

  /** 进入统一会诊工作区：按行 id 打开对应患者的会诊。 */
  function enterConsultation(row: GrassrootsConsultationRow) {
    void router.push({
      name: 'grassroots-consultation-room',
      params: { id: row.id },
    })
  }

  /** 转诊：带入患者、发起机构与会诊意见；已有转诊时进入现有记录，不重复创建。 */
  async function handleTransfer(row: GrassrootsConsultationRow) {
    if (transferringId.value) {
      return
    }
    transferringId.value = row.id
    try {
      const result = await ensureTransferFromConsultation({
        patientName: row.patientName,
        patientGender: row.gender,
        patientAge: row.age ?? 0,
        fromHospital: row.sourceOrg || '待补充',
        fromDept: row.sourceDept || '',
        toHospital: row.targetOrg,
        chiefComplaint: row.chiefComplaint,
        consultationNote: row.notes,
      })
      if (result.existed && result.row.status !== 'DRAFT') {
        ElMessage.info(`患者「${row.patientName}」已有转诊记录 ${result.row.transferNo}，正在打开`)
        void router.push({ name: 'transfer-detail', params: { id: String(result.row.id) } })
        return
      }
      transferRow.value = result.row
      transferDialogVisible.value = true
      if (result.existed) {
        ElMessage.info(`已打开患者「${row.patientName}」的转诊草稿 ${result.row.transferNo}`)
      }
    } catch (error) {
      showActionError(error)
    } finally {
      transferringId.value = ''
    }
  }

  return {
    transferDialogVisible,
    transferRow,
    transferringId,
    enterConsultation,
    handleTransfer,
  }
}
