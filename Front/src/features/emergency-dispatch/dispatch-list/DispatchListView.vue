<script setup lang="ts">
import type { StatusTimeoutInfo } from '@/features/emergency-dispatch/dispatch-list/composables/useStatusTimeout'
import type {
  AmbulanceRow,
  AmbulanceStatus,
} from '@/features/emergency-dispatch/dispatch-list/types/ambulance'
import { computed, onMounted, ref } from 'vue'
import AmbulanceDetailDrawer from '@/features/emergency-dispatch/dispatch-list/components/AmbulanceDetailDrawer.vue'
import {
  evaluateStatusTimeout,
  statusTimeoutText,
} from '@/features/emergency-dispatch/dispatch-list/composables/useStatusTimeout'
import { fetchAmbulanceList } from '@/shared/api/ambulance-api'

type StatusTone = 'orange' | 'red' | 'blue' | 'gray'

interface StatusMeta {
  label: string
  tone: StatusTone
}

const STATUS_META: Record<AmbulanceStatus, StatusMeta> = {
  standby: { label: '待命', tone: 'gray' },
  dispatched: { label: '出警中', tone: 'orange' },
  on_scene: { label: '现场处置', tone: 'red' },
  returning: { label: '返程途中', tone: 'blue' },
  offline: { label: '离线', tone: 'gray' },
  maintenance: { label: '维保', tone: 'gray' },
}

const STATUS_FILTERS = [
  { value: 'all', label: '全部' },
  ...Object.entries(STATUS_META).map(([value, meta]) => ({ value, label: meta.label })),
]

const activeStatus = ref('all')
const loading = ref(false)
const ambulances = ref<AmbulanceRow[]>([])
const detailVisible = ref(false)
const detailId = ref<number | null>(null)

const filteredRows = computed(() =>
  activeStatus.value === 'all'
    ? ambulances.value
    : ambulances.value.filter((row) => row.status === activeStatus.value),
)

/** 行 id -> 超时判定结果，随列表刷新时重算（无独立定时器）。 */
const timeoutMap = computed(() => {
  const map: Record<number, StatusTimeoutInfo> = {}
  for (const row of ambulances.value) {
    map[row.id] = evaluateStatusTimeout(row.status, row.statusSince)
  }
  return map
})

onMounted(() => {
  void refresh()
})

function statusMeta(row: AmbulanceRow) {
  return STATUS_META[row.status]
}

function crewText(row: AmbulanceRow) {
  return row.crewNames.length > 0 ? row.crewNames.join(' / ') : '—'
}

function taskText(row: AmbulanceRow) {
  return row.taskNo ?? '—'
}

function selectStatus(value: string) {
  activeStatus.value = value
}

function handleDetail(row: AmbulanceRow) {
  detailId.value = row.id
  detailVisible.value = true
}

