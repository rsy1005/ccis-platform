<script setup lang="ts">
import type { PatientRow } from '@/features/emergency-dispatch/patient-list/types/patient'
import type {
  ConsultationForm,
  ConsultationRequest,
} from '@/features/emergency-dispatch/remote-consultation/types/consultation'
import { Plus, User } from '@element-plus/icons-vue'
import { ElMessage } from 'element-plus'
import { onMounted, reactive, ref } from 'vue'
import ConsultationCreateDialog from '@/features/emergency-dispatch/remote-consultation/components/ConsultationCreateDialog.vue'
import ConsultationPatientPicker from '@/features/emergency-dispatch/remote-consultation/components/ConsultationPatientPicker.vue'
import {
  mockAssignConsultationDoctor,
  mockConsultationList,
  mockCreateConsultation,
} from '@/mocks/remote-consultation-mock'

const consultations = ref<ConsultationRequest[]>([])
const loading = ref(false)
const assigningId = ref<number | null>(null)
const doctorDrafts = reactive<Record<number, string>>({})

const pickerVisible = ref(false)
const createVisible = ref(false)
const creating = ref(false)
const selectedPatient = ref<PatientRow | null>(null)

onMounted(() => {
  void loadConsultations()
})

async function loadConsultations() {
  if (loading.value) {
    return
  }
  loading.value = true
  try {
    const rows = await mockConsultationList()
    consultations.value = rows
    for (const row of rows) {
      doctorDrafts[row.id] = ''
    }
  } finally {
    loading.value = false
  }
}

function genderText(gender: ConsultationRequest['gender']) {
  return gender === 'female' ? '女' : '男'
}

async function handleAssign(item: ConsultationRequest) {
  const doctorName = (doctorDrafts[item.id] ?? '').trim()
  if (!doctorName) {
    ElMessage.warning('请输入要分配的医生')
    return
  }
  if (assigningId.value !== null) {
    return
  }
  assigningId.value = item.id
  try {
    await mockAssignConsultationDoctor(item.id, doctorName)
    consultations.value = consultations.value.filter((row) => row.id !== item.id)
    delete doctorDrafts[item.id]
    ElMessage.success(`已将患者 ${item.patientName} 分配给 ${doctorName}`)
  } finally {
    assigningId.value = null
  }
}

function openPatientPicker() {
  pickerVisible.value = true
}

function handlePatientSelected(patient: PatientRow) {
  selectedPatient.value = patient
  pickerVisible.value = false
  createVisible.value = true
}

async function handleCreateConsultation(form: ConsultationForm) {
  if (creating.value) {
    return
  }
  creating.value = true
  try {
    const created = await mockCreateConsultation(form)
    consultations.value = [created, ...consultations.value]
    doctorDrafts[created.id] = form.doctorName
    createVisible.value = false
    ElMessage.success(`已为患者 ${created.patientName} 发起会诊`)
  } finally {
    creating.value = false
  }
}
</script>

