<script setup lang="ts">
import type {
  NewsRecord,
  PatientDetail,
  PatientVitalSigns,
  PrehospitalRecord,
  VitalSignsPoint,
} from '@/features/emergency-dispatch/patient-detail/types/patient-detail'
import type { Gender, PatientStage } from '@/features/emergency-dispatch/patient-list/types/patient'
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import DetailEmpty from '@/features/emergency-dispatch/patient-detail/components/DetailEmpty.vue'
import NewsHistoryPanel from '@/features/emergency-dispatch/patient-detail/components/NewsHistoryPanel.vue'
import PatientVitalSignsPanel from '@/features/emergency-dispatch/patient-detail/components/PatientVitalSignsPanel.vue'
import PrehospitalRecordPanel from '@/features/emergency-dispatch/patient-detail/components/PrehospitalRecordPanel.vue'
import VitalSignsTrendPanel from '@/features/emergency-dispatch/patient-detail/components/VitalSignsTrendPanel.vue'
import { getUnitTemplate } from '@/features/handover-center/constants/handover-templates'
import {
  mockNewsHistory,
  mockPatientDetail,
  mockPatientVitalSigns,
  mockPrehospitalRecords,
  mockVitalSignsSeries,
} from '@/mocks/patient-detail-mock'
import { findHandoverPatientByEmergencyId } from '@/shared/api/handover-api'
import PageBack from '@/shared/ui/PageBack.vue'
import { usePermissionStore } from '@/stores/permission-store'
import { formatDate } from '@/utils/format-date'

type Tone = 'red' | 'orange' | 'blue' | 'gray' | 'green'

interface StageMeta {
  label: string
  tone: Tone
}

const STAGE_META: Record<PatientStage, StageMeta> = {
  pending: { label: '待治', tone: 'orange' },
  received: { label: '已接收', tone: 'gray' },
  treating: { label: '在治', tone: 'red' },
  consulting: { label: '会诊中', tone: 'blue' },
  referring: { label: '转诊中', tone: 'orange' },
  transporting: { label: '转运中', tone: 'blue' },
  discharged: { label: '出院', tone: 'green' },
}

const GENDER_LABELS: Record<Gender, string> = {
  male: '男',
  female: '女',
}

const route = useRoute()
const router = useRouter()
const permission = usePermissionStore()
const ledgerPatient = computed(() => {
  const raw = route.params.id
  const id = Number(Array.isArray(raw) ? raw[0] : raw)
  return permission.has('handover:view') ? findHandoverPatientByEmergencyId(id) : undefined
})

const activeTab = ref('overview')
const detail = ref<PatientDetail | null>(null)
const loading = ref(false)
const loadFailed = ref(false)
const vitalSigns = ref<PatientVitalSigns | null>(null)
const vitalLoading = ref(false)
const prehospitalRecords = ref<PrehospitalRecord[]>([])
const prehospitalLoading = ref(false)
const vitalSeries = ref<VitalSignsPoint[]>([])
const vitalSeriesLoading = ref(false)
const newsHistory = ref<NewsRecord[]>([])
const newsLoading = ref(false)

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
  void loadVitalSigns(id)
  void loadPrehospitalRecords(id)
  void loadVitalSeries(id)
  void loadNewsHistory(id)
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

async function loadVitalSigns(id: number) {
  vitalLoading.value = true
  try {
    vitalSigns.value = await mockPatientVitalSigns(id)
  } catch {
    vitalSigns.value = null
  } finally {
    vitalLoading.value = false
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
    vitalSeries.value = await mockVitalSignsSeries(id)
  } catch {
    vitalSeries.value = []
  } finally {
    vitalSeriesLoading.value = false
  }
}

async function loadNewsHistory(id: number) {
  newsLoading.value = true
  try {
    newsHistory.value = await mockNewsHistory(id)
  } catch {
    newsHistory.value = []
  } finally {
    newsLoading.value = false
  }
}

function genderText(gender: Gender) {
  return GENDER_LABELS[gender]
}

