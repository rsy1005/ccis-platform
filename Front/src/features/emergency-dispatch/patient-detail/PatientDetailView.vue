<script setup lang="ts">
import type {
  NewsRecord,
  PatientDetail,
  PatientVitalSigns,
  PrehospitalRecord,
  VitalSignsPoint,
} from '@/features/emergency-dispatch/patient-detail/types/patient-detail'
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useDict } from '@/composables/useDict'
import { fetchNewsHistory, toNewsRecords } from '@/features/emergency-dispatch/patient-detail/api/patient-news-api'
import {
  fetchPatientVitals,
  toLatestVitalSigns,
  toVitalSignsPoints,
} from '@/features/emergency-dispatch/patient-detail/api/patient-vitals-api'
import ConsultationOpinionPanel from '@/features/emergency-dispatch/patient-detail/components/ConsultationOpinionPanel.vue'
import DetailEmpty from '@/features/emergency-dispatch/patient-detail/components/DetailEmpty.vue'
import ExaminationRecordPanel from '@/features/emergency-dispatch/patient-detail/components/ExaminationRecordPanel.vue'
import NewsHistoryPanel from '@/features/emergency-dispatch/patient-detail/components/NewsHistoryPanel.vue'
import PatientIdentityHeader from '@/features/emergency-dispatch/patient-detail/components/PatientIdentityHeader.vue'
import PatientSummaryPanel from '@/features/emergency-dispatch/patient-detail/components/PatientSummaryPanel.vue'
import PatientVitalSignsPanel from '@/features/emergency-dispatch/patient-detail/components/PatientVitalSignsPanel.vue'
import PendingItemsPanel from '@/features/emergency-dispatch/patient-detail/components/PendingItemsPanel.vue'
import PrehospitalRecordPanel from '@/features/emergency-dispatch/patient-detail/components/PrehospitalRecordPanel.vue'
import RiskAssessmentPanel from '@/features/emergency-dispatch/patient-detail/components/RiskAssessmentPanel.vue'
import TreatmentRecordPanel from '@/features/emergency-dispatch/patient-detail/components/TreatmentRecordPanel.vue'
import VitalSignsTrendPanel from '@/features/emergency-dispatch/patient-detail/components/VitalSignsTrendPanel.vue'
import { usePatientOverview } from '@/features/emergency-dispatch/patient-detail/composables/use-patient-overview'
import { usePatientRecords } from '@/features/emergency-dispatch/patient-detail/composables/use-patient-records'
import { usePatientSummary } from '@/features/emergency-dispatch/patient-detail/composables/use-patient-summary'
import { getUnitTemplate } from '@/features/handover-center/constants/handover-templates'
import {
  mockPatientDetail,
  mockPrehospitalRecords,
} from '@/mocks/patient-detail-mock'
import { findHandoverPatientByEmergencyId } from '@/shared/api/handover-api'
import PageBack from '@/shared/ui/PageBack.vue'
import { usePermissionStore } from '@/stores/permission-store'
import { formatDate } from '@/utils/format-date'

const route = useRoute()
const router = useRouter()
const permission = usePermissionStore()
const ledgerPatient = computed(() => {
  const raw = route.params.id
  const id = Number(Array.isArray(raw) ? raw[0] : raw)
  return permission.has('handover:view') ? findHandoverPatientByEmergencyId(id) : undefined
})

const ledgerUnitLabel = computed(() =>
  ledgerPatient.value ? getUnitTemplate(ledgerPatient.value.unit).label : '',
)

const activeTab = ref('overview')
const detail = ref<PatientDetail | null>(null)
const loading = ref(false)
const loadFailed = ref(false)
const vitalSigns = ref<PatientVitalSigns | null>(null)
const prehospitalRecords = ref<PrehospitalRecord[]>([])
const prehospitalLoading = ref(false)
const vitalSeries = ref<VitalSignsPoint[]>([])
const vitalSeriesLoading = ref(false)
const newsHistory = ref<NewsRecord[]>([])
const newsLoading = ref(false)

const {
  examinations,
  treatments,
  opinions,
  pendingItems,
  loading: overviewLoading,
  load: loadOverview,
} = usePatientOverview()

