<script setup lang="ts">
import type {
  TransferQuery,
  TransferRow,
  TransferStats,
  TransferStatus,
} from '@/shared/api/hospital-transfer-api'
import { ElMessage, ElMessageBox } from 'element-plus'
import { computed, ref, watch } from 'vue'
import { useDict } from '@/composables/useDict'
import { useRequest } from '@/composables/useRequest'
import { useTable } from '@/composables/useTable'
import TransferCreateDialog from '@/features/county-critical-care/hospital-transfer/components/TransferCreateDialog.vue'
import TransferHandoverDialog from '@/features/county-critical-care/hospital-transfer/components/TransferHandoverDialog.vue'
import {
  fetchTransferList,
  fetchTransferStats,
  receiveTransfer,
} from '@/shared/api/hospital-transfer-api'
import DataTable from '@/shared/ui/DataTable.vue'
import SearchForm from '@/shared/ui/SearchForm.vue'
import { formatDate } from '@/utils/format-date'
import { showActionError } from '@/utils/request'

const { label: statusLabel, color: statusColor } = useDict('transfer_status')
const {
  options: directionOptions,
  label: directionLabel,
  color: directionColor,
} = useDict('transfer_direction')
const { options: hospitalOptions } = useDict('hospital')

type StatsKey = keyof TransferStats

/** 状态 tab 定义。value 为空字符串时表示「全部」。 */
const STATUS_TABS: Array<{ key: string; label: string; statKey?: StatsKey }> = [
  { key: '', label: '全部' },
  { key: 'PENDING_INIT', label: '待发起', statKey: 'pendingInit' },
  { key: 'PENDING_RECEIVE', label: '待接收', statKey: 'pendingReceive' },
  { key: 'RECEIVED', label: '已接收', statKey: 'received' },
  { key: 'COMPLETED', label: '已完成', statKey: 'completed' },
  { key: 'REJECTED', label: '已拒绝', statKey: 'rejected' },
]

/** 顶部 5 张统计卡 */
const STATS_CARDS: Array<{ key: string; label: string; statKey: StatsKey }> = [
  { key: 'PENDING_RECEIVE', label: '待接收（待上级医院确认）', statKey: 'pendingReceive' },
  { key: 'RECEIVED', label: '已接收（待交班）', statKey: 'received' },
  { key: 'COMPLETED', label: '已完成', statKey: 'completed' },
  { key: 'REJECTED', label: '已拒绝', statKey: 'rejected' },
]

const { data: stats, loading: statsLoading, execute: loadStats } = useRequest(fetchTransferStats)

function refreshStats() {
  void loadStats()
}

const {
  loading,
  list,
  query,
  pageNum,
  pageSize,
  total,
  search,
  searchDebounced,
  reset,
  refresh,
  handlePageChange,
  handlePageSizeChange,
} = useTable<TransferRow, TransferQuery>({
  defaultQuery: { keyword: '', status: '', direction: '', hospital: '' },
  fetchFn: (params) => fetchTransferList(params),
})

const activeTab = ref<'' | TransferStatus>('')

watch(activeTab, (key) => {
  query.value.status = key
  void search()
})

function switchHospital(value: string) {
  query.value.hospital = query.value.hospital === value ? '' : value
  void search()
}

const activeHospital = computed(() => query.value.hospital)

function statusTagType(value: string) {
  const c = statusColor(value)
  if (c === 'green') {
    return 'success'
  }
  if (c === 'red') {
    return 'danger'
  }
  if (c === 'orange') {
    return 'warning'
  }
  if (c === 'blue') {
    return 'primary'
  }
  if (c === 'cyan') {
    return 'info'
  }
  return 'info'
}

function directionTagType(value: string) {
  const c = directionColor(value)
  if (c === 'green') {
    return 'success'
  }
  if (c === 'orange') {
    return 'warning'
  }
  return 'info'
}

function createdText(row: TransferRow) {
  return formatDate(row.createdAt)
}

