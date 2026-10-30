<script setup lang="ts">
import type { LedgerPatient } from '@/features/handover-center/types/handover-patient'
import type { HandoverUnit } from '@/features/handover-center/types/handover-unit'
import type {
  SpecialCandidate,
  SpecialPatientCard,
} from '@/features/handover-center/types/special-patient'
import { ElMessage } from 'element-plus'
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useDict } from '@/composables/useDict'
import { getUnitTemplate } from '@/features/handover-center/constants/handover-templates'
import EnglishPreviewPanel from '@/features/handover-center/special-patient/components/EnglishPreviewPanel.vue'
import SpecialBasicCard from '@/features/handover-center/special-patient/components/SpecialBasicCard.vue'
import SpecialConcernCard from '@/features/handover-center/special-patient/components/SpecialConcernCard.vue'
import SpecialExamCard from '@/features/handover-center/special-patient/components/SpecialExamCard.vue'
import SpecialTreatmentCard from '@/features/handover-center/special-patient/components/SpecialTreatmentCard.vue'
import {
  fetchLedgerPatient,
  fetchSpecialCandidates,
  fetchSpecialCard,
  generateNarrative,
  saveSpecialCard,
} from '@/shared/api/handover-api'
import PageBack from '@/shared/ui/PageBack.vue'

const route = useRoute()
const router = useRouter()
const { label: severityLabel, color: severityColor } = useDict('patient_severity')

const patientId = computed(() => {
  const raw = route.params.patientId
  return Array.isArray(raw) ? (raw[0] ?? '') : (raw ?? '')
})

const card = ref<SpecialPatientCard>(emptyCard(''))
const patient = ref<LedgerPatient | null>(null)
const candidates = ref<SpecialCandidate[]>([])
const narrative = ref('')
const loading = ref(false)
const saving = ref(false)
const narrativeLoading = ref(false)
const candidateLoading = ref(false)
const confirmChecked = ref(false)
const aiEnabled = ref(false)
const loadFailed = ref(false)

const unitLabel = computed(() => (patient.value ? getUnitTemplate(patient.value.unit).label : '—'))

const basicMissing = computed(() => {
  const current = card.value
  let missing = 0
  if (!current.chiefComplaint.trim()) {
    missing += 1
  }
  if (current.vitals.t === undefined) {
    missing += 1
  }
  if (current.vitals.hr === undefined) {
    missing += 1
  }
  if (!current.vitals.bp?.trim()) {
    missing += 1
  }
  if (current.vitals.rr === undefined) {
    missing += 1
  }
  if (current.vitals.spo2 === undefined) {
    missing += 1
  }
  if (!current.diagnoses.some((item) => item.trim())) {
    missing += 1
  }
  return missing
})

const examMissing = computed(() => (card.value.exams.some((item) => item.trim()) ? 0 : 1))
const treatmentMissing = computed(() => (card.value.treatment.respiratorySupport?.length ? 0 : 1))
const concernMissing = computed(() => (card.value.concerns.some((item) => item.trim()) ? 0 : 1))

const severityTagType = computed(() => tagType(severityColor(patient.value?.severity ?? '') ?? ''))

watch(
  patientId,
  () => {
    void load()
  },
  { immediate: true },
)

async function load() {
  const id = patientId.value
  if (!id) {
    return
  }
  loading.value = true
  try {
    const [cardData, patientData] = await Promise.all([
      fetchSpecialCard(id),
      fetchLedgerPatient(id),
    ])
    card.value = cardData
    patient.value = patientData
    narrative.value = cardData.narrative || patientData?.narrative || ''
    confirmChecked.value = false
    loadFailed.value = false
    if (patientData) {
      await loadCandidates(patientData.unit)
    } else {
      candidates.value = []
    }
  } catch (error) {
    card.value = emptyCard(id)
    patient.value = null
    candidates.value = []
    narrative.value = ''
    loadFailed.value = true
    ElMessage.error(errorMessage(error))
  } finally {
    loading.value = false
  }
}

async function loadCandidates(unit: HandoverUnit) {
  candidateLoading.value = true
  try {
    candidates.value = await fetchSpecialCandidates(unit)
  } catch {
    candidates.value = []
  } finally {
    candidateLoading.value = false
  }
}

async function handleGenerateNarrative() {
  if (!patientId.value) {
    return
  }
  narrativeLoading.value = true
  try {
    narrative.value = await generateNarrative(patientId.value, card.value)
    ElMessage.success('已按规则模板生成病情叙述')
  } catch (error) {
    ElMessage.error(errorMessage(error))
  } finally {
    narrativeLoading.value = false
  }
}

