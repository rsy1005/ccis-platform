<script setup lang="ts">
import type { PatientRow } from '@/features/emergency-dispatch/patient-list/types/patient'
import type {
  ConsultationAction,
  ConsultationForm,
  ConsultationRequest,
} from '@/features/emergency-dispatch/remote-consultation/types/consultation'
import { Plus } from '@element-plus/icons-vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { onMounted, ref } from 'vue'
import ConsultationCreateDialog from '@/features/emergency-dispatch/remote-consultation/components/ConsultationCreateDialog.vue'
import ConsultationDetailDialog from '@/features/emergency-dispatch/remote-consultation/components/ConsultationDetailDialog.vue'
import ConsultationMaterialDrawer from '@/features/emergency-dispatch/remote-consultation/components/ConsultationMaterialDrawer.vue'
import ConsultationOpinionDrawer from '@/features/emergency-dispatch/remote-consultation/components/ConsultationOpinionDrawer.vue'
import ConsultationParticipantDialog from '@/features/emergency-dispatch/remote-consultation/components/ConsultationParticipantDialog.vue'
import ConsultationPatientPicker from '@/features/emergency-dispatch/remote-consultation/components/ConsultationPatientPicker.vue'
import {
  consultationStatusTag,
  consultationStatusText,
} from '@/features/emergency-dispatch/remote-consultation/constants/consultation-options'
import {
  mockConsultationAction,
  mockConsultationList,
  mockCreateConsultation,
  mockUpdateConsultation,
} from '@/mocks/remote-consultation-mock'
import { formatDate } from '@/utils/format-date'
import { showActionError } from '@/utils/request'

interface ActionMeta {
  title: string
  button: string
  confirm: (item: ConsultationRequest) => string
  success: (item: ConsultationRequest) => string
}

const ACTION_META: Record<ConsultationAction, ActionMeta> = {
  start: {
    title: '开始会诊',
    button: '开始',
    confirm: (item) => `确认开始患者「${item.patientName}」的会诊？`,
    success: (item) => `会诊 ${item.consultationNo} 已开始`,
  },
  finish: {
    title: '结束会诊',
    button: '结束',
    confirm: (item) => `确认结束患者「${item.patientName}」的会诊？`,
    success: (item) => `会诊 ${item.consultationNo} 已结束`,
  },
  cancel: {
    title: '取消会诊',
    button: '取消会诊',
    confirm: (item) => `确认取消患者「${item.patientName}」的会诊？`,
    success: (item) => `会诊 ${item.consultationNo} 已取消`,
  },
}

const consultations = ref<ConsultationRequest[]>([])
const loading = ref(false)
const actingId = ref<number | null>(null)

const pickerVisible = ref(false)
const createVisible = ref(false)
const creating = ref(false)
const selectedPatient = ref<PatientRow | null>(null)

const detailVisible = ref(false)
const detailId = ref<number | null>(null)

const editVisible = ref(false)
const editItem = ref<ConsultationRequest | null>(null)
const savingEdit = ref(false)

const materialVisible = ref(false)
const materialItem = ref<ConsultationRequest | null>(null)

const opinionVisible = ref(false)
const opinionItem = ref<ConsultationRequest | null>(null)

const participantVisible = ref(false)
const participantItem = ref<ConsultationRequest | null>(null)

onMounted(() => {
  void loadConsultations()
})

async function loadConsultations() {
  if (loading.value) {
    return
  }
  loading.value = true
  try {
    consultations.value = await mockConsultationList()
  } catch (error) {
    showActionError(error)
  } finally {
    loading.value = false
  }
}

function createdAtText(item: ConsultationRequest) {
  return formatDate(item.createdAt, 'MM-DD HH:mm')
}

function canEdit(item: ConsultationRequest) {
  return item.status === 'PENDING' || item.status === 'ONGOING'
}

function canStart(item: ConsultationRequest) {
  return item.status === 'PENDING'
}

function canFinish(item: ConsultationRequest) {
  return item.status === 'ONGOING'
}

function canCancel(item: ConsultationRequest) {
  return item.status === 'PENDING'
}

function canAddParticipants(item: ConsultationRequest) {
  return canEdit(item)
}

function openPatientPicker() {
  pickerVisible.value = true
}

function handlePatientSelected(patient: PatientRow) {
  selectedPatient.value = patient
  pickerVisible.value = false
  createVisible.value = true
}

function openDetail(item: ConsultationRequest) {
  detailId.value = item.id
  detailVisible.value = true
}

function openEdit(item: ConsultationRequest) {
  editItem.value = item
  editVisible.value = true
}

function openMaterial(item: ConsultationRequest) {
  materialItem.value = item
  materialVisible.value = true
}

function openOpinion(item: ConsultationRequest) {
  opinionItem.value = item
  opinionVisible.value = true
}

function openParticipants(item: ConsultationRequest) {
  participantItem.value = item
  participantVisible.value = true
}

async function handleCreateConsultation(form: ConsultationForm) {
  if (creating.value) {
    return
  }
  creating.value = true
  try {
    const created = await mockCreateConsultation(form)
    createVisible.value = false
    ElMessage.success(`已为患者 ${created.patientName} 发起会诊`)
    await loadConsultations()
  } catch (error) {
    showActionError(error)
  } finally {
    creating.value = false
  }
}

async function handleUpdateConsultation(form: ConsultationForm) {
  const item = editItem.value
  if (!item || savingEdit.value) {
    return
  }
  savingEdit.value = true
  try {
    await mockUpdateConsultation(item.id, form)
    editVisible.value = false
    ElMessage.success('会诊信息已更新')
    await loadConsultations()
  } catch (error) {
    showActionError(error)
  } finally {
    savingEdit.value = false
  }
}

