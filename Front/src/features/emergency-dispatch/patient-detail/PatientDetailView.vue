<script setup lang="ts">
import type {
  PatientDetail,
  PatientOverview,
  PrehospitalRecordListItem,
  VitalSignsPoint,
} from '@/features/emergency-dispatch/patient-detail/types/patient-detail'
import axios from 'axios'
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useDict } from '@/composables/useDict'
import {
  fetchPatientSummary,
  toPatientDetail,
  toPatientOverview,
} from '@/features/emergency-dispatch/patient-detail/api/patient-summary-api'
import {
  fetchPatientVitals,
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
import { usePatientNews } from '@/features/emergency-dispatch/patient-detail/composables/use-patient-news'
import { usePatientRecords } from '@/features/emergency-dispatch/patient-detail/composables/use-patient-records'
import { usePatientSummary } from '@/features/emergency-dispatch/patient-detail/composables/use-patient-summary'
import { getUnitTemplate } from '@/features/handover-center/constants/handover-templates'
import { findHandoverPatientByEmergencyId } from '@/shared/api/handover-api'
import { fetchPrehospitalRecordPage } from '@/shared/api/prehospital-record-api'
import PageBack from '@/shared/ui/PageBack.vue'
import { usePermissionStore } from '@/stores/permission-store'
import { formatDate } from '@/utils/format-date'
import { getErrorMessage } from '@/utils/request'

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
/** 页面根节点，用于切换 Tab 后找回外层滚动容器。 */
const pageRoot = ref<HTMLElement | null>(null)
const detail = ref<PatientDetail | null>(null)
const overview = ref<PatientOverview | null>(null)
const loading = ref(false)
const loadFailed = ref(false)
const loadError = ref('')
const prehospitalRecords = ref<PrehospitalRecordListItem[]>([])
const prehospitalLoading = ref(false)
const prehospitalFailed = ref(false)
const vitalSeries = ref<VitalSignsPoint[]>([])
const vitalSeriesLoading = ref(false)
const vitalSeriesFailed = ref(false)

/** 最新体征快照以摘要接口为准，时序曲线另由 /vitals 加载。 */
const vitalSigns = computed(() => overview.value?.vitalSigns ?? null)

/**
 * 页面只用到 vitalsTrend.latest，24 小时体征序列并不展示；
 * 收窄窗口能把摘要响应体压小，数据密集的患者才不会超时。
 */
const SUMMARY_QUERY = { windowHours: 1 }

/** 网络层失败时带上 axios 原始信息，便于区分超时、代理中断等情况。 */
function loadErrorText(error: unknown): string {
  if (axios.isAxiosError(error) && !error.response) {
    if (error.code === 'ECONNABORTED' || error.code === 'ETIMEDOUT') {
      return '患者摘要加载超时，请点击重新加载。'
    }
    return `网络异常：${error.message}`
  }
  return getErrorMessage(error, '患者详情加载失败，请稍后重试。')
}

const {
  newsHistory,
  latestNews,
  newsLoading,
  latestLoading: latestNewsLoading,
  newsFailed,
  load: loadNews,
} = usePatientNews()

const {
  clinicalRecords,
  medicationRecords,
  nursingRecords,
  loading: recordsLoading,
  failed: recordsFailed,
  load: loadRecords,
} = usePatientRecords()

const { label: recordTypeLabel } = useDict('clinical_record_type')
const { label: reviewStatusLabel } = useDict('clinical_review_status')
const { label: execStatusLabel } = useDict('exec_status')
const { label: routeLabel } = useDict('medication_route')
const { label: nursingLevelLabel } = useDict('nursing_level')

const { dimensions: summaryDimensions } = usePatientSummary({
  detail,
  overview,
  vitalSeries,
  newsHistory,
})

onMounted(() => {
  void load()
})

// 同一路由记录下切换患者时组件会被复用，必须跟随路由参数重新加载。
watch(
  () => route.params.id,
  () => void load(),
)

async function load() {
  const raw = route.params.id
  const id = Number(Array.isArray(raw) ? raw[0] : raw)
  loadFailed.value = false
  loadError.value = ''
  if (!Number.isFinite(id)) {
    loadFailed.value = true
    return
  }
  // 摘要决定整页能否渲染，先发；其余 Tab 数据跟在后面并行加载，慢接口不会把摘要挤到后面。
  loading.value = true
  const summaryRequest = fetchPatientSummary(id, SUMMARY_QUERY)
  void loadPrehospitalRecords(id)
  void loadVitalSeries(id)
  void loadNews(id)
  void loadRecords(id)
  try {
    const summary = await summaryRequest
    detail.value = toPatientDetail(summary)
    overview.value = toPatientOverview(summary)
  } catch (error) {
    console.error(`[patient-detail] 患者 ${id} 摘要加载失败`, error)
    detail.value = null
    overview.value = null
    loadFailed.value = true
    loadError.value = loadErrorText(error)
  } finally {
    loading.value = false
  }
}

async function loadPrehospitalRecords(id: number) {
  prehospitalLoading.value = true
  prehospitalFailed.value = false
  try {
    const page = await fetchPrehospitalRecordPage({ patientId: id })
    prehospitalRecords.value = page.list
  } catch {
    prehospitalRecords.value = []
    prehospitalFailed.value = true
  } finally {
    prehospitalLoading.value = false
  }
}

async function loadVitalSeries(id: number) {
  vitalSeriesLoading.value = true
  vitalSeriesFailed.value = false
  try {
    const page = await fetchPatientVitals(id, { maxPoints: 200, pageNum: 1, pageSize: 200 })
    vitalSeries.value = toVitalSignsPoints(page)
  } catch {
    vitalSeries.value = []
    vitalSeriesFailed.value = true
  } finally {
    vitalSeriesLoading.value = false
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
  scrollPageToTop()
  activeTab.value = tab
}

/**
 * 各 Tab 的内容高度差别很大，保留上一页的滚动位置会直接落到新内容中段，
 * 看起来像页面在乱跳。切换后把外层滚动容器复位到顶部。
 */
function scrollPageToTop() {
  let node: HTMLElement | null = pageRoot.value?.parentElement ?? null
  while (node) {
    const { overflowY } = getComputedStyle(node)
    if ((overflowY === 'auto' || overflowY === 'scroll') && node.scrollHeight > node.clientHeight) {
      node.scrollTop = 0
      return
    }
    node = node.parentElement
  }
}
</script>

<template>
  <section ref="pageRoot" v-loading="loading" class="feature-page detail-page">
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

      <el-tabs v-model="activeTab" class="detail-tabs" @tab-change="scrollPageToTop">
        <el-tab-pane label="概览" name="overview">
          <section class="detail-section">
            <h2 class="detail-section__title">生命体征</h2>
            <PatientVitalSignsPanel :vital-signs="vitalSigns" :loading="vitalSeriesLoading" />
          </section>

          <section class="detail-section">
            <h2 class="detail-section__title">检查记录</h2>
            <ExaminationRecordPanel
              :items="overview?.exams.items ?? []"
              :truncated="overview?.exams.truncated ?? false"
              :loading="loading"
            />
          </section>

          <section class="detail-section">
            <h2 class="detail-section__title">处置记录</h2>
            <TreatmentRecordPanel
              :items="overview?.treatments.items ?? []"
              :truncated="overview?.treatments.truncated ?? false"
              :loading="loading"
            />
          </section>

          <section class="detail-section">
            <h2 class="detail-section__title">会诊意见</h2>
            <ConsultationOpinionPanel
              :opinions="overview?.opinions.items ?? []"
              :truncated="overview?.opinions.truncated ?? false"
              :loading="loading"
            />
          </section>

          <section class="detail-section">
            <h2 class="detail-section__title">风险评估</h2>
            <RiskAssessmentPanel
              :news="latestNews"
              :warnings="overview?.risks.items ?? []"
              :loading="newsLoading || latestNewsLoading || loading"
              :failed="newsFailed"
            />
          </section>

          <section class="detail-section">
            <h2 class="detail-section__title">未完成事项</h2>
            <PendingItemsPanel
              :items="overview?.todos.items ?? []"
              :truncated="overview?.todos.truncated ?? false"
              :loading="loading"
            />
          </section>
        </el-tab-pane>

        <el-tab-pane label="院前病历" name="prehospital">
          <section class="detail-section">
            <h2 class="detail-section__title">院前病历</h2>
            <PrehospitalRecordPanel
              :records="prehospitalRecords"
              :loading="prehospitalLoading"
              :failed="prehospitalFailed"
            />
          </section>
        </el-tab-pane>

        <el-tab-pane label="体征时序" name="vital-trend">
          <section class="detail-section">
            <h2 class="detail-section__title">体征时序</h2>
            <VitalSignsTrendPanel
              :points="vitalSeries"
              :loading="vitalSeriesLoading"
              :failed="vitalSeriesFailed"
            />
          </section>
        </el-tab-pane>

        <el-tab-pane label="NEWS 历史" name="news-history">
          <section class="detail-section">
            <h2 class="detail-section__title">NEWS 历史</h2>
            <NewsHistoryPanel :records="newsHistory" :loading="newsLoading" :failed="newsFailed" />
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
            <DetailEmpty
              v-else-if="!recordsLoading"
              :description="recordsFailed ? '加载失败，请稍后重试' : '暂无病程记录'"
            />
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
                  <template #default="{ row }"> {{ row.dosage }} {{ row.unit }} </template>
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
            <DetailEmpty
              v-else-if="!recordsLoading"
              :description="recordsFailed ? '加载失败，请稍后重试' : '暂无用药记录'"
            />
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
            <DetailEmpty
              v-else-if="!recordsLoading"
              :description="recordsFailed ? '加载失败，请稍后重试' : '暂无护理记录'"
            />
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

    <DetailEmpty v-else-if="loadFailed" :description="loadError || '患者不存在或已被移除'">
      <el-button :loading="loading" @click="load">重新加载</el-button>
    </DetailEmpty>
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