async function persist(): Promise<boolean> {
  if (!narrative.value.trim()) {
    ElMessage.warning('病情叙述为空，请先生成或填写叙述后再保存')
    return false
  }
  saving.value = true
  try {
    const payload: SpecialPatientCard = {
      ...card.value,
      confirmed: card.value.confirmed || confirmChecked.value,
      narrative: narrative.value,
    }
    card.value = await saveSpecialCard(payload)
    confirmChecked.value = false
    ElMessage.success('特殊患者卡片已保存')
    return true
  } catch (error) {
    ElMessage.error(errorMessage(error))
    return false
  } finally {
    saving.value = false
  }
}

async function handleSave() {
  await persist()
}

async function handleSubmitAndBack() {
  if (await persist()) {
    router.back()
  }
}

function switchPatient(id: string) {
  if (id === patientId.value) {
    return
  }
  void router.push({ name: 'handover-special', params: { patientId: id } })
}

function tagType(color: string) {
  if (color === 'red') {
    return 'danger'
  }
  if (color === 'orange') {
    return 'warning'
  }
  if (color === 'green') {
    return 'success'
  }
  return 'info'
}

function genderText(gender?: 'male' | 'female') {
  if (!gender) {
    return '—'
  }
  return gender === 'male' ? '男' : '女'
}

function errorMessage(error: unknown) {
  return error instanceof Error ? error.message : '操作失败，请稍后重试'
}

function emptyCard(patientIdValue: string): SpecialPatientCard {
  return {
    patientId: patientIdValue,
    confirmed: false,
    chiefComplaint: '',
    vitals: {},
    diagnoses: [],
    exams: [],
    treatment: { respiratorySupport: [] },
    concerns: [],
    narrative: '',
    updatedAt: new Date().toISOString(),
  }
}
</script>

<template>
  <section v-loading="loading || saving" class="feature-page special-page">
    <PageBack class="special-page__back" />

    <header class="special-head">
      <div class="special-head__main">
        <div class="special-head__title-row">
          <h1 class="special-head__name">{{ patient?.name ?? '台账患者不存在' }}</h1>
          <el-tag v-if="patient" size="small" :type="severityTagType" effect="dark">
            {{ severityLabel(patient.severity) || patient.severity }}
          </el-tag>
          <el-tag size="small" type="info" effect="plain">基本信息来自台账</el-tag>
          <el-tag v-if="card.confirmed" size="small" type="success" effect="plain">已确认</el-tag>
        </div>
        <p class="special-head__meta">
          {{
            patient
              ? `${patient.bedNo} · ${unitLabel} · 登记号 ${patient.regNo}`
              : `患者 ID ${patientId}`
          }}
        </p>
        <p v-if="patient" class="special-head__meta">
          {{ genderText(patient.gender) }} · {{ patient.age }} 岁 · 诊断：{{
            patient.diagnosis.join('、')
          }}
        </p>
      </div>
      <div class="special-head__actions">
        <el-checkbox v-if="!card.confirmed" v-model="confirmChecked">标记已确认</el-checkbox>
        <el-button type="primary" :loading="saving" @click="handleSave">保存</el-button>
      </div>
    </header>

    <el-alert
      v-if="loadFailed && !patient"
      class="special-page__alert"
      type="warning"
      :closable="false"
      show-icon
      title="台账患者不存在，仅展示特殊患者卡片字段"
    />

    <div v-if="patient" class="special-candidates">
      <span class="special-candidates__label">特殊患者候选</span>
      <span v-if="candidateLoading" class="special-candidates__empty">加载中…</span>
      <span v-else-if="candidates.length === 0" class="special-candidates__empty">
        暂无特殊患者候选
      </span>
      <button
        v-for="candidate in candidates"
        :key="candidate.patientId"
        type="button"
        class="special-candidates__chip"
        :class="{ 'special-candidates__chip--active': candidate.patientId === patientId }"
        @click="switchPatient(candidate.patientId)"
      >
        {{ candidate.name }}
        <span class="special-candidates__bed">{{ candidate.bedNo }}</span>
      </button>
    </div>

    <div class="special-layout">
      <main class="special-main">
        <div class="special-cards">
          <SpecialBasicCard v-model:card="card" :missing="basicMissing" />
          <SpecialExamCard v-model:card="card" :missing="examMissing" />
          <SpecialTreatmentCard v-model:card="card" :missing="treatmentMissing" />
          <SpecialConcernCard v-model:card="card" :missing="concernMissing" />
        </div>

        <section class="special-narrative">
          <header class="special-narrative__head">
            <h2 class="special-narrative__title">病情叙述</h2>
            <div class="special-narrative__actions">
              <el-tooltip
                content="AI 生成能力预留，启用后生成失败会自动回落规则模板"
                placement="top"
              >
                <span class="special-narrative__ai">
                  <el-switch v-model="aiEnabled" size="small" disabled />
                  <span>AI 生成（未启用）</span>
                </span>
              </el-tooltip>
              <el-button size="small" :loading="narrativeLoading" @click="handleGenerateNarrative">
                按规则模板生成
              </el-button>
              <el-button
                v-if="narrative"
                size="small"
                :loading="narrativeLoading"
                @click="handleGenerateNarrative"
              >
                重新生成
              </el-button>
            </div>
          </header>
          <el-input
            v-model="narrative"
            type="textarea"
            :rows="8"
            maxlength="2000"
            show-word-limit
            placeholder="点击「按规则模板生成」自动填充，也可手工编辑；叙述为空将无法保存"
          />
        </section>
      </main>

      <aside class="special-aside">
        <EnglishPreviewPanel :card="card" :patient="patient" :unit-label="unitLabel" />
      </aside>
    </div>

    <footer class="special-footer">
      <span class="special-footer__missing">
        缺失项：{{ basicMissing + examMissing + treatmentMissing + concernMissing }}
      </span>
      <el-button type="primary" :loading="saving" @click="handleSubmitAndBack">
        提交并返回
      </el-button>
    </footer>
  </section>