/** 根据状态决定操作列按钮：发起转诊 / 确认接收 / 到院交接 / 记录（只读） */
function rowAction(row: TransferRow) {
  if (row.status === 'PENDING_INIT') {
    return { kind: 'create', label: '发起转诊' }
  }
  if (row.status === 'PENDING_RECEIVE') {
    return { kind: 'receive', label: '确认接收' }
  }
  if (row.status === 'RECEIVED') {
    return { kind: 'handover', label: '到院交接' }
  }
  return { kind: 'log', label: '记录' }
}

const createDialogVisible = ref(false)
const handoverDialogVisible = ref(false)
const currentRow = ref<TransferRow | null>(null)

function openCreate(row: TransferRow) {
  currentRow.value = row
  createDialogVisible.value = true
}

function openHandover(row: TransferRow) {
  currentRow.value = row
  handoverDialogVisible.value = true
}

async function handleReceive(row: TransferRow) {
  try {
    await ElMessageBox.confirm(
      `确认接收来自「${row.fromDept}」的患者「${row.patientName}」？`,
      '接收确认',
      { confirmButtonText: '确认接收', cancelButtonText: '暂不接收', type: 'warning' },
    )
    await receiveTransfer({ transferNo: row.transferNo })
    ElMessage.success('已确认接收，等待车辆到位后执行到院交接')
    await refresh()
    refreshStats()
  } catch (error) {
    // 用户点取消时 error === 'cancel'，不需要弹错误提示
    if (error !== 'cancel') {
      showActionError(error)
    }
  }
}

function openCreateDirect() {
  const pending = list.value.find((r) => r.status === 'PENDING_INIT')
  if (pending) {
    openCreate(pending)
  } else {
    ElMessage.info('当前没有待发起的转诊记录')
  }
}

async function afterDialogSubmitted() {
  await refresh()
  refreshStats()
}
</script>

<template>
  <section class="feature-page hospital-transfer-view">
    <h1 class="page-title">医院转诊</h1>

    <!-- 顶部统计卡 -->
    <div v-loading="statsLoading" class="htv-stats">
      <div v-for="card in STATS_CARDS" :key="card.key" class="htv-stats__card">
        <div class="htv-stats__num">{{ stats?.[card.statKey] ?? 0 }}</div>
        <div class="htv-stats__label">{{ card.label }}</div>
      </div>
    </div>

    <!-- 状态 tab + 右上发起按钮 -->
    <div class="htv-tabs-row">
      <el-tabs v-model="activeTab" class="htv-tabs">
        <el-tab-pane v-for="tab in STATUS_TABS" :key="tab.key" :name="tab.key">
          <template #label>
            <span>{{ tab.label }}</span>
            <span class="htv-tabs__count">
              {{ tab.statKey && stats ? stats[tab.statKey] : total }}
            </span>
          </template>
        </el-tab-pane>
      </el-tabs>
      <el-button type="primary" @click="openCreateDirect"> 发起转诊申请 </el-button>
    </div>

    <!-- 查询区 -->
    <SearchForm class="htv-search" @search="search" @reset="reset">
      <el-form-item label="关键词">
        <el-input
          v-model="query.keyword"
          clearable
          placeholder="转诊编号 / 患者姓名"
          @input="searchDebounced"
        />
      </el-form-item>
      <el-form-item label="转诊方向">
        <el-select v-model="query.direction" clearable placeholder="全部方向" @change="search">
          <el-option
            v-for="item in directionOptions"
            :key="String(item.value)"
            :label="item.label"
            :value="item.value"
          />
        </el-select>
      </el-form-item>
    </SearchForm>

    <!-- 表格 -->
    <DataTable
      class="htv-table"
      :data="list"
      :loading="loading"
      :total="total"
      :page-num="pageNum"
      :page-size="pageSize"
      @page-change="handlePageChange"
      @page-size-change="handlePageSizeChange"
    >
      <el-table-column prop="transferNo" label="转诊编号" width="180" fixed="left" />
      <el-table-column prop="patientName" label="患者" width="100" />
      <el-table-column prop="fromDept" label="转出科室" min-width="180" />
      <el-table-column label="转入机构" min-width="180">
        <template #default="{ row }">
          {{ row.toHospital }}
        </template>
      </el-table-column>
      <el-table-column prop="reason" label="转出原因" min-width="220" show-overflow-tooltip />
      <el-table-column label="方向" width="90" align="center">
        <template #default="{ row }">
          <el-tag :type="directionTagType(row.direction)" size="small">
            {{ directionLabel(row.direction) }}
          </el-tag>
        </template>
      </el-table-column>
      <el-table-column label="状态" width="110" align="center">
        <template #default="{ row }">
          <el-tag :type="statusTagType(row.status)" size="small">
            {{ statusLabel(row.status) }}
          </el-tag>
        </template>
      </el-table-column>
      <el-table-column label="发起时间" width="160">
        <template #default="{ row }">
          {{ createdText(row) }}
        </template>
      </el-table-column>
      <el-table-column label="操作" width="220" fixed="right" align="center">
        <template #default="{ row }">
          <el-button
            v-if="rowAction(row).kind === 'create'"
            type="primary"
            link
            @click="openCreate(row)"
          >
            {{ rowAction(row).label }}
          </el-button>
          <el-button
            v-else-if="rowAction(row).kind === 'receive'"
            type="success"
            link
            @click="handleReceive(row)"
          >
            {{ rowAction(row).label }}
          </el-button>
          <el-button
            v-else-if="rowAction(row).kind === 'handover'"
            type="primary"
            link
            @click="openHandover(row)"
          >
            {{ rowAction(row).label }}
          </el-button>
          <el-button v-else link disabled>
            {{ rowAction(row).label }}
          </el-button>
        </template>
      </el-table-column>
    </DataTable>

    <!-- 底部医院胶囊筛选 -->
    <div class="htv-hospitals">
      <button
        v-for="item in hospitalOptions"
        :key="String(item.value)"
        type="button"
        class="htv-hospitals__chip"
        :class="{ 'is-active': activeHospital === item.value }"
        @click="switchHospital(String(item.value))"
      >
        {{ item.label }}
      </button>
    </div>

    <!-- 弹窗 -->
    <TransferCreateDialog
      v-model="createDialogVisible"
      :row="currentRow"
      @submitted="afterDialogSubmitted"
    />
    <TransferHandoverDialog
      v-model="handoverDialogVisible"
      :row="currentRow"
      @submitted="afterDialogSubmitted"
    />
  </section>