const {
  clinicalRecords,
  medicationRecords,
  nursingRecords,
  loading: recordsLoading,
  load: loadRecords,
} = usePatientRecords()

const { label: recordTypeLabel } = useDict('clinical_record_type')
const { label: reviewStatusLabel } = useDict('clinical_review_status')
const { label: execStatusLabel } = useDict('exec_status')
const { label: routeLabel } = useDict('medication_route')
const { label: nursingLevelLabel } = useDict('nursing_level')

const { dimensions: summaryDimensions } = usePatientSummary({
  detail,
  vitalSigns,
  vitalSeries,
  newsHistory,
  examinations,
  treatments,
  opinions,
  pendingItems,
})

const latestNews = computed(() => {
  const rows = [...newsHistory.value].sort((a, b) => b.scoredAt.localeCompare(a.scoredAt))
  return rows[0] ?? null
})

onMounted(() => {
  void load()
})

async function load() {
  const raw = route.params.id
  const id = Number(Array.isArray(raw) ? raw[0] : raw)
  if (!Number.isFinite(id)) {
    loadFailed.value = true
    return
  }
  void loadPrehospitalRecords(id)
  void loadVitalSeries(id)
  void loadNewsHistory(id)
  void loadOverview(id)
  void loadRecords(id)
  loading.value = true
  try {
    detail.value = await mockPatientDetail(id)
  } catch {
    detail.value = null
    loadFailed.value = true
  } finally {
    loading.value = false
  }
}

async function loadPrehospitalRecords(id: number) {
  prehospitalLoading.value = true
  try {
    prehospitalRecords.value = await mockPrehospitalRecords(id)
  } catch {
    prehospitalRecords.value = []
  } finally {
    prehospitalLoading.value = false
  }
}

async function loadVitalSeries(id: number) {
  vitalSeriesLoading.value = true
  try {
    const page = await fetchPatientVitals(id, { maxPoints: 200, pageNum: 1, pageSize: 200 })
    vitalSeries.value = toVitalSignsPoints(page)
    vitalSigns.value = toLatestVitalSigns(page)
  } catch {
    vitalSeries.value = []
    vitalSigns.value = null
  } finally {
    vitalSeriesLoading.value = false
  }
}

async function loadNewsHistory(id: number) {
  newsLoading.value = true
  try {
    const page = await fetchNewsHistory(id, { pageNum: 1, pageSize: 100 })
    newsHistory.value = toNewsRecords(page)
  } catch {
    newsHistory.value = []
  } finally {
    newsLoading.value = false
  }
}

function dateTimeText(value: string) {
  return formatDate(value, 'YYYY-MM-DD HH:mm')
}

function openHandover() {
  if (!ledgerPatient.value) {
    return
  }
  void router.push({ name: 'handover-special', params: { patientId: ledgerPatient.value.id } })
}

function locateSummaryTab(tab: string) {
  activeTab.value = tab
}
</script>