</template>

<style scoped lang="scss">
.special-page {
  padding-bottom: 80px;
}

.special-page__back {
  margin-bottom: var(--spacing-md);
}

.special-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: var(--spacing-lg);
  padding-bottom: var(--spacing-lg);
  border-bottom: 1px solid var(--color-border);
}

.special-head__main {
  min-width: 0;
}

.special-head__title-row {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: var(--spacing-sm);
}

.special-head__name {
  margin: 0;
  font-size: 24px;
  font-weight: 600;
  color: var(--color-text);
}

.special-head__meta {
  margin: 6px 0 0;
  font-size: var(--font-size-sm);
  color: var(--color-text-secondary);
}

.special-head__actions {
  display: flex;
  flex: none;
  align-items: center;
  gap: var(--spacing-md);
}

.special-page__alert {
  margin-top: var(--spacing-md);
}

.special-candidates {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: var(--spacing-sm);
  padding: var(--spacing-md) var(--spacing-lg);
  margin-top: var(--spacing-md);
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
}

.special-candidates__label {
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
}

.special-candidates__empty {
  font-size: var(--font-size-xs);
  color: var(--color-text-placeholder);
}

.special-candidates__chip {
  padding: 4px 10px;
  font-size: var(--font-size-xs);
  color: var(--color-text);
  cursor: pointer;
  background: var(--color-bg-muted);
  border: 1px solid var(--color-border);
  border-radius: 14px;
}

.special-candidates__chip--active {
  color: var(--color-on-primary);
  background: var(--color-primary);
  border-color: var(--color-primary);
}

.special-candidates__bed {
  margin-left: 4px;
  opacity: 0.8;
}

.special-layout {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 360px;
  gap: var(--spacing-lg);
  margin-top: var(--spacing-xl);
  align-items: start;
}

.special-main {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-lg);
  min-width: 0;
}

.special-cards {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: var(--spacing-lg);
}

.special-aside {
  position: sticky;
  top: var(--spacing-lg);
  width: 360px;
}

.special-narrative {
  padding: var(--spacing-lg);
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
}

.special-narrative__head {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: var(--spacing-sm);
  padding-left: 10px;
  margin-bottom: var(--spacing-md);
  border-left: 3px solid var(--color-warning);
}

.special-narrative__title {
  margin: 0;
  font-size: var(--font-size-lg);
  font-weight: 600;
  color: var(--color-text);
}

.special-narrative__actions {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: var(--spacing-sm);
}

.special-narrative__ai {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-size: var(--font-size-xs);
  color: var(--color-text-placeholder);
}

.special-footer {
  position: sticky;
  bottom: 0;
  z-index: 5;
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: var(--spacing-md) var(--spacing-lg);
  margin-top: var(--spacing-lg);
  background: var(--color-bg-container);
  border-top: 1px solid var(--color-border);
  box-shadow: var(--shadow-base);
}

.special-footer__missing {
  font-size: var(--font-size-sm);
  color: var(--color-text-secondary);
}

@media (width <= 1200px) {
  .special-layout {
    grid-template-columns: minmax(0, 1fr);
  }

  .special-aside {
    position: static;
    width: auto;
  }
}

@media (width <= 900px) {
  .special-cards {
    grid-template-columns: minmax(0, 1fr);
  }

  .special-head {
    flex-direction: column;
  }
}
</style>