</template>

<style scoped lang="scss">
.hospital-transfer-view {
  display: flex;
  flex-direction: column;
  min-height: 0;
  overflow: hidden;
}

.htv-stats {
  display: flex;
  gap: var(--spacing-md);
  margin-bottom: var(--spacing-md);

  &__card {
    flex: 1;
    padding: var(--spacing-lg) var(--spacing-xl);
    border-radius: var(--border-radius-base);
    background: var(--color-bg-container);
    border-left: 4px solid var(--el-color-primary);
    display: flex;
    flex-direction: column;
    justify-content: center;
  }

  &__num {
    font-size: 24px;
    font-weight: 600;
    color: var(--el-color-primary);
    line-height: 1.2;
  }

  &__label {
    margin-top: var(--spacing-xs);
    font-size: var(--font-size-sm);
    color: var(--el-text-color-secondary);
  }
}

.htv-tabs-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: var(--spacing-sm);

  .htv-tabs {
    flex: 1;
  }

  &__count {
    margin-left: var(--spacing-xs);
    padding: 0 6px;
    border-radius: 10px;
    background: var(--el-color-primary-light-5);
    color: var(--el-color-primary);
    font-size: var(--font-size-xs);
    line-height: 18px;
  }
}

.htv-table {
  flex: 1;
}

.htv-hospitals {
  display: flex;
  flex-wrap: wrap;
  gap: var(--spacing-sm);
  padding: var(--spacing-md) var(--spacing-lg);
  margin-top: var(--spacing-md);
  background: var(--color-bg-container);
  border-radius: var(--border-radius-base);

  &__chip {
    padding: 6px 16px;
    border-radius: 20px;
    border: 1px solid var(--el-border-color);
    background: var(--el-bg-color);
    color: var(--el-text-color-regular);
    cursor: pointer;
    font-size: var(--font-size-sm);
    transition: all 0.2s;

    &:hover {
      border-color: var(--el-color-primary);
      color: var(--el-color-primary);
    }

    &.is-active {
      background: var(--el-color-primary);
      border-color: var(--el-color-primary);
      color: #fff;
    }
  }
}
</style>