<template>
  <section v-loading="loading" class="feature-page detail-page">
    <PageBack class="detail-page__back" />

    <template v-if="detail">
      <PatientIdentityHeader
        :patient="detail.patient"
        :unit-label="ledgerUnitLabel"
        @handover="openHandover"
      />

      <PatientSummaryPanel
        class="detail-summary"
        :dimensions="summaryDimensions"
        @locate="locateSummaryTab"
      />

      <el-tabs v-model="activeTab" class="detail-tabs">
        <el-tab-pane label="概览" name="overview">
          <section class="detail-section">
            <h2 class="detail-section__title">生命体征</h2>
            <PatientVitalSignsPanel :vital-signs="vitalSigns" :loading="vitalSeriesLoading" />
          </section>

          <section class="detail-section">
            <h2 class="detail-section__title">检查记录</h2>
            <ExaminationRecordPanel :records="examinations" :loading="overviewLoading" />
          </section>

          <section class="detail-section">
            <h2 class="detail-section__title">处置记录</h2>
            <TreatmentRecordPanel :records="treatments" :loading="overviewLoading" />
          </section>

          <section class="detail-section">
            <h2 class="detail-section__title">会诊意见</h2>
            <ConsultationOpinionPanel :opinions="opinions" :loading="overviewLoading" />
          </section>

          <section class="detail-section">
            <h2 class="detail-section__title">风险评估</h2>
            <RiskAssessmentPanel
              :scores="detail.patientScores"
              :news="latestNews"
              :loading="newsLoading"
            />
          </section>

          <section class="detail-section">
            <h2 class="detail-section__title">未完成事项</h2>
            <PendingItemsPanel :items="pendingItems" :loading="overviewLoading" />
          </section>
        </el-tab-pane>

        <el-tab-pane label="院前病历" name="prehospital">
          <section class="detail-section">
            <h2 class="detail-section__title">院前病历</h2>
            <PrehospitalRecordPanel :records="prehospitalRecords" :loading="prehospitalLoading" />
          </section>
        </el-tab-pane>

        <el-tab-pane label="体征时序" name="vital-trend">
          <section class="detail-section">
            <h2 class="detail-section__title">体征时序</h2>
            <VitalSignsTrendPanel :points="vitalSeries" :loading="vitalSeriesLoading" />
          </section>
        </el-tab-pane>

        <el-tab-pane label="NEWS 历史" name="news-history">
          <section class="detail-section">
            <h2 class="detail-section__title">NEWS 历史</h2>
            <NewsHistoryPanel :records="newsHistory" :loading="newsLoading" />
          </section>
        </el-tab-pane>

        <el-tab-pane label="床位" name="bed">
          <section class="detail-section">
            <h2 class="detail-section__title">床位信息</h2>
            <dl v-if="detail.patient.bedNo" class="info-list">
              <div class="info-list__item">
                <dt>床位号</dt>
                <dd>{{ detail.patient.bedNo }}</dd>
              </div>
              <div class="info-list__item">
                <dt>所属机构</dt>
                <dd>{{ detail.patient.organizationName || '—' }}</dd>
              </div>
              <div class="info-list__item">
                <dt>所属科室</dt>
                <dd>{{ detail.patient.departmentName || '—' }}</dd>
              </div>
            </dl>
            <DetailEmpty v-else description="暂无床位信息" />
          </section>
        </el-tab-pane>

        <el-tab-pane label="设备" name="devices">
          <section class="detail-section">
            <h2 class="detail-section__title">床旁设备</h2>
            <DetailEmpty description="暂无设备信息" />
          </section>
        </el-tab-pane>

        <el-tab-pane label="事件" name="events">
          <section class="detail-section">
            <h2 class="detail-section__title">关联事件</h2>
            <div v-if="detail.patient.relatedEventNo" class="event-card">
              <span class="event-card__label">事件编号</span>
              <span class="event-card__value">{{ detail.patient.relatedEventNo }}</span>
            </div>
            <DetailEmpty v-else description="暂无关联事件" />
          </section>
        </el-tab-pane>

        <el-tab-pane label="病程记录" name="cases">
          <section v-loading="recordsLoading" class="detail-section">
            <h2 class="detail-section__title">病程记录</h2>
            <div v-if="clinicalRecords.length > 0" class="record-table">
              <el-table :data="clinicalRecords" row-key="id" border>
                <el-table-column label="记录时间" width="150">
                  <template #default="{ row }">
                    {{ dateTimeText(row.occurredAt) }}
                  </template>
                </el-table-column>
                <el-table-column label="记录类型" width="110">
                  <template #default="{ row }">
                    {{ recordTypeLabel(row.recordType) }}
                  </template>
                </el-table-column>
                <el-table-column prop="recordNo" label="记录编号" width="150" />
                <el-table-column prop="content" label="记录内容" min-width="280" />
                <el-table-column prop="operatorName" label="操作人" width="110" />
                <el-table-column label="复核状态" width="110">
                  <template #default="{ row }">
                    {{ reviewStatusLabel(row.reviewStatus) }}
                  </template>
                </el-table-column>
              </el-table>
            </div>
            <DetailEmpty v-else-if="!recordsLoading" description="暂无病程记录" />
          </section>
        </el-tab-pane>

        <el-tab-pane label="用药记录" name="medications">
          <section v-loading="recordsLoading" class="detail-section">
            <h2 class="detail-section__title">用药记录</h2>
            <div v-if="medicationRecords.length > 0" class="record-table">
              <el-table :data="medicationRecords" row-key="id" border>
                <el-table-column label="执行时间" width="150">
                  <template #default="{ row }">
                    {{ dateTimeText(row.executedAt) }}
                  </template>
                </el-table-column>
                <el-table-column prop="drugName" label="药品名称" min-width="160" />
                <el-table-column label="剂量" width="110">
                  <template #default="{ row }">
                    {{ row.dosage }} {{ row.unit }}
                  </template>
                </el-table-column>
                <el-table-column label="给药途径" width="110">
                  <template #default="{ row }">
                    {{ routeLabel(row.route) }}
                  </template>
                </el-table-column>
                <el-table-column prop="frequency" label="频次" width="100" />
                <el-table-column prop="executorName" label="执行人" width="110" />
                <el-table-column label="执行状态" width="110">
                  <template #default="{ row }">
                    {{ execStatusLabel(row.execStatus) }}
                  </template>
                </el-table-column>
              </el-table>
            </div>
            <DetailEmpty v-else-if="!recordsLoading" description="暂无用药记录" />
          </section>
        </el-tab-pane>

        <el-tab-pane label="护理记录" name="nursing">
          <section v-loading="recordsLoading" class="detail-section">
            <h2 class="detail-section__title">护理记录</h2>
            <div v-if="nursingRecords.length > 0" class="record-table">
              <el-table :data="nursingRecords" row-key="id" border>
                <el-table-column label="执行时间" width="150">
                  <template #default="{ row }">
                    {{ dateTimeText(row.executedAt) }}
                  </template>
                </el-table-column>
                <el-table-column prop="nursingItem" label="护理项目" min-width="140" />
                <el-table-column label="护理级别" width="110">
                  <template #default="{ row }">
                    {{ nursingLevelLabel(row.nursingLevel) }}
                  </template>
                </el-table-column>
                <el-table-column prop="content" label="护理内容" min-width="280" />
                <el-table-column prop="executorName" label="执行人" width="110" />
                <el-table-column label="执行状态" width="110">
                  <template #default="{ row }">
                    {{ execStatusLabel(row.execStatus) }}
                  </template>
                </el-table-column>
              </el-table>
            </div>
            <DetailEmpty v-else-if="!recordsLoading" description="暂无护理记录" />
          </section>
        </el-tab-pane>

        <el-tab-pane label="患者评分" name="scores">
          <section class="detail-section">
            <h2 class="detail-section__title">患者评分</h2>
            <div v-if="detail.patientScores.length > 0" class="record-table">
              <el-table :data="detail.patientScores" row-key="id" border>
                <el-table-column label="评估时间" width="150">
                  <template #default="{ row }">
                    {{ dateTimeText(row.scoredAt) }}
                  </template>
                </el-table-column>
                <el-table-column prop="itemName" label="评分项目" min-width="180" />
                <el-table-column prop="score" label="得分" width="90" />
                <el-table-column prop="level" label="评估结果" width="120" />
                <el-table-column prop="scorerName" label="评估人" width="110" />
              </el-table>
            </div>
            <DetailEmpty v-else description="暂无患者评分" />
          </section>
        </el-tab-pane>

        <el-tab-pane label="转诊记录" name="referrals">
          <section class="detail-section">
            <h2 class="detail-section__title">转诊记录</h2>
            <div v-if="detail.referralRecords.length > 0" class="record-table">
              <el-table :data="detail.referralRecords" row-key="id" border>
                <el-table-column label="转诊时间" width="150">
                  <template #default="{ row }">
                    {{ dateTimeText(row.referredAt) }}
                  </template>
                </el-table-column>
                <el-table-column prop="fromOrganization" label="转出机构" min-width="170" />
                <el-table-column prop="toOrganization" label="转入机构" min-width="170" />
                <el-table-column prop="reason" label="转诊原因" min-width="180" />
                <el-table-column prop="status" label="状态" width="100" />
              </el-table>
            </div>
            <DetailEmpty v-else description="暂无转诊记录" />
          </section>
        </el-tab-pane>

        <el-tab-pane label="出警记录" name="dispatches">
          <section class="detail-section">
            <h2 class="detail-section__title">出警记录</h2>
            <div v-if="detail.dispatchRecords.length > 0" class="record-table">
              <el-table :data="detail.dispatchRecords" row-key="id" border>
                <el-table-column label="出车时间" width="150">
                  <template #default="{ row }">
                    {{ dateTimeText(row.dispatchedAt) }}
                  </template>
                </el-table-column>
                <el-table-column prop="plateNo" label="车牌" width="110" />
                <el-table-column prop="eventNo" label="关联事件" min-width="150" />
                <el-table-column prop="destination" label="送往机构" min-width="180" />
                <el-table-column prop="status" label="状态" width="100" />
              </el-table>
            </div>
            <DetailEmpty v-else description="暂无出警记录" />
          </section>
        </el-tab-pane>
      </el-tabs>
    </template>

    <DetailEmpty v-else-if="loadFailed" description="患者不存在或已被移除" />
  </section>
