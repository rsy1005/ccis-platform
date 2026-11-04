<script setup lang="ts">
import type { StatusTimeoutInfo } from '@/features/emergency-dispatch/dispatch-list/composables/useStatusTimeout'
import type {
  AmbulanceRow,
  AmbulanceStatus,
} from '@/features/emergency-dispatch/dispatch-list/types/ambulance'
import { computed, onMounted, ref } from 'vue'
import { fetchVehiclePage } from '@/features/emergency-dispatch/dispatch-list/api/vehicle-ledger-api'
import AmbulanceDetailDrawer from '@/features/emergency-dispatch/dispatch-list/components/AmbulanceDetailDrawer.vue'
import {
  evaluateStatusTimeout,
  statusTimeoutText,
} from '@/features/emergency-dispatch/dispatch-list/composables/useStatusTimeout'
import { formatDate } from '@/utils/format-date'
import { showActionError } from '@/utils/request'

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

type StatusFilter = AmbulanceStatus | 'all'

const STATUS_FILTERS: Array<{ value: StatusFilter; label: string }> = [
  { value: 'all', label: '全部' },
  ...(Object.keys(STATUS_META) as AmbulanceStatus[]).map((value) => ({
    value,
    label: STATUS_META[value].label,
  })),
]

const activeStatus = ref<StatusFilter>('all')
const loading = ref(false)
const ambulances = ref<AmbulanceRow[]>([])
const pageNum = ref(1)
const pageSize = ref(20)
const total = ref(0)
const detailVisible = ref(false)
const detailId = ref<number | null>(null)

/** 同步失败时提示数据截止时间（接口 4.5.1 业务规则）。 */
const syncHint = computed(() => {
  const failed = ambulances.value.find((row) => row.syncStatus === 'FAILED')
  if (!failed) {
    return ''
  }
  const at = formatDate(failed.syncedAt, 'MM-DD HH:mm')
  return at ? `数据同步于 ${at}` : '数据同步失败'
})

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

function selectStatus(value: StatusFilter) {
  if (activeStatus.value === value) {
    return
  }
  activeStatus.value = value
  pageNum.value = 1
  void refresh()
}

function handleDetail(row: AmbulanceRow) {
  detailId.value = row.id
  detailVisible.value = true
}

function handlePageChange(page: number) {
  pageNum.value = page
  void refresh()
}

function handlePageSizeChange(size: number) {
  pageSize.value = size
  pageNum.value = 1
  void refresh()
}

async function refresh() {
  loading.value = true
  try {
    const page = await fetchVehiclePage({
      pageNum: pageNum.value,
      pageSize: pageSize.value,
      status: activeStatus.value,
    })
    ambulances.value = page.list
    total.value = page.total
  } catch (error) {
    showActionError(error)
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <section class="feature-page dispatch-page">
    <header class="dispatch-page__head">
      <h1 class="dispatch-page__title">当天出警车辆台账</h1>
      <div class="dispatch-page__meta">
        <span v-if="syncHint" class="dispatch-page__sync">{{ syncHint }}</span>
        <span class="dispatch-page__count">共 {{ total }} 辆</span>
      </div>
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
      <el-table :data="ambulances" row-key="id" empty-text="暂无车辆">
        <el-table-column label="车牌" min-width="140">
          <template #default="{ row }">
            <span class="plate__number">{{ row.plateNo }}</span>
          </template>
        </el-table-column>
        <el-table-column prop="vehicleCode" label="编号" min-width="120" />
        <el-table-column prop="organizationName" label="所属单位" min-width="200" />
        <el-table-column label="车辆类型" min-width="110">
          <template #default="{ row }">
            {{ row.vehicleType || '—' }}
          </template>
        </el-table-column>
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

    <div class="dispatch-page__pager">
      <el-pagination
        :current-page="pageNum"
        :page-size="pageSize"
        :page-sizes="[10, 20, 50, 100]"
        :total="total"
        layout="total, sizes, prev, pager, next"
        background
        @current-change="handlePageChange"
        @size-change="handlePageSizeChange"
      />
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

.dispatch-page__meta {
  display: flex;
  flex: none;
  align-items: baseline;
  gap: var(--spacing-md);
}

.dispatch-page__sync {
  font-size: var(--font-size-sm);
  color: var(--color-warning);
}

.dispatch-page__count {
  flex: none;
  font-size: var(--font-size-base);
  color: var(--color-text-secondary);
}

.dispatch-page__pager {
  display: flex;
  justify-content: flex-end;
  padding: var(--spacing-md) 0 var(--spacing-sm);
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
