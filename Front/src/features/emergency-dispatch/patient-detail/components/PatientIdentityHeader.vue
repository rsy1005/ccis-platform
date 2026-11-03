<script setup lang="ts">
import type { PatientRow } from '@/features/emergency-dispatch/patient-list/types/patient'
import { ElMessage } from 'element-plus'
import { computed, ref } from 'vue'
import { PATIENT_IDENTITY_CORRECT_PERMISSION } from '@/constants/permissions'
import PatientAssociateDialog from '@/features/emergency-dispatch/patient-detail/components/PatientAssociateDialog.vue'
import PatientAssociationRecordsDialog from '@/features/emergency-dispatch/patient-detail/components/PatientAssociationRecordsDialog.vue'
import PatientDetailHeader from '@/features/emergency-dispatch/patient-detail/components/PatientDetailHeader.vue'
import { usePatientAssociation } from '@/features/emergency-dispatch/patient-detail/composables/use-patient-association'
import { usePermissionStore } from '@/stores/permission-store'

const props = defineProps<{
  patient: PatientRow
  /** 交班单元名称；为空时不展示交班入口 */
  unitLabel?: string
}>()

const emit = defineEmits<{
  (e: 'handover'): void
}>()

const permission = usePermissionStore()
const association = usePatientAssociation()
const associateVisible = ref(false)
const recordsVisible = ref(false)

const associatedPatient = computed(() => association.currentOf(props.patient.id))
const associationRecords = computed(() => association.recordsOf(props.patient.id))
const canCorrectIdentity = computed(() => permission.has(PATIENT_IDENTITY_CORRECT_PERMISSION))

function openAssociate() {
  associateVisible.value = true
}

function openCorrect() {
  if (!canCorrectIdentity.value) {
    return
  }
  associateVisible.value = true
}

function openRecords() {
  recordsVisible.value = true
}

function handleAssociated(patient: PatientRow, reason: string) {
  association.link(props.patient.id, props.patient, patient, reason)
  ElMessage.success(
    reason
      ? `已更正为 ${patient.name}（${patient.patientNo}），关联记录已保留`
      : `已关联正式患者 ${patient.name}（${patient.patientNo}），本次救治记录已保留`,
  )
}
</script>

<template>
  <PatientDetailHeader
    :patient="patient"
    :unit-label="unitLabel"
    :associated-patient="associatedPatient"
    :association-count="associationRecords.length"
    :can-correct="canCorrectIdentity"
    @handover="emit('handover')"
    @associate="openAssociate"
    @correct="openCorrect"
    @view-records="openRecords"
  />

  <PatientAssociateDialog
    v-model="associateVisible"
    :temporary-patient="patient"
    :current-patient="associatedPatient"
    @confirm="handleAssociated"
  />

  <PatientAssociationRecordsDialog
    v-model="recordsVisible"
    :records="associationRecords"
    :temporary-patient="patient"
  />
</template>