async function handleAction(item: ConsultationRequest, action: ConsultationAction) {
  if (actingId.value !== null) {
    return
  }
  const meta = ACTION_META[action]
  try {
    await ElMessageBox.confirm(meta.confirm(item), meta.title, {
      confirmButtonText: meta.button,
      cancelButtonText: '取消',
      type: 'warning',
    })
  } catch {
    return
  }
  actingId.value = item.id
  try {
    const updated = await mockConsultationAction(item.id, action)
    ElMessage.success(meta.success(updated))
    await loadConsultations()
  } catch (error) {
    showActionError(error)
  } finally {
    actingId.value = null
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

    <section class="consultation-block">
      <header class="consultation-block__head">
        <h2 class="consultation-block__title">会诊申请</h2>
        <span class="consultation-block__count">{{ consultations.length }}</span>
      </header>

      <div v-loading="loading" class="consultation-list">
        <article v-for="item in consultations" :key="item.id" class="consultation-card">
          <header class="consultation-card__head">
            <h3 class="consultation-card__name">
              {{ item.patientName }}
              <span class="consultation-card__gender">
                {{ item.gender === 'female' ? '女' : '男' }} · {{ item.age }} 岁
              </span>
            </h3>
            <el-tag :type="consultationStatusTag(item.status)" size="small">
              {{ consultationStatusText(item.status) }}
            </el-tag>
          </header>

          <p class="consultation-card__meta">
            {{ item.consultationNo }} · {{ item.organizationName }} / {{ item.departmentName }} ·
            {{ createdAtText(item) }}
          </p>
          <p class="consultation-card__complaint">{{ item.chiefComplaint }}</p>

          <div class="consultation-card__meta-row">
            <p class="consultation-card__applicant">
              申请人：{{ item.applicantName || '—' }} · 指定医生：{{ item.doctorName || '—' }} ·
              参与人 {{ item.participants.length }} 人
            </p>
            <div class="consultation-card__links">
              <el-button link type="primary" @click="openDetail(item)">详情</el-button>
              <el-button link type="primary" @click="openMaterial(item)">资料</el-button>
              <el-button link type="primary" @click="openOpinion(item)">过程意见</el-button>
            </div>
          </div>

          <div class="consultation-card__actions">
            <el-button v-if="canEdit(item)" link type="primary" @click="openEdit(item)">
              编辑
            </el-button>
            <el-button
              v-if="canAddParticipants(item)"
              link
              type="primary"
              @click="openParticipants(item)"
            >
              追加参与人
            </el-button>
            <template v-if="canStart(item) || canFinish(item) || canCancel(item)">
              <span class="consultation-card__divider" />
              <el-button
                v-if="canStart(item)"
                type="primary"
                size="small"
                :loading="actingId === item.id"
                @click="handleAction(item, 'start')"
              >
                开始会诊
              </el-button>
              <el-button
                v-if="canFinish(item)"
                type="success"
                size="small"
                :loading="actingId === item.id"
                @click="handleAction(item, 'finish')"
              >
                结束会诊
              </el-button>
              <el-button
                v-if="canCancel(item)"
                type="danger"
                size="small"
                plain
                :loading="actingId === item.id"
                @click="handleAction(item, 'cancel')"
              >
                取消会诊
              </el-button>
            </template>
          </div>
        </article>

        <div v-if="!loading && consultations.length === 0" class="consultation-empty">
          <el-empty description="暂无会诊申请" :image-size="72" />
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
    <ConsultationCreateDialog
      v-model="editVisible"
      :patient="null"
      :consultation="editItem"
      :submitting="savingEdit"
      @submit="handleUpdateConsultation"
    />
    <ConsultationDetailDialog v-model="detailVisible" :consultation-id="detailId" />
    <ConsultationMaterialDrawer v-model="materialVisible" :consultation="materialItem" />
    <ConsultationOpinionDrawer v-model="opinionVisible" :consultation="opinionItem" />
    <ConsultationParticipantDialog
      v-model="participantVisible"
      :consultation="participantItem"
      @saved="loadConsultations"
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

.consultation-block__head {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 14px;
}

.consultation-block__title {
  margin: 0;
  font-size: var(--font-size-lg);
  font-weight: 600;
  line-height: 1.4;
  color: var(--color-text);
}

.consultation-block__count {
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
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: var(--spacing-lg);
  min-height: 160px;
}

@media (width <= 1100px) {
  .consultation-list {
    grid-template-columns: 1fr;
  }
}

.consultation-card {
  padding: var(--spacing-lg);
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
  transition:
    box-shadow 0.2s,
    border-color 0.2s;

  &:hover {
    border-color: var(--el-color-primary-light-5);
    box-shadow: 0 2px 12px 0 rgb(0 0 0 / 4%);
  }
}

.consultation-card__head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: var(--spacing-md);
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
  font-size: var(--font-size-base);
  font-weight: 500;
  color: var(--color-text-secondary);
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

.consultation-card__meta-row {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  justify-content: space-between;
  gap: var(--spacing-md);
  margin-top: 10px;
}

.consultation-card__applicant {
  margin: 0;
  font-size: var(--font-size-base);
  line-height: 1.5;
  color: var(--color-text-secondary);
}

.consultation-card__links {
  display: flex;
  align-items: center;
  gap: var(--spacing-sm);
}

.consultation-card__actions {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: var(--spacing-sm);
  margin-top: var(--spacing-lg);
  padding-top: var(--spacing-md);
  border-top: 1px dashed var(--color-border);
}

.consultation-card__divider {
  width: 1px;
  height: 20px;
  background: var(--color-border);
}

.consultation-empty {
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
}

@media (width <= 900px) {
  .consultation-page__head {
    flex-wrap: wrap;
  }
}
</style>