</template>

<style scoped lang="scss">
.detail-page {
  min-height: 100%;
}

.detail-page__back {
  margin-bottom: var(--spacing-md);
}

.detail-summary {
  margin-top: var(--spacing-lg);
}

.detail-tabs {
  margin-top: var(--spacing-lg);
}

.detail-tabs :deep(.el-tabs__item) {
  height: 46px;
  font-size: var(--font-size-base);
}

.detail-tabs :deep(.el-tabs__nav-wrap::after) {
  height: 1px;
  background: var(--color-border);
}

.detail-tabs :deep(.el-tabs__active-bar) {
  height: 3px;
  border-radius: 2px;
}

.detail-section {
  padding: var(--spacing-lg) 0 var(--spacing-xl);
}

.detail-section__title {
  position: relative;
  padding-left: 12px;
  margin: 0 0 var(--spacing-lg);
  font-size: var(--font-size-lg);
  font-weight: 600;
  line-height: 1.4;
  color: var(--color-text);
}

.detail-section__title::before {
  position: absolute;
  top: 50%;
  left: 0;
  width: 3px;
  height: 16px;
  background: var(--color-primary);
  border-radius: 2px;
  transform: translateY(-50%);
  content: '';
}

.info-list {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: var(--spacing-lg);
  max-width: 720px;
  padding: var(--spacing-lg);
  margin: 0;
  background: var(--color-bg-muted);
  border-radius: var(--border-radius-lg);
}