<template>
  <section class="feature-page consultation-page">
    <header class="consultation-page__head">
      <h1 class="consultation-page__title">远程会诊</h1>
      <el-button type="primary" @click="openPatientPicker">
        <el-icon><Plus /></el-icon>
        <span>选择患者发起会诊</span>
      </el-button>
    </header>

    <section class="pending-block">
      <header class="pending-block__head">
        <h2 class="pending-block__title">科室待接诊</h2>
        <span class="pending-block__count">{{ consultations.length }}</span>
      </header>

      <div v-loading="loading" class="consultation-list">
        <article v-for="item in consultations" :key="item.id" class="consultation-card">
          <h3 class="consultation-card__name">
            {{ item.patientName }}
            <span class="consultation-card__gender">{{ genderText(item.gender) }}</span>
          </h3>
          <p
            class="consultation-card__meta"
            :title="`距本院 ${item.distanceKm} 公里 · 已等待 ${item.waitingMinutes} 分钟`"
          >
            {{ item.organizationName }} → {{ item.distanceKm }} · {{ item.waitingMinutes }}
          </p>
          <p class="consultation-card__complaint">{{ item.chiefComplaint }}</p>
          <p class="consultation-card__applicant">申请人：{{ item.applicantName }}</p>

          <div class="consultation-card__assign">
            <el-input
              v-model="doctorDrafts[item.id]"
              class="consultation-card__doctor"
              placeholder="指定具体医生"
              clearable
              @keyup.enter="handleAssign(item)"
            />
            <el-button
              class="consultation-card__confirm"
              :loading="assigningId === item.id"
              @click="handleAssign(item)"
            >
              <el-icon><User /></el-icon>
              <span>确认分配医生</span>
            </el-button>
          </div>
        </article>

        <div v-if="!loading && consultations.length === 0" class="consultation-empty">
          <el-empty description="暂无待接诊的会诊申请" :image-size="72" />
        </div>
      </div>
    </section>

    <ConsultationPatientPicker v-model="pickerVisible" @select="handlePatientSelected" />
    <ConsultationCreateDialog
      v-model="createVisible"
      :patient="selectedPatient"
      :submitting="creating"
      @submit="handleCreateConsultation"
    />
  </section>
</template>

<style scoped lang="scss">
.consultation-page__head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: var(--spacing-lg);
  margin-bottom: var(--spacing-xl);
}

.consultation-page__title {
  margin: 0;
  font-size: var(--font-size-xl);
  font-weight: 600;
  line-height: 1.4;
  color: var(--color-text);
}

.pending-block__head {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 14px;
}

.pending-block__title {
  margin: 0;
  font-size: var(--font-size-lg);
  font-weight: 600;
  line-height: 1.4;
  color: var(--color-text);
}

.pending-block__count {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 20px;
  height: 20px;
  padding: 0 6px;
  font-size: var(--font-size-xs);
  font-weight: 600;
  line-height: 1;
  color: var(--color-text-inverse);
  background: var(--color-secondary);
  border-radius: 10px;
}

.consultation-list {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-lg);
  min-height: 160px;
}

.consultation-card {
  padding: var(--spacing-xl);
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
}

.consultation-card__name {
  margin: 0;
  font-size: 18px;
  font-weight: 600;
  line-height: 1.4;
  color: var(--color-text);
}

.consultation-card__gender {
  margin-left: 6px;
  font-size: var(--font-size-lg);
  font-weight: 500;
}

.consultation-card__meta {
  margin: 10px 0 0;
  font-size: var(--font-size-base);
  line-height: 1.5;
  color: var(--color-text-secondary);
}

.consultation-card__complaint {
  margin: 10px 0 0;
  font-size: var(--font-size-base);
  line-height: 1.5;
  color: var(--color-text);
}

.consultation-card__applicant {
  margin: 10px 0 0;
  font-size: var(--font-size-base);
  line-height: 1.5;
  color: var(--color-text-secondary);
}

.consultation-card__assign {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: var(--spacing-md);
  margin-top: var(--spacing-lg);
}

.consultation-card__doctor {
  width: 100%;
  max-width: 560px;
}

.consultation-card__confirm {
  margin-left: 0;
}

.consultation-empty {
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
}

.patient-picker__search {
  margin-bottom: var(--spacing-md);
}

.patient-picker :deep(.el-table) {
  --el-table-header-bg-color: var(--color-bg-muted);
  --el-table-row-hover-bg-color: var(--color-bg-active);
  --el-table-border-color: var(--color-border);
  --el-table-header-text-color: var(--color-text-secondary);
  --el-table-text-color: var(--color-text);

  font-size: var(--font-size-sm);
}

.patient-picker :deep(.el-table th.el-table__cell) {
  height: 40px;
  padding: 6px 0;
  font-weight: 600;
}

.patient-picker :deep(.el-table td.el-table__cell) {
  padding: 10px 0;
}

@media (width <= 900px) {
  .consultation-page__head {
    flex-wrap: wrap;
  }
}
</style>