async function refresh() {
  if (loading.value) {
    return
  }
  loading.value = true
  try {
    ambulances.value = await fetchAmbulanceList()
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <section class="feature-page dispatch-page">
    <header class="dispatch-page__head">
      <h1 class="dispatch-page__title">当天出警车辆台账</h1>
      <span class="dispatch-page__count">共 {{ filteredRows.length }} 辆</span>
    </header>

    <div class="dispatch-page__filter">
      <div class="filter-pills" role="group" aria-label="按状态筛选">
        <button
          v-for="item in STATUS_FILTERS"
          :key="item.value"
          type="button"
          class="filter-pill"
          :class="{ 'is-active': activeStatus === item.value }"
          :aria-pressed="activeStatus === item.value"
          @click="selectStatus(item.value)"
        >
          {{ item.label }}
        </button>
      </div>
      <el-button :loading="loading" @click="refresh"> 刷新 </el-button>
    </div>

    <div v-loading="loading" class="dispatch-page__table">
      <el-table :data="filteredRows" row-key="id" empty-text="暂无车辆">
        <el-table-column label="车牌" min-width="140">
          <template #default="{ row }">
            <span class="plate__number">{{ row.plateNo }}</span>
          </template>
        </el-table-column>
        <el-table-column prop="vehicleCode" label="编号" min-width="120" />
        <el-table-column prop="organizationName" label="所属单位" min-width="200" />
        <el-table-column prop="hospitalName" label="绑定医院" min-width="200" />
        <el-table-column label="随车班组" min-width="160">
          <template #default="{ row }">
            {{ crewText(row) }}
          </template>
        </el-table-column>
        <el-table-column label="状态" width="150">
          <template #default="{ row }">
            <div class="status-cell">
              <span class="status-badge" :class="`status-badge--${statusMeta(row).tone}`">
                {{ statusMeta(row).label }}
              </span>
              <span v-if="timeoutMap[row.id]?.isTimeout" class="status-cell__timeout">
                {{ statusTimeoutText(timeoutMap[row.id]) }}
              </span>
            </div>
          </template>
        </el-table-column>
        <el-table-column label="关联事件" min-width="180">
          <template #default="{ row }">
            <span :class="{ 'is-empty': !row.taskNo }">{{ taskText(row) }}</span>
          </template>
        </el-table-column>
        <el-table-column label="操作" width="90" fixed="right">
          <template #default="{ row }">
            <el-button link type="primary" @click="handleDetail(row)"> 详情 </el-button>
          </template>
        </el-table-column>
      </el-table>
    </div>

    <AmbulanceDetailDrawer v-model="detailVisible" :vehicle-id="detailId" />
  </section>
</template>

<style scoped lang="scss">
.dispatch-page__head {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: var(--spacing-lg);
  margin-bottom: var(--spacing-md);
}

.dispatch-page__title {
  margin: 0;
  font-size: var(--font-size-lg);
  font-weight: 600;
  line-height: 1.4;
  color: var(--color-text);
}

.dispatch-page__endpoint {
  margin-left: 4px;
  font-size: var(--font-size-sm);
  font-weight: 400;
  color: var(--color-text-secondary);
}

.dispatch-page__count {
  flex: none;
  font-size: var(--font-size-base);
  color: var(--color-text-secondary);
}

.dispatch-page__filter {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: var(--spacing-lg);
  padding: var(--spacing-md) var(--spacing-lg);
  margin-bottom: var(--spacing-md);
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
}

.filter-pills {
  display: flex;
  flex-wrap: wrap;
  gap: var(--spacing-sm);
}

.filter-pill {
  height: 34px;
  padding: 0 18px;
  font-size: var(--font-size-base);
  color: var(--color-text);
  cursor: pointer;
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-sm);
  transition:
    color 0.18s ease,
    background-color 0.18s ease,
    border-color 0.18s ease;
}

.filter-pill:hover {
  color: var(--color-primary);
  border-color: var(--color-primary-light);
}

.filter-pill.is-active {
  color: var(--color-text-inverse);
  background: var(--color-text);
  border-color: var(--color-text);
}

.dispatch-page__table {
  overflow: hidden;
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
}

.dispatch-page__table :deep(.el-table) {
  --el-table-header-bg-color: var(--color-bg-muted);
  --el-table-row-hover-bg-color: var(--color-bg-active);
  --el-table-border-color: var(--color-border);
  --el-table-header-text-color: var(--color-text-secondary);
  --el-table-text-color: var(--color-text);
}

.dispatch-page__table :deep(.el-table th.el-table__cell) {
  height: 48px;
  padding: 0;
  font-weight: 600;
}

.dispatch-page__table :deep(.el-table td.el-table__cell) {
  padding: 20px 0;
}

.dispatch-page__table :deep(.el-table .cell) {
  padding: 0 20px;
}

.dispatch-page__table :deep(.el-table__inner-wrapper::before) {
  display: none;
}

.plate__number {
  display: block;
  font-size: 15px;
  font-weight: 600;
  line-height: 1.3;
  color: var(--color-text);
}

.status-badge {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 4px 10px;
  font-size: var(--font-size-sm);
  font-weight: 500;
  line-height: 1.5;
  white-space: nowrap;
  border-radius: var(--border-radius-sm);
}

.status-badge::before {
  width: 6px;
  height: 6px;
  background: currentcolor;
  border-radius: 50%;
  content: '';
}

.status-badge--orange {
  color: var(--color-warning);
  background: var(--color-warning-bg);
}

.status-badge--red {
  color: var(--color-danger);
  background: var(--color-danger-bg);
}

.status-badge--blue {
  color: var(--color-secondary);
  background: var(--color-primary-soft);
}

.status-badge--gray {
  color: var(--color-info);
  background: var(--color-info-bg);
}

.status-cell {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 4px;
}

.status-cell__timeout {
  font-size: var(--font-size-xs);
  font-weight: 600;
  color: var(--color-danger);
}

.is-empty {
  color: var(--color-text-placeholder);
}
</style>