.info-list__item dt {
  font-size: var(--font-size-sm);
  color: var(--color-text-secondary);
}

.info-list__item dd {
  margin: 4px 0 0;
  font-size: var(--font-size-base);
  color: var(--color-text);
}

.event-card {
  display: inline-flex;
  align-items: center;
  gap: var(--spacing-md);
  padding: 14px 18px;
  background: var(--color-bg-active);
  border: 1px solid var(--color-primary-light);
  border-radius: var(--border-radius-lg);
}

.event-card__label {
  font-size: var(--font-size-sm);
  color: var(--color-text-secondary);
}

.event-card__value {
  font-size: var(--font-size-base);
  font-weight: 600;
  color: var(--color-secondary);
}

.record-table {
  overflow: hidden;
  border-radius: var(--border-radius-lg);
}

.record-table :deep(.el-table) {
  --el-table-header-bg-color: var(--color-bg-muted);
  --el-table-row-hover-bg-color: var(--color-bg-active);
  --el-table-border-color: var(--color-border);
  --el-table-header-text-color: var(--color-text-secondary);
  --el-table-text-color: var(--color-text);

  font-size: var(--font-size-sm);
}

.record-table :deep(.el-table th.el-table__cell) {
  height: 44px;
  padding: 8px 0;
  font-weight: 600;
}

.record-table :deep(.el-table td.el-table__cell) {
  padding: 14px 0;
}

.record-table :deep(.el-table .cell) {
  padding: 0 12px;
  line-height: 1.5;
  word-break: break-word;
}

@media (width <= 900px) {
  .info-list {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>