function stageMeta(stage: PatientStage) {
  return STAGE_META[stage]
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
</script>

<template>
  <section v-loading="loading" class="feature-page detail-page">
    <PageBack class="detail-page__back" />

    <template v-if="detail">
      <header class="detail-head">
        <div class="detail-head__main">
          <h1 class="detail-head__name">{{ detail.patient.name }}</h1>
          <p class="detail-head__meta">
            {{ detail.patient.patientNo }} · {{ genderText(detail.patient.gender) }} ·
            {{ detail.patient.age }} 岁 · {{ detail.patient.phone || '—' }}
          </p>
          <p class="detail-head__complaint">{{ detail.patient.chiefComplaint || '—' }}</p>
          <div v-if="ledgerPatient" class="detail-head__handover">
            <el-button link type="primary" @click="openHandover">查看交班</el-button>
            <span class="detail-head__unit">
              所在单元：{{ getUnitTemplate(ledgerPatient.unit).label }}
            </span>
          </div>
        </div>
        <dl class="detail-head__facts">
          <div>
            <dt>机构</dt>
            <dd>{{ detail.patient.organizationName || '—' }}</dd>
          </div>
          <div>
            <dt>科室</dt>
            <dd>{{ detail.patient.departmentName || '—' }}</dd>
          </div>
          <div>
            <dt>床位</dt>
            <dd>{{ detail.patient.bedNo || '未分配' }}</dd>
          </div>
          <div>
            <dt>阶段</dt>
            <dd>
              <span class="pill pill--dot" :class="`pill--${stageMeta(detail.patient.stage).tone}`">
                {{ stageMeta(detail.patient.stage).label }}
              </span>
            </dd>
          </div>
        </dl>
      </header>

      <el-tabs v-model="activeTab" class="detail-tabs">
        <el-tab-pane label="概览" name="overview">
          <section class="detail-section">
            <h2 class="detail-section__title">生命体征</h2>
            <PatientVitalSignsPanel :vital-signs="vitalSigns" :loading="vitalLoading" />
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
          <section class="detail-section">
            <h2 class="detail-section__title">病程记录</h2>
            <div v-if="detail.caseRecords.length > 0" class="record-table">
              <el-table :data="detail.caseRecords" row-key="id" border>
                <el-table-column label="记录时间" width="150">
                  <template #default="{ row }">
                    {{ dateTimeText(row.recordedAt) }}
                  </template>
                </el-table-column>
                <el-table-column prop="category" label="类型" width="110" />
                <el-table-column prop="title" label="记录标题" min-width="160" />
                <el-table-column prop="content" label="记录内容" min-width="280" />
                <el-table-column prop="doctorName" label="记录医生" width="110" />
              </el-table>
            </div>
            <DetailEmpty v-else description="暂无病程记录" />
          </section>
        </el-tab-pane>

        <el-tab-pane label="用药记录" name="medications">
          <section class="detail-section">
            <h2 class="detail-section__title">用药记录</h2>
            <div v-if="detail.medicationRecords.length > 0" class="record-table">
              <el-table :data="detail.medicationRecords" row-key="id" border>
                <el-table-column label="用药时间" width="150">
                  <template #default="{ row }">
                    {{ dateTimeText(row.administeredAt) }}
                  </template>
                </el-table-column>
                <el-table-column prop="drugName" label="药品名称" min-width="160" />
                <el-table-column prop="dosage" label="剂量" width="100" />
                <el-table-column prop="route" label="给药途径" width="110" />
                <el-table-column prop="frequency" label="频次" width="100" />
                <el-table-column prop="doctorName" label="开嘱医生" width="110" />
                <el-table-column prop="nurseName" label="执行护士" width="110" />
              </el-table>
            </div>
            <DetailEmpty v-else description="暂无用药记录" />
          </section>
        </el-tab-pane>

        <el-tab-pane label="护理记录" name="nursing">
          <section class="detail-section">
            <h2 class="detail-section__title">护理记录</h2>
            <div v-if="detail.nursingRecords.length > 0" class="record-table">
              <el-table :data="detail.nursingRecords" row-key="id" border>
                <el-table-column label="记录时间" width="150">
                  <template #default="{ row }">
                    {{ dateTimeText(row.recordedAt) }}
                  </template>
                </el-table-column>
                <el-table-column prop="category" label="类型" width="110" />
                <el-table-column prop="content" label="护理内容" min-width="280" />
                <el-table-column prop="nurseName" label="护士" width="110" />
              </el-table>
            </div>
            <DetailEmpty v-else description="暂无护理记录" />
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

.detail-head {
  display: flex;
  justify-content: space-between;
  gap: var(--spacing-xl);
  padding-bottom: var(--spacing-xl);
  border-bottom: 1px solid var(--color-border);
}

.detail-head__main {
  min-width: 0;
}

.detail-head__name {
  margin: 0;
  font-size: 24px;
  font-weight: 600;
  line-height: 1.3;
  color: var(--color-text);
}

.detail-head__meta {
  margin: var(--spacing-sm) 0 0;
  font-size: var(--font-size-base);
  line-height: 1.5;
  color: var(--color-text-secondary);
}

.detail-head__complaint {
  margin: var(--spacing-md) 0 0;
  font-size: var(--font-size-base);
  line-height: 1.6;
  color: var(--color-text);
}

.detail-head__handover {
  display: flex;
  align-items: center;
  gap: var(--spacing-sm);
  margin-top: var(--spacing-md);
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
}

.detail-head__facts {
  display: grid;
  flex: none;
  grid-template-columns: repeat(2, minmax(110px, auto));
  gap: var(--spacing-md) 56px;
  margin: 0;
}

.detail-head__facts dt {
  font-size: var(--font-size-sm);
  color: var(--color-text-placeholder);
}

.detail-head__facts dd {
  margin: 4px 0 0;
  font-size: var(--font-size-base);
  color: var(--color-text);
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

.pill {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  padding: 2px 8px;
  font-size: var(--font-size-xs);
  font-weight: 500;
  line-height: 1.5;
  white-space: nowrap;
  border-radius: var(--border-radius-sm);
}

.pill--dot::before {
  width: 5px;
  height: 5px;
  background: currentcolor;
  border-radius: 50%;
  content: '';
}

.pill--red {
  color: var(--color-danger);
  background: var(--color-danger-bg);
}

.pill--orange {
  color: var(--color-warning);
  background: var(--color-warning-bg);
}

.pill--blue {
  color: var(--color-secondary);
  background: var(--color-primary-soft);
}

.pill--gray {
  color: var(--color-info);
  background: var(--color-info-bg);
}

.pill--green {
  color: var(--color-success);
  background: var(--color-success-bg);
}

@media (width <= 900px) {
  .detail-head {
    flex-direction: column;
  }

  .info-list {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>
