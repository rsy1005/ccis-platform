<script setup lang="ts">
import type { PatientDetail } from '@/features/emergency-dispatch/patient-detail/types/patient-detail'
import type { Gender, PatientStage } from '@/features/emergency-dispatch/patient-list/types/patient'
import { onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import DetailEmpty from '@/features/emergency-dispatch/patient-detail/components/DetailEmpty.vue'
import { mockPatientDetail } from '@/mocks/patient-detail-mock'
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

const activeTab = ref('overview')
const detail = ref<PatientDetail | null>(null)
const loading = ref(false)
const loadFailed = ref(false)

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

function genderText(gender: Gender) {
  return GENDER_LABELS[gender]
}

function stageMeta(stage: PatientStage) {
  return STAGE_META[stage]
}

function dateTimeText(value: string) {
  return formatDate(value, 'YYYY-MM-DD HH:mm')
}
</script>

<template>
  <section v-loading="loading" class="feature-page detail-page">
    <template v-if="detail">
      <header class="detail-head">
        <div class="detail-head__main">
          <h1 class="detail-head__name">{{ detail.patient.name }}</h1>
          <p class="detail-head__meta">
            {{ detail.patient.patientNo }} · {{ genderText(detail.patient.gender) }} ·
            {{ detail.patient.age }} 岁 · {{ detail.patient.phone || '—' }}
          </p>
          <p class="detail-head__complaint">{{ detail.patient.chiefComplaint || '—' }}</p>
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
            <h2 class="detail-section__title">临床时间轴</h2>
            <DetailEmpty description="暂无临床记录" />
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

        <el-tab-pane label="病例记录" name="cases">
          <section class="detail-section">
            <h2 class="detail-section__title">病例记录</h2>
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
            <DetailEmpty v-else description="暂无病例记录" />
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
